<?php

namespace App\Libraries;

use CodeIgniter\HTTP\IncomingRequest;

final class UserActivity
{
    public function loginEvent(IncomingRequest $request, string $event, string $username, ?int $id = null): void
    {
        $saved = db_connect()->table('user_login_events')->insert([
            'user_id' => $id, 'username' => mb_substr($username, 0, 100), 'event' => $event,
            'ip_address' => mb_substr($request->getIPAddress(), 0, 45),
            'user_agent' => mb_substr($request->getHeaderLine('User-Agent'), 0, 500),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$saved) throw new \RuntimeException('Login activity was not recorded');
        if ($id && in_array($event, ['success', 'logout'], true)) {
            ActivityAuditLog::record($request, ['id' => $id, 'username' => $username], 302, $event === 'success' ? 'login' : 'logout');
        }
    }

    public function audit(array $actor, array $target, string $action, string $details = ''): void
    {
        $saved = db_connect()->table('user_management_audits')->insert([
            'actor_id' => $actor['id'], 'actor_name' => $actor['username'],
            'target_id' => $target['id'], 'target_name' => $target['username'],
            'action' => $action, 'details' => $details, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$saved) throw new \RuntimeException('User management activity was not recorded');
    }
}
