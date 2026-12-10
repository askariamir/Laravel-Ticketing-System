# Notifications

`TicketReviewed` captures the owner, title, resulting review status and rejection reason. Laravel dispatches it after the outer transaction commits. The discovered listener writes one database notification per decision using the user's Notifiable trait. Bulk rollback produces none. Final approval means approved for delivery, not delivered. Delivery attempts do not notify users.

The authenticated navigation shows the unread count and eight recent messages. Each links to its protected detail page. POST /notifications/{uuid}/read and POST /notifications/read-all use session authentication, CSRF, and only the signed-in user's notification relationship. Updates appear on page navigation or reload, without polling.

## Manual walkthrough

1. Start Docker, migrate, and seed the local demonstration accounts as described in the README. Sign in as user@example.com and submit two tickets with private attachments.
2. Sign in as admin1@example.com. Open Tickets, filter to Pending Level 1, select both submissions, enter a reason and confirm bulk approval.
3. As admin2@example.com, approve one ticket and reject the other with a reason. Open detail to inspect history and download the attachment. Refresh later to inspect delivery attempts on the approved ticket.
4. As the original owner, open Notifications, follow both ticket links, check the rejection reason and mark one or all messages read. Verify that attempt diagnostics and review controls are absent.
5. As user2@example.com, paste the first owner's ticket URL. It should return 403 and the notifications should not appear.
