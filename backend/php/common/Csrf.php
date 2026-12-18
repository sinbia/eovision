<?php

declare(strict_types=1);

class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    /**
     * CSRF Token 조회 및 생성
     */
    public static function token(): string
    {
        Auth::start();

        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] =
                bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * CSRF Token 재발급
     */
    public static function regenerate(): string
    {
        Auth::start();

        $_SESSION[self::SESSION_KEY] =
            bin2hex(random_bytes(32));

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * CSRF Token 검증
     */
    public static function validate(): void
    {
        Auth::start();

        $sessionToken =
            $_SESSION[self::SESSION_KEY] ?? null;

        $requestToken =
            Request::header('X-CSRF-Token');

        if (
            !is_string($sessionToken)
            || !is_string($requestToken)
            || !hash_equals(
                $sessionToken,
                $requestToken
            )
        ) {
            throw new ApiException(
                'CSRF_TOKEN_INVALID',
                '유효하지 않은 보안 토큰입니다.',
                403
            );
        }
    }

    /**
     * HTTP Method 기준 CSRF 검증
     */
    public static function protect(): void
    {
        $safeMethods = [
            'GET',
            'HEAD',
            'OPTIONS'
        ];

        if (in_array(
            Request::method(),
            $safeMethods,
            true
        )) {
            return;
        }

        self::validate();
    }
}