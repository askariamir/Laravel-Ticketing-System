# Project guidelines

Implement only the requested phase. Run PHP, Composer, Artisan, PHPUnit and Pint inside the app container. Use the shared image and a single Compose file. Keep credentials outside Git. Preserve volumes and unrelated Docker resources. Commit or push only on explicit request.

Follow PSR-12 and Laravel conventions with explicit types, meaningful names and constructor injection. Use thin controllers, Form Requests, Policies, API Resources, use-case actions and reusable services. Keep Eloquent persistence direct. Document significant decisions and update relevant English documentation each phase.

Use Blade with pinned CDN Vue 3 and internal session-authenticated, CSRF-protected JSON endpoints. Keep development independent of Node and asset compilation. Follow the planned rules in docs/ticket-workflow.md, docs/authorization.md and docs/services/. Validate and store mandatory PDF or image attachments privately. Seed both administrator levels. Use after-commit side effects, transactions and row locks for transitions. Keep tests deterministic and isolate their databases. Report only checks actually run.
