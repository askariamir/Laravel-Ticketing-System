# Web routes

GET / serves the landing page and GET /up checks framework health. [Account routes](authentication.md) use the web session.

| Method and route | Name | Behavior |
|---|---|---|
| GET /tickets/create | tickets.create | Authenticated regular users receive the Blade form. |
| POST /tickets | tickets.store | Submit title, description and one attachment as CSRF-protected multipart data. Success redirects to the dashboard. |
| GET /tickets/{ticket}/attachment | tickets.attachment | Download by ticket ID using the original filename. The policy checks visibility before storage access. Forbidden requests return 403. A missing ticket or authorized but missing file returns 404. |

The server chooses the owner, initial status and unique private storage path. It accepts actual PDF, JPEG, PNG or WebP content up to 10 MiB. The existing attachment columns remain on tickets. Internal JSON list and detail endpoints are planned.
