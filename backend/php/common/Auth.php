<?php

declare(strict_types=1);

class Auth
{
    private static $config = [];

    /**
     * Session 초기화
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        self::$config = require APP_ROOT
            . '/config/session.php';

        session_name(self::$config['name']);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        ini_set(
            'session.gc_maxlifetime',
            (string) self::$config['timeout']
        );

        session_set_cookie_params(
            self::$config['cookie']
        );

        if (!session_start()) {
            throw new RuntimeException(
                'Session initialization failed.'
            );
        }

        self::checkTimeout();
    }

    /**
     * 로그인 처리
     */
    public static function login(array $user): void
    {
        self::start();

        $_SESSION = [];

        if (!session_regenerate_id(true)) {
            throw new RuntimeException(
                'Session regeneration failed.'
            );
        }

        $_SESSION['auth'] = [
            'user_id' => (string) $user['user_id'],
            'login_id' => $user['login_id'],
            'user_name' => $user['user_name'],
            'login_at' => time(),
            'last_activity' => time()
        ];
    }

    /**
     * 로그인 여부 확인
     */
    public static function check(): bool
    {
        self::start();

        return isset($_SESSION['auth']['user_id']);
    }

    /**
     * 현재 로그인 사용자 정보
     */
    public static function user(): ?array
    {
        return self::check()
            ? $_SESSION['auth']
            : null;
    }

    /**
     * 현재 로그인 사용자 ID
     */
    public static function id(): ?string
    {
        $user = self::user();

        return $user['user_id'] ?? null;
    }

    /**
     * 로그인 필수 확인
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {

            throw new ApiException(
                'UNAUTHORIZED',
                '로그인이 필요합니다.',
                401
            );
        }
    }

    /**
     * Session Timeout 확인
     */
    private static function checkTimeout(): void
    {
        if (!isset($_SESSION['auth'])) {
            return;
        }

        $lastActivity =
            $_SESSION['auth']['last_activity'] ?? 0;

        $timeout = self::$config['timeout'];

        if (time() - $lastActivity >= $timeout) {

            $_SESSION = [];

            if (!session_regenerate_id(true)) {
                throw new RuntimeException(
                    'Session regeneration failed.'
                );
            }

            return;
        }

        $_SESSION['auth']['last_activity'] = time();
    }

    /**
     * 로그아웃 처리
     */
    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax'
            ]
        );

        session_destroy();
    }
}