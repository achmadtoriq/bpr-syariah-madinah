<?php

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
