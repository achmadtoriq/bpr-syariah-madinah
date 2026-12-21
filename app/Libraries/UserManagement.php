<?php

namespace App\Libraries;

use App\Models\UserModel;

final class UserManagement
{
    public static function assertPassword(string $password): void
    {
        if (mb_strlen($password) < 12 || strlen($password) > 72) {
            throw new \DomainException('Password minimal 12 karakter dan maksimal 72 byte. Gunakan frasa sandi yang panjang.');
        }
    }

    public function change(int $actorId, string $action, ?int $targetId, array $input): int
    {
        $db = db_connect();
        $db->transBegin();
        try {
            // Serialize permission changes, preventing two admins removing the last admin concurrently.
            $locked = $db->table('user_management_lock')->where('id', 1)->set('revision', 'revision + 1', false)->update();
            if (!$locked || $db->affectedRows() !== 1) throw new \RuntimeException('Account management lock unavailable');
            $model = new UserModel();
            $actor = $model->find($actorId);
            if (!$actor || empty($actor['is_active']) || empty($actor['can_manage_users'])) throw new \DomainException('Hak pengelolaan akun sudah tidak tersedia.');
            if ($action === 'create') {
                $username = strtolower(trim($input['username']));
                if (!preg_match('/^[a-z0-9._-]{3,60}$/', $username)) throw new \DomainException('Username 3–60 karakter: huruf, angka, titik, garis bawah, atau tanda minus.');
                if ($model->where('LOWER(username)', $username)->countAllResults()) throw new \DomainException('Username sudah digunakan.');
                self::assertPassword($input['password']);
                $data = ['username' => $username, 'password' => password_hash($input['password'], PASSWORD_DEFAULT), 'is_active' => true, 'can_manage_users' => !empty($input['can_manage_users']), 'can_manage_wbs' => !empty($input['can_manage_wbs']), 'can_manage_complaints' => (bool) ($input['can_manage_complaints'] ?? true), 'can_manage_website' => (bool) ($input['can_manage_website'] ?? true), 'auth_version' => 0, 'password_change_recommended' => true];
                if (!$data['can_manage_users'] && !$data['can_manage_wbs'] && !$data['can_manage_complaints'] && !$data['can_manage_website']) throw new \DomainException('Pilih minimal satu hak akses untuk pengguna.');
                $id = $model->insert($data, true);
                if (!$id) throw new \RuntimeException('User insert failed');
                $target = ['id' => $id, 'username' => $username];
                $details = 'Akun baru; WBS=' . (int) $data['can_manage_wbs'] . '; Manajemen User=' . (int) $data['can_manage_users'];
            } else {
                $target = $model->find($targetId);
                if (!$target) throw new \DomainException('Akun tidak ditemukan.');
                if (strtolower($target['username']) === 'superadmin' && strtolower($actor['username']) !== 'superadmin') {
                    throw new \DomainException('Akun superadmin hanya dapat diubah oleh superadmin.');
                }
                $id = (int) $target['id'];
                $data = ['auth_version' => (int) $target['auth_version'] + 1];
                if ($action === 'status') {
                    $data['is_active'] = (bool) $input['is_active'];
                    if ($id === $actorId && !$data['is_active']) throw new \DomainException('Anda tidak dapat menonaktifkan akun sendiri.');
                    $details = $data['is_active'] ? 'Akun diaktifkan' : 'Akun dinonaktifkan; sesi lama dibatalkan';
                } elseif ($action === 'permissions') {
                    $data['can_manage_users'] = !empty($input['can_manage_users']);
                    $data['can_manage_wbs'] = !empty($input['can_manage_wbs']);
                    $data['can_manage_complaints'] = (bool) ($input['can_manage_complaints'] ?? $target['can_manage_complaints'] ?? true);
                    $data['can_manage_website'] = (bool) ($input['can_manage_website'] ?? $target['can_manage_website'] ?? true);
                    if (!$data['can_manage_users'] && !$data['can_manage_wbs'] && !$data['can_manage_complaints'] && !$data['can_manage_website']) throw new \DomainException('Pilih minimal satu hak akses untuk pengguna.');
                    if ($id === $actorId && !$data['can_manage_users']) throw new \DomainException('Anda tidak dapat mencabut hak Manajemen User milik akun sendiri.');
                    $details = 'WBS=' . (int) $data['can_manage_wbs'] . '; Manajemen User=' . (int) $data['can_manage_users'];
                } elseif ($action === 'delete') {
                    if (strtolower($actor['username']) !== 'superadmin') throw new \DomainException('Hanya superadmin yang dapat menghapus user.');
                    if ($id === $actorId || strtolower($target['username']) === 'superadmin') throw new \DomainException('Akun superadmin dan akun sendiri tidak dapat dihapus.');
                    if (($input['confirm_username'] ?? '') !== $target['username']) throw new \DomainException('Ketik username yang sesuai untuk mengonfirmasi penghapusan.');
                    $data['is_active'] = false;
                    $details = 'Akun dihapus permanen; akses login dihentikan; riwayat aktivitas dipertahankan';
                } elseif ($action === 'reset_password') {
                    self::assertPassword($input['password']);
                    $data['password'] = password_hash($input['password'], PASSWORD_DEFAULT);
                    $data['password_change_recommended'] = true;
                    $details = 'Password direset; semua sesi lama dibatalkan';
                } else {
                    throw new \DomainException('Tindakan tidak tersedia.');
                }
                $remainingActive = $data['is_active'] ?? (bool) $target['is_active'];
                $remainingAdmin = $data['can_manage_users'] ?? (bool) $target['can_manage_users'];
                if (!empty($target['is_active']) && !empty($target['can_manage_users']) && (!$remainingActive || !$remainingAdmin)) {
                    if ($model->where('id !=', $id)->where('is_active', true)->where('can_manage_users', true)->countAllResults() < 1) throw new \DomainException('Minimal satu admin utama harus tetap aktif.');
                }
                if ($action === 'delete') {
                    if (!$model->delete($id)) throw new \RuntimeException('User delete failed');
                } elseif (!$model->update($id, $data)) throw new \RuntimeException('User update failed');
            }
            if ($action === 'create' || $action === 'permissions') $details .= '; Pengaduan Nasabah=' . (int) $data['can_manage_complaints'] . '; Website=' . (int) $data['can_manage_website'];
            (new UserActivity())->audit($actor, $target, $action, $details);
            if (!$db->transStatus()) throw new \RuntimeException('User transaction failed');
            $db->transCommit();
            return (int) $id;
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }
    public function changeOwnPassword(int $id, string $current, string $password): void
    {
        self::assertPassword($password);
        $db = db_connect();
        $db->transBegin();
        try {
            $locked = $db->table('user_management_lock')->where('id', 1)->set('revision', 'revision + 1', false)->update();
            if (!$locked || $db->affectedRows() !== 1) throw new \RuntimeException('Account management lock unavailable');
            $model = new UserModel();
            $user = $model->find($id);
            if (!$user || empty($user['is_active'])) throw new \DomainException('Akun tidak tersedia.');
            if (strlen($current) > 1024 || !password_verify($current, $user['password'])) throw new \DomainException('Password saat ini tidak sesuai.');
            if (password_verify($password, $user['password'])) throw new \DomainException('Gunakan password baru yang berbeda dari password saat ini.');
            if (!$model->update($id, ['password' => password_hash($password, PASSWORD_DEFAULT), 'password_change_recommended' => false, 'auth_version' => (int) $user['auth_version'] + 1])) throw new \RuntimeException('Password update failed');
            (new UserActivity())->audit($user, $user, 'change_password', 'Password diubah oleh pemilik akun; sesi lama dibatalkan');
            if (!$db->transStatus()) throw new \RuntimeException('Password transaction failed');
            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

}
