<?php

use Illuminate\Support\Facades\Schedule;

// Expired password reset links. Runs when the server's cron calls `php artisan schedule:run`.
Schedule::command('auth:clear-resets')->daily();
