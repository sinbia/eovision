<?php

declare(strict_types=1);

class Response
{
    /**
     * 정상 응답
     */
    public static function success(
        $data = null,
        string $message = '정상 처리되었습니다.',
        string $code = 'SUCCESS',
        int $status = 200
    ): void {
        self::send(
            true,
            $code,
            $message,
            $data,
            $status
        );
    }

    /**
     * 오류 응답
     */
    public static function error(
        string $code = 'INTERNAL_ERROR',
        string $message = '오류가 발생했습니다.',
        int $status = 500,
        $data = null
    ): void {
        self::send(
            false,
            $code,
            $message,
            $data,
            $status
        );
    }

    /**
     * 공통 JSON 응답 처리
     */
    private static function send(
        bool $success,
        string $code,
        string $message,
        $data,
        int $status
    ): void {

        $json = json_encode([
            'success'   => $success,
            'code'      => $code,
            'message'   => $message,
            'data'      => $data,
            'timestamp' => date('c')
        ], JSON_UNESCAPED_UNICODE
         | JSON_UNESCAPED_SLASHES
         | JSON_PRETTY_PRINT);

        if ($json === false) {
            $status = 500;
            $json = '{"success":false,"code":"JSON_ERROR",'
                  . '"message":"Response encoding failed.",'
                  . '"data":null}';
        }

        http_response_code($status);

        header(
            'Content-Type: application/json; charset=utf-8'
        );

        echo $json;

        exit;
    }
}