<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\BatchClass;
use App\Models\Conversation;
use App\Models\Location;
use App\Models\Message;
use App\Models\Notification;
use App\Models\SosAlert;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileApiFeatureCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_mobile_authentication_and_logout_endpoints(): void
    {
        $admin = $this->createAdmin();

        $this->postJson('/api/login', [
            'role' => 'admin',
            'staff_id' => $admin->staff_id,
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('role', 'admin')
            ->assertJsonPath('user.staff_id', $admin->staff_id);

        $this->postJson('/api/login', [
            'role' => 'admin',
            'staff_id' => $admin->staff_id,
            'password' => 'incorrect',
        ])->assertUnauthorized();

        $this->postJson('/api/login', ['role' => 'student'])
            ->assertBadRequest();

        $this->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logged out successfully');
    }

    public function test_profile_picture_upload_saves_file_and_rejects_missing_student(): void
    {
        Storage::fake('public');
        $student = $this->createStudent();

        $this->post('/api/student/upload-profile-picture', [
            'student_id' => $student->student_id,
            'profile_picture' => UploadedFile::fake()->create('profile.png', 20, 'image/png'),
        ])->assertOk()
            ->assertJsonPath('success', true);

        $student->refresh();
        $this->assertNotNull($student->profile_picture);
        Storage::disk('public')->assertExists($student->profile_picture);

        $this->post('/api/student/upload-profile-picture', [
            'student_id' => 'UNKNOWN',
            'profile_picture' => UploadedFile::fake()->create('unknown.png', 20, 'image/png'),
        ])->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_device_status_and_dashboard_stats_report_student_state(): void
    {
        $student = $this->createStudent();
        $this->postJson('/api/device/status', [
            'student_id' => $student->student_id,
            'battery_level' => 63,
            'signal' => 'Weak',
        ])->assertOk()
            ->assertJsonPath('message', 'Student status updated');

        $this->assertTrue($student->fresh()->status);
        $this->assertSame(63, $student->fresh()->battery_level);
        $this->assertSame('Weak', $student->fresh()->signal_status);
        Notification::create([
            'student_id' => $student->id,
            'type' => 'sos',
            'message' => 'Emergency',
            'read' => false,
            'status' => 'pending',
        ]);

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('onlineCount', 1)
            ->assertJsonPath('offlineCount', 0)
            ->assertJsonPath('students.0.student_id', $student->student_id)
            ->assertJsonPath('students.0.first_name', 'Jamie')
            ->assertJsonPath('students.0.last_name', 'Student')
            ->assertJsonPath('currentSosAlerts.0.last_name', 'Student')
            ->assertJsonPath('currentSosAlerts.0.first_name', 'Jamie')
            ->assertJsonPath('currentSosAlerts.0.class', '2026')
            ->assertJsonPath('currentSosAlerts.0.alert', 'SOS ALERT')
            ->assertJsonStructure([
                'students' => [
                    ['last_sync_at'],
                ],
            ]);
    }

    public function test_dashboard_message_count_excludes_unread_sos_alerts(): void
    {
        $student = $this->createStudent();
        SosAlert::create([
            'student_id' => $student->id,
            'description' => 'Please send help.',
            'status' => 'pending',
        ]);
        $conversation = Conversation::create([
            'student_id' => $student->id,
        ]);
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'student',
            'message' => 'I need help with my route.',
        ]);

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('studentMessagesCount', 1)
            ->assertJsonPath('totalUnread', 2);
    }

    public function test_status_endpoint_returns_latest_location_and_student_online_state(): void
    {
        $student = $this->createStudent();
        $older = Location::create([
            'student_id' => $student->id,
            'latitude' => 14.1,
            'longitude' => 120.1,
            'recorded_at' => now()->subMinutes(20),
            'created_at' => now()->subMinutes(20),
            'sos_status' => 'safe',
        ]);
        $latest = Location::create([
            'student_id' => $student->id,
            'latitude' => 14.2,
            'longitude' => 120.2,
            'recorded_at' => now()->subMinute(),
            'created_at' => now()->subMinute(),
            'sos_status' => 'help',
        ]);
        $older->created_at = now()->subMinutes(20);
        $older->save();
        $latest->created_at = now();
        $latest->save();

        $this->getJson('/api/status/all')
            ->assertOk()
            ->assertJsonPath('0.id', $student->id)
            ->assertJsonPath('0.status', true)
            ->assertJsonPath('0.last_seen', $latest->recorded_at->toJSON());

        $this->assertNotSame($older->id, $latest->id);
    }

    public function test_location_sos_endpoint_updates_student_alert_and_latest_history(): void
    {
        $student = $this->createStudent();
        $location = Location::create([
            'student_id' => $student->id,
            'latitude' => 14.5,
            'longitude' => 121.0,
            'recorded_at' => now(),
            'sos_status' => 'safe',
        ]);
        $alert = Notification::create([
            'student_id' => $student->id,
            'type' => 'sos',
            'message' => 'Need help',
            'read' => false,
            'status' => 'pending',
        ]);

        $this->postJson('/api/location/sos', [
            'student_id' => $student->student_id,
            'sos_status' => 'safe',
            'latitude' => 14.5,
            'longitude' => 121.0,
            'battery_level' => 40,
            'signal' => 'Good',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('sos_status', 'safe');

        $this->assertSame('safe', $student->fresh()->sos_status);
        $this->assertSame(40, $student->fresh()->battery_level);
        $this->assertSame('safe', $location->fresh()->sos_status);
        $this->assertDatabaseHas('notifications', [
            'id' => $alert->id,
            'status' => 'resolved',
            'read' => true,
        ]);
    }

    public function test_sos_status_creates_an_admin_alert_and_later_video_upload_is_playable(): void
    {
        Storage::fake('public');
        $student = $this->createStudent();

        $this->postJson('/api/location/sos', [
            'student_id' => $student->student_id,
            'sos_status' => 'help',
            'latitude' => 14.5,
            'longitude' => 121.0,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $alertId = \Illuminate\Support\Facades\DB::table('emergency_alerts')
            ->where('student_id', $student->id)
            ->value('id');
        $this->assertNotNull($alertId);

        $this->postJson('/api/location/update', [
            'student_id' => $student->student_id,
            'sos_status' => 'help',
            'latitude' => 14.6,
            'longitude' => 121.1,
        ])->assertOk();

        $this->assertSame(
            1,
            \Illuminate\Support\Facades\DB::table('emergency_alerts')
                ->where('student_id', $student->id)
                ->where('status', '!=', 'resolved')
                ->count()
        );

        $this->post('/api/notifications/send', [
            'student_id' => $student->student_id,
            'target' => 'sos',
            'type' => 'sos',
            'message' => 'Emergency Live Video Feed',
            'latitude' => 14.6,
            'longitude' => 121.1,
            'video' => UploadedFile::fake()->create('incident.mp4', 100, 'video/mp4'),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('video_uploaded', true)
            ->assertJsonPath('notification_id', $alertId);

        $firstVideoResponse = $this->getJson('/api/notification/'.$alertId.'/video')
            ->assertOk()
            ->assertJsonPath('success', true);

        $firstVideoUrl = $firstVideoResponse->json('video_url');
        $this->post('/api/notifications/send', [
            'student_id' => $student->student_id,
            'target' => 'sos',
            'message' => 'Second emergency video clip',
            'video' => UploadedFile::fake()->create('incident-follow-up.mp4', 100, 'video/mp4'),
        ])->assertOk()
            ->assertJsonPath('notification_id', $alertId);

        $latestVideoUrl = \App\Models\SosAlert::findOrFail($alertId)->video_url;
        $this->assertNotSame($firstVideoUrl, $latestVideoUrl);
        $this->getJson('/api/notification/'.$alertId.'/video')
            ->assertOk()
            ->assertJsonPath('video_url', $latestVideoUrl);

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('currentSosAlerts.0.id', $alertId)
            ->assertJsonPath('currentSosAlerts.0.video_url', $latestVideoUrl);
    }

    public function test_student_notification_api_sends_and_reads_notifications(): void
    {
        $student = $this->createStudent();

        $this->postJson('/api/notifications/send', [
            'student_id' => $student->student_id,
            'target' => 'student_message',
            'message' => 'I need help finding the pickup point.',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('notifications', [
            'student_id' => $student->id,
            'type' => 'student_message',
            'message' => 'I need help finding the pickup point.',
        ]);

        $this->postJson('/api/notifications/send', [
            'student_id' => $student->student_id,
            'target' => 'blackout',
            'message' => 'This alert type is no longer supported.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('target');

        $this->getJson('/api/notifications/'.$student->student_id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('student.name', $student->name)
            ->assertJsonCount(1, 'notifications');

        $this->getJson('/api/notifications/UNKNOWN')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_student_video_upload_and_video_lookup_endpoints(): void
    {
        Storage::fake('public');
        $student = $this->createStudent();

        $this->post('/api/upload-video', [
            'student_id' => $student->student_id,
            'target' => 'sos',
            'message' => 'Emergency video',
            'video' => UploadedFile::fake()->create('incident.mp4', 100, 'video/mp4'),
        ])->assertOk()
            ->assertJsonPath('success', true);

        $videoFiles = Storage::disk('public')->allFiles('recordings/videos/Class 2026');
        $this->assertCount(1, $videoFiles);
        $this->assertMatchesRegularExpression(
            '/^recordings\/videos\/Class 2026\/STU2026001_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}-\d{6}_[A-Za-z0-9]{6}\.mp4$/',
            $videoFiles[0]
        );

        $alert = Notification::where('student_id', $student->id)->where('type', 'sos')->firstOrFail();
        $this->assertNotEmpty($alert->video_url);

        $this->getJson('/api/notification/'.$alert->id.'/video')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('video_url', $alert->video_url);

        $this->getJson('/api/student/'.$student->student_id.'/latest-video')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('notification_id', $alert->id);

        $this->getJson('/api/notification/99999/video')
            ->assertNotFound();
    }

    public function test_sos_is_received_without_video_and_later_video_updates_same_alert(): void
    {
        Storage::fake('public');
        $student = $this->createStudent();

        $initialResponse = $this->postJson('/api/notifications/send', [
            'student_id' => $student->student_id,
            'target' => 'sos',
            'message' => 'Emergency - battery is low and video unavailable',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $alert = Notification::where('student_id', $student->id)->where('type', 'sos')->firstOrFail();
        $this->assertNull($alert->video_url);

        $this->post('/api/upload-video', [
            'student_id' => $student->student_id,
            'target' => 'sos',
            'message' => 'Emergency video ready',
            'video' => UploadedFile::fake()->create('incident.mp4', 100, 'video/mp4'),
        ])->assertOk()
            ->assertJsonPath('notification_id', $initialResponse->json('notification_id'));

        $alert->refresh();
        $this->assertNotEmpty($alert->video_url);
        $this->assertSame(1, Notification::where('student_id', $student->id)->where('type', 'sos')->count());
    }

    public function test_admin_mobile_directory_broadcast_reply_and_alert_resolution(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        BatchClass::firstOrCreate(['name' => '2026']);
        $message = Notification::create([
            'student_id' => $student->id,
            'admin_id' => $admin->id,
            'class' => $student->class,
            'type' => 'student_message',
            'sender_type' => 'student',
            'message' => 'Where should I wait?',
            'read' => false,
            'status' => 'pending',
        ]);
        $alert = Notification::create([
            'student_id' => $student->id,
            'admin_id' => $admin->id,
            'type' => 'sos',
            'message' => 'SOS alert',
            'read' => false,
            'status' => 'pending',
        ]);

        $this->getJson('/api/admins')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('admins.0.staff_id', $admin->staff_id);

        $this->postJson('/api/admin/broadcast', [
            'target' => '2026',
            'subject' => 'Pickup update',
            'message' => 'Wait at the front gate.',
            'admin_name' => 'Test Admin',
        ])->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('notifications', [
            'type' => 'broadcast',
            'class' => '2026',
            'subject' => 'Pickup update',
        ]);

        $this->postJson('/api/admin/message/send/'.$student->student_id, [
            'message' => 'Wait at the front gate.',
            'admin_id' => $admin->id,
        ])->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseHas('notifications', [
            'student_id' => $student->id,
            'admin_id' => $admin->id,
            'type' => 'admin_reply',
            'reply_to_id' => $message->id,
        ]);

        $this->postJson('/api/admin/notification/resolve/'.$alert->id)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSame('safe', $student->fresh()->sos_status);
        $this->assertDatabaseHas('notifications', [
            'id' => $alert->id,
            'status' => 'resolved',
            'read' => true,
        ]);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'staff_id' => 'EDU001',
            'first_name' => 'Test',
            'last_name' => 'Educator',
            'email' => 'educator@example.com',
            'password' => Hash::make('password123'),
            'role' => 'education',
        ]);
    }

    private function createStudent(): Student
    {
        return Student::create([
            'student_id' => 'STU2026001',
            'name' => 'Jamie Student',
            'first_name' => 'Jamie',
            'last_name' => 'Student',
            'email' => 'jamie@example.com',
            'class' => '2026',
            'gender' => 'Female',
            'contact' => '09123456789',
        ]);
    }
}
