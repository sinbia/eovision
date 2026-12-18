<?php

declare(strict_types=1);

class Request
{
    private static $jsonData = null;

    /**
     * HTTP Method 조회
     */
    public static function method(): string
    {
        return strtoupper(
            $_SERVER['REQUEST_METHOD'] ?? 'GET'
        );
    }

    /**
     * 요청 URL 경로 조회
     */
    public static function path(): string
    {
        return parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        ) ?: '/';
    }

    /**
     * GET 파라미터 조회
     */
    public static function query(
        string $key,
        $default = null
    ) {
        return $_GET[$key] ?? $default;
    }

    /**
     * POST Form 파라미터 조회
     */
    public static function post(
        string $key,
        $default = null
    ) {
        return $_POST[$key] ?? $default;
    }

    /**
     * JSON Body 전체 조회
     */
    public static function json(): array
    {
        if (self::$jsonData === null) {

            $body = file_get_contents('php://input');

            if ($body === false) {
                throw new RuntimeException(
                    'Request body read failed.'
                );
            }

            if (trim($body) === '') {
                self::$jsonData = [];
                return self::$jsonData;
            }

            $data = json_decode($body, true);

            if (
                json_last_error() !== JSON_ERROR_NONE
                || !is_array($data)
            ) {
                throw new InvalidArgumentException(
                    'Invalid JSON request body.'
                );
            }

            self::$jsonData = $data;
        }

        return self::$jsonData;
    }

    /**
     * JSON Body 개별 항목 조회
     */
    public static function input(
        string $key,
        $default = null
    ) {
        $data = self::json();

        return array_key_exists($key, $data)
            ? $data[$key]
            : $default;
    }

    /**
     * HTTP Header 조회
     */
    public static function header(
        string $name,
        $default = null
    ) {
        $key = strtoupper(
            str_replace('-', '_', $name)
        );

        if (
            $key === 'CONTENT_TYPE'
            || $key === 'CONTENT_LENGTH'
        ) {
            return $_SERVER[$key] ?? $default;
        }

        return $_SERVER['HTTP_' . $key] ?? $default;
    }

    /**
     * HTTP Method 비교
     */
    public static function isMethod(
        string $method
    ): bool {
        return self::method() === strtoupper($method);
    }

    /**
     * 클라이언트 IP 주소 반환
     */
    public static function ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return 'unknown';
        }

        return $ip;
    }    
}