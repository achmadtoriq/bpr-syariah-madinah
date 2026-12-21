<?php

function user_login_event_label(string $event): string
{
    return ['success' => 'Login berhasil', 'failed' => 'Login gagal', 'inactive' => 'Akun nonaktif', 'blocked' => 'Dibatasi sementara', 'logout' => 'Logout'][$event] ?? $event;
}

function user_audit_label(string $action): string
{
    return ['create' => 'Tambah akun', 'delete' => 'Hapus akun', 'status' => 'Ubah status akun', 'permissions' => 'Ubah hak akses', 'reset_password' => 'Reset password', 'bootstrap' => 'Penyiapan admin utama', 'change_password' => 'Ubah password pribadi'][$action] ?? $action;
}

function user_activity_time(string $value): string
{
    return (new DateTimeImmutable($value, new DateTimeZone(config('App')->appTimezone)))
        ->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d M Y, H.i') . ' WIB';
}
