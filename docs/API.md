# Internal API and web routes

GET / serves the landing page and GET /up checks framework health. [Account routes](authentication.md) use the web
session.

| Method and route                 | Name               | Behavior                                                                                                                                                                                           |
|----------------------------------|--------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| GET /tickets/create              | tickets.create     | Authenticated regular users receive the Blade form.                                                                                                                                                |
| POST /tickets                    | tickets.store      | Submit title, description and one attachment as CSRF-protected multipart data. Success redirects to the dashboard.                                                                                 |
| GET /tickets/{ticket}/attachment | tickets.attachment | Download by ticket ID using the original filename. The policy checks visibility before storage access. Forbidden requests return 403. A missing ticket or authorized but missing file returns 404. |

The server chooses the owner, initial status and unique private storage path. It accepts actual PDF, JPEG, PNG or WebP
content up to 10 MiB. The existing attachment columns remain on tickets.

GET /tickets and GET /tickets/{id} serve the authenticated Blade pages. The pinned Vue 3.5.47 production browser build and public/js/tickets.js fetch same-origin JSON; no build step, token or polling is required.

- GET /api/tickets accepts page and an optional status enum value. It returns data, links and meta, 15 visible tickets per page, newest ID first. Invalid filters return 422.
- GET /api/tickets/{id} adds description, private download link and chronological status history. Only authorized administrators receive the attempts field. Inaccessible details return 403. Neither endpoint returns storage paths or account emails.
- Approval and delivery are separate display fields. Review buttons use server-provided permissions; submitting an action still invokes the policy on the locked ticket. Fetch POST requests carry the session cookie and CSRF header.

## Review API

Send POST requests with the signed-in administrator's session cookie, a valid CSRF token (for example X-CSRF-TOKEN),
Content-Type: application/json and Accept: application/json.

| Endpoint                      | Route name           | Request            |
|-------------------------------|----------------------|--------------------|
| /api/tickets/{ticket}/approve | tickets.approve      | reason             |
| /api/tickets/{ticket}/reject  | tickets.reject       | reason             |
| /api/tickets/bulk-approve     | tickets.bulk-approve | ticket_ids, reason |

All decisions require a nonblank string reason of at most 2,000 characters. Bulk approval accepts a list of 1–100
distinct existing ticket IDs. The server derives the administrator, current status and resulting status.

For example, Level 1 can approve ticket 12 with:

```json
{
    "reason": "Verified the attached estimate."
}
```

The HTTP 200 response contains the persisted status:

```json
{
    "data": {
        "id": 12,
        "status": "pending_level_2"
    }
}
```

Rejection uses the same shapes and returns the rejection status for the administrator's level. For bulk approval:

```json
{
    "ticket_ids": [
        15,
        12
    ],
    "reason": "Both estimates verified."
}
```

```json
{
    "data": [
        {
            "id": 12,
            "status": "pending_level_2"
        },
        {
            "id": 15,
            "status": "pending_level_2"
        }
    ]
}
```

| HTTP status | Meaning                                                                                                                     |
|-------------|-----------------------------------------------------------------------------------------------------------------------------|
| 401         | Authentication required.                                                                                                    |
| 403         | Policy denies the decision, including a repeat request for a ticket already outside the administrator's level.              |
| 404         | Route-bound ticket missing, or a selected record disappears after validation.                                               |
| 409         | A previously eligible ticket changed before the row lock was acquired and the decision is now ineligible. Reload its state. |
| 419         | CSRF/session token check failed.                                                                                            |
| 422         | Invalid reason or selection, including IDs absent during bulk validation.                                                   |

Errors use Laravel's JSON message; validation responses also include field errors. A failed batch commits zero
decisions.

## Ticket response examples

GET /api/tickets?page=1&status=approved returns HTTP 200. For each visible ticket the data array contains a summary like this example for a finally approved ticket:

```json
{"id":12,"title":"Replace monitor","owner":"Sam","status":"approved","approval":"Approved","delivery":"Pending delivery","created_at":"2026-12-10T09:00:00.000000Z","can_approve":false,"can_reject":false,"detail_url":"http://localhost:8080/tickets/12"}
```

The collection envelope contains `data`, pagination `links` (first, last, prev, next) and `meta` (including current_page, last_page, per_page and total). Page starts at 1. Status accepts the lowercase values in the [transition table](APPLICATION_FLOW.md#state-transitions). All three roles can list tickets within their [visibility scope](authorization.md).

GET /api/tickets/12 returns HTTP 200 with a single summary inside `data` plus description, attachment_name, attachment_url and history. For example, an initial history entry is shaped as follows:

```json
{"id":31,"status":"pending_level_1","actor":"Sam","reason":null,"at":"2026-12-10T09:00:00.000000Z"}
```

Only authorized administrators receive the attempts array. A successful entry can look like this:

```json
{"attempt_number":1,"attempted_at":"2026-12-10T11:00:00.000000Z","successful":true,"http_status":200,"response_message":"Ticket received.","error_message":null}
```

## Inbox and attachment responses

| Endpoint | Request and authorization | Successful response | Other outcomes |
|---|---|---|---|
| POST /notifications/{notification}/read | Own notification UUID, session and CSRF token. No payload fields. | 302 back to the previous page | 404 for another recipient's or missing notification |
| POST /notifications/read-all | Signed-in recipient, session and CSRF token. No payload fields. | 302 back to the previous page | Expired CSRF token returns 419 |
| GET /tickets/{ticket}/attachment | Session and ticket visibility permission. Only the ticket ID is supplied. | 200 binary download with original filename | 403 denied, 404 missing ticket or file |

Guests requesting JSON receive 401. Browser requests for protected pages redirect to login.
