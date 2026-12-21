<?php

namespace App\Libraries;

final class ManagementPhoto
{
    public static function localPath(string $stored, ?string $publicRoot = null): ?string
    {
        $path = trim(rawurldecode(str_replace('\\', '/', $stored)));
        if ($path === '' || str_contains($path, "\0") || str_contains($path, ':')) return null;
        $path = ltrim(preg_replace('~^/?public/~', '', $path), '/');
        if (in_array('..', explode('/', $path), true)) return null;
        if (!str_contains($path, '/')) $path = 'assets/uploads/managemen/' . $path;
        if (!str_starts_with($path, 'assets/uploads/managemen/')) return null;
        $root = rtrim($publicRoot ?? FCPATH, '/\\') . '/';
        // Older uploads replaced spaces only when moving the file, not in the DB.
        foreach (array_unique([$path, str_replace(' ', '_', $path)]) as $candidate) {
            if (is_file($root . $candidate)) return $candidate;
        }
        return null;
    }

    public static function url(?string $stored): string
    {
        $stored = trim($stored ?? '');
        if (preg_match('~^https?://~i', $stored)) return $stored;
        $path = self::localPath($stored);
        if ($path === null) return '';
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        return base_url($encoded) . '?v=' . filemtime(FCPATH . $path);
    }
}
