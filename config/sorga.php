<?php

return [
    'booking_max_days_ahead' => (int) env('BOOKING_MAX_DAYS_AHEAD', 90),
    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),
    'force_password_change' => (bool) env('FORCE_PASSWORD_CHANGE', false),
    'booking_pending_expire_hours' => (int) env('BOOKING_PENDING_EXPIRE_HOURS', 2),
    'public_booking_throttle' => (int) env('PUBLIC_BOOKING_THROTTLE', 5),
    'public_booking_cooldown_seconds' => (int) env('PUBLIC_BOOKING_COOLDOWN_SECONDS', 15),
    'login_max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
    'login_lockout_seconds' => (int) env('LOGIN_LOCKOUT_SECONDS', 60),
];
