# Authentication

Regular users and both administrator levels share Laravel's web session guard and Eloquent user provider. Blade and the planned same-origin JSON endpoints can share the session cookie and Laravel's web middleware. Sessions and rate limits use the configured session and cache stores (MySQL in development).

Guest-only GET /register and GET /login render forms. POST /register validates name, unique email and a confirmed password of at least 12 characters within bcrypt's 72-byte limit. Only validated identity and password fields are passed to User. The server assigns the regular user enum and the model's hashed cast hashes the password. AdminSeeder provisions demonstration administrators.

POST /login authenticates with Auth::attempt. Invalid credentials produce the same error for unknown emails and incorrect passwords. Five failed attempts within 60 seconds temporarily block that lowercase email and client IP pair. A successful login clears that counter. Remember me opts into Laravel's persistent login cookie.

Successful registration and login regenerate the session ID and redirect to /dashboard. Guest middleware redirects signed-in visitors away from authentication forms. Auth middleware protects the dashboard and POST /logout. Logout clears the guard, invalidates the session and rotates the CSRF token before redirecting to login. All three POST forms submit Laravel CSRF tokens through the web middleware group.
