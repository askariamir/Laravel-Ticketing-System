# Testing

Run `docker compose exec app php artisan test` for PHPUnit and `docker compose exec app vendor/bin/pint --test` for style checks. PHPUnit forces SQLite in memory and clears the connection URL. Array sessions and cache keep checks independent. Future row-lock tests require a separate MySQL test database.
