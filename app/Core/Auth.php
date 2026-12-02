<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Admin authentication, authorisation and audit logging.
 */
final class Auth
{
    private const SESSION_ID = '_admin_id';
    private const REMEMBER = 'applyhub_remember';
    private const REMEMBER_DAYS = 30;
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_MINUTES = 15;
    private const LAST_ACTIVITY = '_admin_last_activity';

    /** @var array<string,mixed>|null */
    private static ?array $user = null;

    /** @var array<int,string>|null */
    private static ?array $permissions = null;

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function id(): ?int
    {
        $id = $_SESSION[self::SESSION_ID] ?? null;
        return is_numeric($id) ? (int) $id : null;
    }

    /** @return array<string,mixed>|null */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $id = self::id();
        if ($id === null) {
            return null;
        }

        $row = Database::first(
            'SELECT a.*, r.slug AS role_slug, r.name AS role_name
             FROM admin_users a
             JOIN roles r ON r.id = a.role_id
             WHERE a.id = :id AND a.is_active = 1 AND a.deleted_at IS NULL
             LIMIT 1',
            ['id' => $id]
        );

        if ($row === null) {
            self::forgetSession();
            return null;
        }

        return self::$user = $row;
    }

    public static function role(): ?string
    {
        return self::user()['role_slug'] ?? null;
    }

    /** @return array<int,string> */
    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }

        $user = self::user();
        if ($user === null) {
            return self::$permissions = [];
        }

        $rows = Database::select(
            'SELECT p.slug FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = :role',
            ['role' => $user['role_id']]
        );

        return self::$permissions = array_map(static fn (array $r): string => (string) $r['slug'], $rows);
    }

    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::role() === 'super_admin') {
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === 'super_admin';
    }

    /**
     * Attempt a login. Returns an error string on failure, null on success.
     */
    public static function attempt(string $email, string $password, bool $remember = false): ?string
    {
        $email = strtolower(trim($email));

        if ($email === '' || $password === '') {
            return 'Please enter both your email address and password.';
        }

        if (self::isRateLimited($email)) {
            return 'Too many failed attempts. Please wait a few minutes and try again.';
        }

        $admin = Database::first(
            'SELECT * FROM admin_users WHERE email = :email AND deleted_at IS NULL LIMIT 1',
            ['email' => $email]
        );

        $valid = $admin !== null
            && (int) $admin['is_active'] === 1
            && password_verify($password, (string) $admin['password_hash']);

        if (!$valid) {
            self::recordAttempt($email, false);
            self::log(null, 'login_failed', 'Failed sign-in attempt for ' . $email);
            return 'Those credentials do not match our records.';
        }

        self::recordAttempt($email, true);

        if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
            Database::execute(
                'UPDATE admin_users SET password_hash = :hash, password_changed_at = NOW() WHERE id = :id',
                ['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $admin['id']]
            );
        }

        session_regenerate_id(true);
        $_SESSION[self::SESSION_ID] = (int) $admin['id'];
        $_SESSION[self::LAST_ACTIVITY] = time();
        self::$user = null;
        self::$permissions = null;
        Csrf::rotate();
        unset($_SESSION['_old'], $_SESSION['_errors']);

        Database::execute(
            'UPDATE admin_users SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id',
            ['ip' => client_ip(), 'id' => $admin['id']]
        );

        if ($remember) {
            self::remember((int) $admin['id']);
        }

        self::log('login', 'Signed in to the admin panel');
        return null;
    }

    public static function logout(): void
    {
        $id = self::id();
        if ($id !== null) {
            Database::execute(
                'UPDATE admin_users SET remember_token_hash = NULL, remember_expires_at = NULL WHERE id = :id',
                ['id' => $id]
            );
        }
        self::log('logout', 'Signed out of the admin panel');
        self::forgetSession();
    }

    public static function enforceIdleTimeout(): void
    {
        if (!self::check()) {
            return;
        }

        $minutes = (int) config('app.idle_timeout_minutes', 60);
        $last = (int) ($_SESSION[self::LAST_ACTIVITY] ?? 0);

        if ($minutes > 0 && $last > 0 && (time() - $last) > ($minutes * 60)) {
            self::log('logout', 'Signed out after ' . $minutes . ' minutes of inactivity');
            self::forgetSession();

            if (str_starts_with(request_path(), '/admin')) {
                flash('error', 'Your session ended after ' . $minutes . ' minutes of inactivity. Please sign in again.');
                redirect('/admin/login');
            }
            return;
        }

        $_SESSION[self::LAST_ACTIVITY] = time();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['_intended'] = request_path();
            flash('error', 'Please sign in to continue.');
            redirect('/admin/login');
        }
    }

    public static function requirePermission(string $permission): void
    {
        self::requireLogin();
        if (!self::can($permission)) {
            http_response_code(403);
            \ApplyHub\Core\View::render('admin.forbidden', [
                'pageTitle' => 'Permission denied',
                'admin' => self::user(),
            ], 'admin.layout');
            exit;
        }
    }

    public static function log(?string $action = null, ?string $description = null, string $subjectType = '', ?int $subjectId = null): void
    {
        // Backwards-compatible argument order: log('login','description')
        if ($action !== null && $description !== null && !self::looksLikeAction($action)) {
            [$action, $description] = [$action, $description];
        }

        try {
            Database::execute(
                'INSERT INTO admin_activity_logs (admin_id, action, subject_type, subject_id, description, ip_address)
                 VALUES (:admin, :action, :type, :subject, :description, :ip)',
                [
                    'admin' => self::id(),
                    'action' => (string) $action,
                    'type' => $subjectType !== '' ? $subjectType : null,
                    'subject' => $subjectId,
                    'description' => $description,
                    'ip' => client_ip(),
                ]
            );
        } catch (\Throwable) {
            // Audit logging must never break a request.
        }
    }

    private static function looksLikeAction(string $action): bool
    {
        return (bool) preg_match('/^[a-z_]+$/', $action);
    }

    /* --------------------------------------------------------------
     | Remember me
     * -------------------------------------------------------------- */

    public static function attemptRememberedLogin(): void
    {
        $cookie = $_COOKIE[self::REMEMBER] ?? null;
        if (!is_string($cookie) || !str_contains($cookie, ':')) {
            return;
        }

        [$id, $token] = explode(':', $cookie, 2);
        if (!ctype_digit($id) || $token === '') {
            return;
        }

        $admin = Database::first(
            'SELECT * FROM admin_users
             WHERE id = :id AND is_active = 1 AND deleted_at IS NULL
               AND remember_token_hash IS NOT NULL
               AND remember_expires_at > NOW()
             LIMIT 1',
            ['id' => (int) $id]
        );

        if ($admin === null || !hash_equals((string) $admin['remember_token_hash'], hash('sha256', $token))) {
            self::clearRememberCookie();
            return;
        }

        session_regenerate_id(true);
        $_SESSION[self::SESSION_ID] = (int) $admin['id'];
        $_SESSION[self::LAST_ACTIVITY] = time();
        self::$user = null;
        self::$permissions = null;
    }

    public static function remember(int $adminId): void
    {
        $token = bin2hex(random_bytes(32));
        $expires = time() + (self::REMEMBER_DAYS * 86400);

        Database::execute(
            'UPDATE admin_users SET remember_token_hash = :hash, remember_expires_at = :expires WHERE id = :id',
            [
                'hash' => hash('sha256', $token),
                'expires' => date('Y-m-d H:i:s', $expires),
                'id' => $adminId,
            ]
        );

        setcookie(self::REMEMBER, $adminId . ':' . $token, [
            'expires' => $expires,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }

    private static function clearRememberCookie(): void
    {
        if (isset($_COOKIE[self::REMEMBER])) {
            setcookie(self::REMEMBER, '', ['expires' => time() - 3600, 'path' => '/']);
        }
    }

    /* --------------------------------------------------------------
     | Rate limiting
     * -------------------------------------------------------------- */

    private static function isRateLimited(string $email): bool
    {
        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM admin_login_attempts
             WHERE successful = 0
               AND (email = :email OR ip_address = :ip)
               AND attempted_at > (NOW() - INTERVAL :mins MINUTE)',
            ['email' => $email, 'ip' => client_ip(), 'mins' => self::WINDOW_MINUTES]
        );

        return $count >= self::MAX_ATTEMPTS;
    }

    private static function recordAttempt(string $email, bool $successful): void
    {
        Database::execute(
            'INSERT INTO admin_login_attempts (email, ip_address, successful) VALUES (:email, :ip, :ok)',
            ['email' => $email, 'ip' => client_ip(), 'ok' => $successful ? 1 : 0]
        );

        // Keep the table small on shared hosting.
        if (random_int(1, 50) === 1) {
            Database::execute('DELETE FROM admin_login_attempts WHERE attempted_at < (NOW() - INTERVAL 7 DAY)');
        }
    }

    private static function forgetSession(): void
    {
        unset($_SESSION[self::SESSION_ID], $_SESSION[self::LAST_ACTIVITY]);
        self::$user = null;
        self::$permissions = null;
        self::clearRememberCookie();
    }

    private function __construct()
    {
    }
}
