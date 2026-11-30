# GTrack State Transition Flow

This document describes the student connectivity/SOS states and the SOS alert lifecycle implemented by the Laravel application.

## Student status

Connectivity (`online`/`offline`) and SOS state (`safe`/`help`) are stored separately. Every status update adds a `StudentStatus` history record.

```mermaid
stateDiagram-v2
    state "Online" as Online
    state "Offline" as Offline

    [*] --> Offline
    Offline --> Online: Student login, location update,\nheartbeat, device status, or SOS update
    Online --> Online: Heartbeat
    Online --> Online: Location update or status update
    Online --> Offline: Student offline endpoint
    Offline --> Offline: Student offline endpoint
    Online --> Offline: Status monitor marks\nlast update older than 15 minutes
```

```mermaid
stateDiagram-v2
    state "Safe" as Safe
    state "Help requested" as Help

    [*] --> Safe
    Safe --> Help: Student sends help through\nSOS, location/SOS, or media upload
    Help --> Safe: Student sets safe or admin resolves alert
    Safe --> Safe: Student sets safe
```

Setting SOS state to `safe` records the student as safe and resolves every unresolved SOS alert for that student. The location/SOS endpoints and the media-upload endpoint can create or reuse one active alert for the student.

## SOS alert lifecycle

```mermaid
stateDiagram-v2
    state "Pending" as Pending
    state "Acknowledged" as Acknowledged
    state "Resolved" as Resolved

    [*] --> Pending: Location/SOS or media upload\ncreates an active alert
    Pending --> Pending: Student resubmits help;\nupdate location or alert details
    Pending --> Acknowledged: Admin acknowledges
    Acknowledged --> Acknowledged: Repeat acknowledgment is rejected
    Acknowledged --> Resolved: Admin resolves
    Pending --> Resolved: Admin resolves
    Pending --> Resolved: Student sets SOS safe
    Acknowledged --> Resolved: Student sets SOS safe
    Resolved --> [*]: Resolve, or archive deletion
```

Acknowledgment records the admin and timestamp, marks the alert read, and sends an acknowledgement message to the student. It does not change the alert's stored status. Admin or student resolution changes the status to `resolved`, records resolution time, and sets the student SOS state to `safe`. Admin resolution fills in missing acknowledgement metadata with the resolving admin and time.

If media upload or location/SOS submission finds an unresolved alert, it updates that alert instead of creating another one. A media-upload submission may also update the alert description and location and add media.

## Independent actions and transitions

```mermaid
flowchart LR
    Login[Student login] -->|recordStatus online| Online[Connectivity: Online]
    Heartbeat[Heartbeat] -->|recordStatus online| Online
    Location[Location update] -->|recordStatus online| Online
    Location -->|sos_status is help| PendingAlert[Create or reuse Pending alert]
    Location -->|sos_status is safe| ResolveStudent[Resolve unresolved alerts]
    OfflineEndpoint[Offline endpoint] -->|recordStatus offline| Offline[Connectivity: Offline]
    SOS[Student SOS action] -->|recordStatus online and SOS state| SOSState{SOS state}
    SOSState -->|help| PendingAlert
    SOSState -->|safe| ResolveStudent
    MediaUpload[Media or video upload] --> PendingAlert
    AdminAck[Admin acknowledgement] --> AcknowledgedState[Alert acknowledged]
    AdminResolve[Admin resolution] --> ResolvedState[Alert resolved<br/>Student safe]
    ResolveStudent --> ResolvedState
```

## Implementation notes

- Login, heartbeat, location updates, and SOS updates record the student as `online` unless an explicit offline endpoint or stale-status check is used.
- The explicit offline endpoint records `offline`. Dashboard/device/status checks can also record `offline` after 15 minutes without a status update.
- The status API derives online/offline separately from the latest location timestamp: a location at least 10 minutes old is reported as offline. This derived result does not update status history.
- Student SOS states are `safe` and `help`.
- New emergency alerts use `pending`; acknowledgement does not change this status; resolved alerts use `resolved`.
- Resolved alert archives are removed by the delete-all-SOS-archives action.
