<?php

if (!function_exists('complaint_menu_enabled')) {
    function complaint_menu_enabled(): bool
    {
        $key = 'complaint.menuEnabled';
        // Read CI's loaded .env values directly; the global env() is supplied by Illuminate here.
        $processValue = getenv($key);
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? ($processValue === false ? true : $processValue);
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}

if (!function_exists('complaint_email')) {
    /** Public contact and notification sender share the configured SMTP identity. */
    function complaint_email(): string
    {
        $address = trim(config('Email')->fromEmail);
        return filter_var($address, FILTER_VALIDATE_EMAIL)
            ? $address
            : 'pengaduan@bprsmadinahlamongan.co.id';
    }
}
