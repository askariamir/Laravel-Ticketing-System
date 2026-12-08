# Design decisions

One PHP image keeps Artisan, FPM and background processes on the same runtime. MySQL provides durable jobs, sessions and cache. Bind-mounted dependencies support PhpStorm indexing. Delivery will use Strategy because the interchangeable component is delivery behavior. Eloquent handles persistence directly.
