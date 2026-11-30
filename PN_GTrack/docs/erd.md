# **Appendix A. Preliminary Entity-Relationship Overview**

This is the target design for GTrack's separate `gtrack_system` database. Its dedicated migration lives under `database/migrations/gtrack_system`; the existing migrations and the application's default database connection remain unchanged. The application code still uses the existing schema and must be migrated separately before it can run against this design.

The design separates emergency alerts, conversations, and broadcasts so records do not need unrelated columns. Battery level and signal status are intentionally excluded from the entire target schema, including student and emergency-alert records.

```mermaid
erDiagram
    STUDENT_CLASSES {
        bigint id PK
        int year UK
    }

    STUDENTS {
        bigint id PK
        string student_id UK
        string first_name
        string middle_initial
        string last_name
        string email UK
        string gender
        bigint student_class_id FK
        string contact
        string profile_picture
    }

    STUDENT_STATUSES {
        bigint id PK
        bigint student_id FK
        string status
        string sos_status
        timestamp recorded_at
    }

    LOCATIONS {
        bigint id PK
        bigint student_id FK
        decimal latitude
        decimal longitude
        timestamp recorded_at
    }

    STUDENT_AUTHS {
        bigint id PK
        string student_id UK_LOGICAL
        string email UK
        string password
    }

    ADMINS {
        bigint id PK
        string staff_id UK
        string first_name
        string middle_initial
        string last_name
        string email UK
        string password
        string role
    }

    EMERGENCY_ALERTS {
        bigint id PK
        bigint student_id FK
        bigint location_id FK
        string type
        text description
        string status
        timestamp read_at
        bigint acknowledged_by_admin_id FK
        timestamp acknowledged_at
        bigint resolved_by_admin_id FK
        timestamp resolved_at
    }

    ALERT_MEDIA {
        bigint id PK
        bigint emergency_alert_id FK
        string file_path
        string mime_type
    }

    CONVERSATIONS {
        bigint id PK
        bigint student_id FK
        bigint admin_id FK
        string subject
    }

    MESSAGES {
        bigint id PK
        bigint conversation_id FK
        string sender_type
        bigint sender_id
        text message
        timestamp read_at
        bigint reply_to_id FK
    }

    BROADCASTS {
        bigint id PK
        bigint admin_id FK
        string subject
        text message
    }

    BROADCAST_RECIPIENTS {
        bigint id PK
        bigint broadcast_id FK
        bigint student_id FK
        timestamp read_at
    }

    STUDENT_CLASSES ||--o{ STUDENTS : "groups by year"
    STUDENTS ||--o{ STUDENT_STATUSES : "has status history"
    STUDENTS ||--o{ LOCATIONS : "has many"
    STUDENTS ||--o{ EMERGENCY_ALERTS : "triggers"
    LOCATIONS o|--o{ EMERGENCY_ALERTS : "records incident location"
    ADMINS o|--o{ EMERGENCY_ALERTS : "is assigned"
    ADMINS o|--o{ EMERGENCY_ALERTS : "acknowledges or resolves"
    EMERGENCY_ALERTS ||--o{ ALERT_MEDIA : "has media"
    STUDENTS ||--o{ CONVERSATIONS : "participates in"
    ADMINS o|--o{ CONVERSATIONS : "handles"
    CONVERSATIONS ||--o{ MESSAGES : "contains"
    MESSAGES o|--o{ MESSAGES : "is replied to by"
    ADMINS ||--o{ BROADCASTS : "creates"
    BROADCASTS ||--o{ BROADCAST_RECIPIENTS : "is delivered to"
    STUDENTS ||--o{ BROADCAST_RECIPIENTS : "receives"
    STUDENT_AUTHS }o..|| STUDENTS : "authenticates by student_id"
```

## Design Notes

| Area | Proposed structure |
| --- | --- |
| Emergency alerts | Store SOS data, its description, and lifecycle in `emergency_alerts`. The description accompanies the SOS video, whose file reference is stored in `alert_media`. Its nullable `location_id` references the captured incident location in `locations`, avoiding duplicate coordinates or a separate location string. |
| Conversations | Store the student/admin thread in `conversations`; individual text-only messages and replies go in `messages`. Messaging does not support file attachments. |
| Broadcasts | Store the broadcast content once in `broadcasts`. `broadcast_recipients` stores the audience and each student's `read_at` timestamp. |
| Battery and signal | Removed from the proposed schema entirely, including student/device monitoring and emergency alert records. |
| Student location | Store coordinates only in `locations`; obtain a student's current location from their latest location record instead of duplicating latitude and longitude in `students`. |
| Student status | Store online/offline and SOS status changes in `student_statuses` with their `recorded_at` timestamp. The latest status record represents the student's current status. |

Tables that store editable records also include Laravel's standard `created_at` and `updated_at` timestamps; the ERD omits those implementation columns. `locations` and `student_statuses` use `recorded_at` for their historical events.

`sender_type` and `sender_id` in `messages` identify whether a message was sent by a student, admin, or system. This is a polymorphic association rather than a direct foreign key; the implementation should validate that the sender exists for student/admin message types.

`students.student_class_id` references `student_classes.id`. `student_auths.student_id` to `students.student_id` is shown as a logical relationship in the current design; the target implementation should decide whether to convert it to a stable ID-based foreign key as part of the migration.

## 3.4 Database Requirements

The logical data model is defined by the current `gtrack_system` schema migration. Its principal entities and key relationships are:

| Entity | Primary Key | Description | Key Relationships |
| --- | --- | --- | --- |
| `student_classes` | `id` | Defines the available student class years. | 1:N `students` |
| `students` | `id` | Stores each student's profile and class membership. | N:1 `student_classes`; 1:1 `student_auths`; 1:N `student_statuses`, `locations`, `emergency_alerts`, `conversations`, and `broadcast_recipients` |
| `student_statuses` | `id` | Stores timestamped student status and SOS-status history. | N:1 `students` |
| `locations` | `id` | Stores timestamped latitude and longitude readings for students. | N:1 `students`; 1:N optional `emergency_alerts` |
| `student_auths` | `id` | Stores student sign-in credentials. | 1:1 `students` via the unique `student_id` |
| `admins` | `id` | Stores administrator profiles, credentials, and role. | 1:N `broadcasts`; optional 1:N `conversations`; may acknowledge or resolve 1:N `emergency_alerts` |
| `emergency_alerts` | `id` | Stores SOS/emergency details and lifecycle timestamps. | N:1 `students`; optional N:1 `locations`; optional admin references for acknowledgement/resolution; 1:N `alert_media` |
| `alert_media` | `id` | Stores file paths and MIME types for emergency-alert media. | N:1 `emergency_alerts` |
| `conversations` | `id` | Stores a student/admin conversation thread and optional subject. | N:1 `students`; optional N:1 `admins`; 1:N `messages` |
| `messages` | `id` | Stores text messages, read timestamps, and optional reply links. | N:1 `conversations`; optional self-reference via `reply_to_id`; polymorphic `sender_type`/`sender_id` (not a database-enforced foreign key) |
| `broadcasts` | `id` | Stores broadcast content and its administrator creator. | N:1 `admins`; 1:N `broadcast_recipients` |
| `broadcast_recipients` | `id` | Associates each broadcast with its student recipients and tracks read time. | N:1 `broadcasts` and N:1 `students`; bridge for their M:N relationship; `(broadcast_id, student_id)` is additionally unique |

This table documents the schema defined in the repository; it does not verify that the migration has been applied to a live database. Laravel framework/support tables are excluded.

## Normalization Summary

This table describes how the proposed `gtrack_system` schema satisfies the first three normal forms. It documents the target design; it does not mean the existing application database has already been migrated.

| Normal form | Requirement | Application to GTrack | Resulting tables |
| --- | --- | --- | --- |
| **1NF** | Each column contains one value, with no repeating groups or lists in a row. | Keep one student, status event, location reading, message, alert-media item, and broadcast-recipient pair per row. Store coordinates separately as latitude and longitude; store a student's name in its individual name fields. | `students`, `student_statuses`, `locations`, `messages`, `alert_media`, `broadcast_recipients` |
| **2NF** | Be in 1NF, and every non-key column must depend on the whole candidate key, not just part of it. | Represent the many-to-many broadcast audience as one row per broadcast/student pair. The pair is unique, and `read_at` belongs to that complete pair rather than only to the broadcast or student. | `broadcasts`, `broadcast_recipients` |
| **3NF** | Be in 2NF, and non-key columns must depend only on a key, not on another non-key column. | Keep class-year details in `student_classes` and reference the class from `students`; keep broadcast content in `broadcasts` rather than repeating it for each recipient; keep alert media, messages, locations, and status history in their related tables. | `student_classes`, `students`, `broadcasts`, `broadcast_recipients`, `emergency_alerts`, `alert_media`, `conversations`, `messages`, `locations`, `student_statuses`, `admins`, `student_auths` |

For strict 3NF, `student_auths.email` should be distinct from `students.email` in meaning. If both columns represent the same email address, store that fact in only one table to avoid update anomalies.

## Migration Considerations

To create only the new-design tables in the separate database, configure `DB_GTRACK_SYSTEM_DATABASE=gtrack_system` and run `php artisan migrate --database=gtrack_system --path=database/migrations/gtrack_system`. This records the migration in that database's Laravel migration table. Do not use `migrate:fresh`; that command drops tables.

This target schema changes table names and splits existing `notifications` rows. Before moving existing records, classify them as emergency alerts, messages, or broadcasts and copy them to their corresponding target tables. Broadcast recipient rows must be generated for the intended students, and prior broadcast read states may not be recoverable if they were stored only once on the original notification. The current application remains on its existing database until its models, controllers, and related views are migrated.

The current application also reads and writes battery/signal values in several places. Removing those fields from the database will require updating those endpoints, models, views, and related device-monitoring behavior along with the schema migration.

The default Laravel support tables (`users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, and `migrations`) are excluded from this domain diagram.
