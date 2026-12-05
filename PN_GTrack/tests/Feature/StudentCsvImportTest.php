<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Student;
use App\Models\StudentAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_admin_can_import_valid_students_and_sees_skipped_rows(): void
    {
        $admin = $this->createMainAdmin();
        $csv = implode("\r\n", [
            'first_name,middle_initial,last_name,email,class,gender,contact,password',
            'Jamie,,Student,jamie@example.com,2026,Female,09123456789,student123',
            'Invalid,,Student,invalid@example.com,2026,Female,123,student123',
            'Jamie,,Student,jamie.new@example.com,2026,Male,09987654321,student123',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('students.import'), [
                'students_csv' => UploadedFile::fake()->createWithContent('students.csv', $csv),
            ])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('success', 'Successfully added 1 student(s).')
            ->assertSessionHas('csv_import.imported', 1)
            ->assertSessionHas('csv_import.skipped', 2)
            ->assertSessionHas('csv_import.already_registered', 1);

        $response = $this->get(route('students.index'))
            ->assertSee('CSV upload completed. Successfully added 1 student(s).')
            ->assertSee('1 student is already registered.')
            ->assertSee('1 other row could not be imported.')
            ->assertSee('Row 3: The contact number must contain exactly 11 digits.')
            ->assertSee('Jamie Student is already included in this CSV upload.')
            ->assertSee('Check this student\'s credentials before adding.')
            ->assertDontSee('Row 4:');

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'Check this student&#039;s credentials before adding.')
        );

        $student = Student::where('email', 'jamie@example.com')->firstOrFail();
        $studentAuth = StudentAuth::where('email', 'jamie@example.com')->firstOrFail();

        $this->assertSame('Jamie Student', $student->name);
        $this->assertNull($student->middle_initial);
        $this->assertStringStartsWith('STU2026', $student->student_id);
        $this->assertSame($student->student_id, $studentAuth->student_id);
        $this->assertTrue(Hash::check('student123', $studentAuth->password));
        $this->assertSame(1, Student::count());
    }

    public function test_existing_students_are_matched_by_first_and_last_name_only(): void
    {
        $admin = $this->createMainAdmin();
        $headers = 'first_name,middle_initial,last_name,email,class,gender,contact,password';
        $existingStudentCsv = implode("\r\n", [
            $headers,
            'Nathan,C,Jagonoy,nathan@example.com,2026,Male,09123456789,student123',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('students.import'), [
                'students_csv' => UploadedFile::fake()->createWithContent('students.csv', $existingStudentCsv),
            ])
            ->assertRedirect(route('students.index'));

        $duplicateStudentsCsv = implode("\r\n", [
            $headers,
            'Other,,Student,other@example.com,2026,Female,09123456789,student123',
            'Nathan,,Jagonoy,nathan.new@example.com,2027,Male,09111111111,student123',
        ]);

        $this->post(route('students.import'), [
            'students_csv' => UploadedFile::fake()->createWithContent('students.csv', $duplicateStudentsCsv),
        ])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('csv_import.imported', 1)
            ->assertSessionHas('csv_import.skipped', 1)
            ->assertSessionHas('csv_import.already_registered', 1)
            ->assertSessionHas('csv_import.errors', [
                'Nathan C. Jagonoy is already registered.',
            ]);

        $this->get(route('students.index'))
            ->assertSee('1 student is already registered.')
            ->assertSee('Check this student\'s credentials before adding.');

        $this->post(route('students.import'), [
            'students_csv' => UploadedFile::fake()->createWithContent('students.csv', implode("\r\n", [
                $headers,
                'Nathan,,Jagonoy,nathan.another@example.com,2027,Male,09111111111,student123',
            ])),
        ])
            ->assertRedirect(route('students.index'))
            ->assertSessionHas('csv_import.imported', 0);

        $this->get(route('students.index'))
            ->assertDontSee('CSV upload completed')
            ->assertSee('1 student is already registered.');
    }

    public function test_csv_import_errors_do_not_reopen_the_add_student_modal(): void
    {
        $admin = $this->createMainAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('students.index'))
            ->post(route('students.import'), [
                'students_csv' => UploadedFile::fake()->createWithContent('students.pdf', 'not a CSV file'),
            ])
            ->assertRedirect(route('students.index'))
            ->assertSessionHasErrors('students_csv');

        $this->get(route('students.index'))
            ->assertSee('Upload a CSV file with the required columns listed below.')
            ->assertSee('const openAddOnError = false;');
    }

    private function createMainAdmin(): Admin
    {
        return Admin::create([
            'staff_id' => 'MAIN001',
            'first_name' => 'Main',
            'last_name' => 'Admin',
            'email' => 'main@example.com',
            'password' => Hash::make('password123'),
            'role' => 'main',
        ]);
    }
}
