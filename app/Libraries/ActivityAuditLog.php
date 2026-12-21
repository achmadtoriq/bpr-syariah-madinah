<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\IncomingRequest;

final class ActivityAuditLog
{
    public static function canSeeOwn(): bool
    {
        return (bool) session('can_manage_users') && strtolower((string) session('user')) === 'superadmin';
    }

    /** Apply before filtering/counting/pagination, including username-only legacy events. */
    public static function visible(BaseBuilder $query, string $idField = 'actor_id', string $nameField = 'actor_name'): BaseBuilder
    {
        if (!self::canSeeOwn()) {
            $query->groupStart()->where($idField . ' !=', (int) session('user_id'))->orWhere($idField, null)->groupEnd();
            $query->where('LOWER(' . $nameField . ') !=', strtolower((string) session('user')));
            $query->where('LOWER(' . $nameField . ') !=', 'superadmin');
        }
        return $query;
    }

    public static function record(IncomingRequest $request, array $actor, int $status, ?string $action = null): void
    {
        $method = strtoupper($request->getMethod());
        $action ??= match ($method) { 'GET', 'HEAD' => 'view', 'DELETE' => 'delete', 'PUT', 'PATCH' => 'update', default => 'submit' };
        try {
            // Never store query strings, form contents, passwords, tokens, or report text.
            $saved = db_connect()->table('activity_audit_log')->insert([
                'actor_id' => $actor['id'], 'actor_name' => mb_substr($actor['username'], 0, 100),
                'action' => $action, 'method' => mb_substr($method, 0, 10),
                'path' => mb_substr('/' . ltrim($request->getUri()->getPath(), '/'), 0, 500),
                'status_code' => $status, 'ip_address' => mb_substr($request->getIPAddress(), 0, 45),
                'user_agent' => mb_substr($request->getUserAgent()->getAgentString(), 0, 500), 'created_at' => date('Y-m-d H:i:s'),
            ]);
            if (!$saved) throw new \RuntimeException('Audit insert failed');
        } catch (\Throwable $exception) {
            log_message('error', 'Pencatatan audit aktivitas gagal ({type}).', ['type' => get_class($exception)]);
        }
    }
}
