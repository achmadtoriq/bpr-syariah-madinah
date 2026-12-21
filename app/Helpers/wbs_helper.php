<?php

if (!function_exists('wbs_setting')) {
    function wbs_setting(string $name, $default = null)
    {
        $key = 'wbs.' . $name;
        $process = getenv($key);
        return $_ENV[$key] ?? $_SERVER[$key] ?? ($process === false ? $default : $process);
    }

    function wbs_managers(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) wbs_setting('managers', '')))));
    }

    function wbs_can_manage(?string $username): bool
    {
        if ($username === null) return false;
        try {
            $user = (new \App\Models\UserModel())->where('username', $username)->first();
            return $user && !empty($user['is_active']) && !empty($user['can_manage_wbs']);
        } catch (\Throwable $exception) {
            return false;
        }
    }

    function wbs_accepting_reports(): bool
    {
        if (!filter_var(wbs_setting('enabled', true), FILTER_VALIDATE_BOOLEAN)) return false;
        try {
            return (new \App\Models\UserModel())->where('is_active', true)->where('can_manage_wbs', true)->countAllResults() > 0;
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
