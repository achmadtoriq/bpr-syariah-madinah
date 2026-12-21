<?php

namespace App\Libraries;

use App\Models\UserModel;
use CodeIgniter\HTTP\IncomingRequest;
use Firebase\JWT\ExpiredException;

/** Checks current account state for both access and refresh tokens. */
final class UserAuthentication
{
    public function authenticate(IncomingRequest $request): ?array
    {
        helper('jwt');
        $refresh = false;
        try {
            $token = $request->getCookie('access_token');
            if (!$token) {
                $refresh = true;
            } else {
                try {
                    $claims = decodeJWT($token);
                    if (isset($claims->type) && $claims->type !== 'access') return null;
                } catch (ExpiredException $exception) {
                    $refresh = true;
                }
            }
            if ($refresh) {
                $refreshToken = $request->getCookie('refresh_token');
                if (!$refreshToken) return null;
                $claims = decodeJWT($refreshToken);
                if (($claims->type ?? '') !== 'refresh') return null;
            }
            $user = (new UserModel())->find($claims->uid ?? 0);
            if (!$user || !(bool) ($user['is_active'] ?? true) || (int) ($claims->ver ?? 0) !== (int) ($user['auth_version'] ?? 0)) return null;
            $this->remember($user);
            if ($refresh) $this->cookie($request, 'access_token', generateAccessToken($user), 120);
            return $user;
        } catch (\Throwable $exception) {
            return null;
        }
    }

    public function remember(array $user): void
    {
        session()->set(['isLoggedIn' => true, 'user_id' => (int) $user['id'], 'user' => $user['username'], 'can_manage_users' => (bool) ($user['can_manage_users'] ?? false), 'can_manage_wbs' => (bool) ($user['can_manage_wbs'] ?? false), 'can_manage_complaints' => !empty($user['can_manage_users']) || (bool) ($user['can_manage_complaints'] ?? true), 'can_manage_website' => !empty($user['can_manage_users']) || (bool) ($user['can_manage_website'] ?? true), 'password_change_recommended' => (bool) ($user['password_change_recommended'] ?? false), 'wbs_actor' => $user['username'], 'logout' => '/logout']);
    }

    public function login(IncomingRequest $request, array $user): void
    {
        helper('jwt');
        session()->regenerate(true);
        $this->remember($user);
        $this->cookie($request, 'access_token', generateAccessToken($user), 120);
        $this->cookie($request, 'refresh_token', generateRefreshToken($user), 7 * 86400);
    }

    private function cookie(IncomingRequest $request, string $name, string $value, int $seconds): void
    {
        service('response')->setCookie($name, $value, $seconds, '', '/', '', $request->isSecure(), true, 'Lax');
    }

    public function clear(): void
    {
        session()->remove(['isLoggedIn', 'user_id', 'user', 'can_manage_users', 'can_manage_wbs', 'can_manage_complaints', 'can_manage_website', 'password_change_recommended', 'wbs_actor', 'logout']);
        service('response')->deleteCookie('access_token', '')->deleteCookie('refresh_token', '');
    }
}
