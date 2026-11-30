<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use App\Security\Jwt;
use App\Security\SessionAuth;

/**
 * Studio-wide authentication gate.
 *
 * By default every route requires a session (or a valid API credential).
 * Public delivery endpoints and the setup/login flow are explicitly
 * allow-listed; management APIs and UI pages are protected.
 */
class AuthGuard
{
    private const PUBLIC_EXACT = [
        '/auth/login',
        '/login',
        '/auth/me',
        '/setup',
        '/setup/status',
        '/setup/initialize',
        '/status',
    ];

    private const PUBLIC_PREFIX = [
        '/build/',
        '/assets/',
        '/t/',
        '/content/deliver/',
        '/content/preview/',
        '/content/menus/',
        '/content/assets/',
        '/theme/assets/',
    ];

    public static function handle(): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rtrim($path, '/') ?: '/';

        if (self::isPublic($path)) return;
        if (SessionAuth::check()) return;

        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $lower = [];
        foreach ($headers as $k => $v) {
            $lower[strtolower($k)] = $v;
        }

        // API keys stay under per-collection ACL control (AclMiddleware).
        if (!empty($lower['x-api-key'])) return;

        // Valid access token from the REST API.
        $auth = $lower['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (stripos($auth, 'bearer ') === 0) {
            $payload = Jwt::decode(trim(substr($auth, 7)), self::secret(), true);
            if ($payload && ($payload['type'] ?? 'access') === 'access') return;
        }

        $inertia = !empty($lower['x-inertia']);
        $wantsJson = $inertia
            || str_contains(strtolower($lower['accept'] ?? ''), 'application/json')
            || ($lower['x-requested-with'] ?? '') === 'XMLHttpRequest'
            || str_starts_with($path, '/content/')
            || str_starts_with($path, '/engine/')
            || str_starts_with($path, '/themes')
            || str_starts_with($path, '/databases')
            || str_starts_with($path, '/admin/')
            || str_starts_with($path, '/addons/')
            || str_starts_with($path, '/audit/');

        if ($inertia) {
            // Inertia expects 409 + X-Inertia-Location for auth redirects.
            http_response_code(409);
            header('X-Inertia-Location: /auth/login');
            header('Content-Type: application/json');
            echo json_encode(['error' => true, 'message' => 'Login diperlukan']);
            exit;
        }

        if ($wantsJson) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => true, 'code' => 'AUTH_REQUIRED', 'message' => 'Login diperlukan']);
            exit;
        }

        http_response_code(302);
        header('Location: /auth/login');
        exit;
    }

    private static function secret(): string
    {
        return $_ENV['JWT_SECRET'] ?? $_ENV['ENCRYPTION_KEY'] ?? 'bangrondb-admin-secret-change-me-32chars!';
    }

    private static function isPublic(string $path): bool
    {
        if (in_array($path, self::PUBLIC_EXACT, true)) return true;
        foreach (self::PUBLIC_PREFIX as $prefix) {
            if (str_starts_with($path, $prefix)) return true;
        }
        // Public form submission only; form management stays protected.
        return (bool) preg_match('#^/content/forms/[^/]+/submit$#', $path);
    }
}
