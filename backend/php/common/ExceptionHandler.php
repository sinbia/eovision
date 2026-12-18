<?php

declare(strict_types=1);

require_once __DIR__ . '/ApiException.php';
require_once __DIR__ . '/Response.php';

class ExceptionHandler
{
    /**
     * 공통 예외 처리 등록
     */
    public static function register(): void
    {
        set_exception_handler([
            self::class,
            'handle'
        ]);
    }

    /**
     * 예외 유형별 공통 처리
     */
    public static function handle(
        Throwable $e
    ): void {

        // 업무 예외
        if ($e instanceof ApiException) {

            Response::error(
                $e->getErrorCode(),
                $e->getMessage(),
                $e->getHttpStatus(),
                $e->getErrorData()
            );

            return;
        }

        // 데이터베이스 예외
        if ($e instanceof PDOException) {

            self::writeLog($e);

            Response::error(
                'DB_ERROR',
                '데이터베이스 처리 중 오류가 발생했습니다.',
                500
            );

            return;
        }

        // 잘못된 요청
        if ($e instanceof InvalidArgumentException) {

            Response::error(
                'INVALID_REQUEST',
                '잘못된 요청 데이터입니다.',
                400
            );

            return;
        }

        // 기타 시스템 예외
        self::writeLog($e);

        Response::error(
            'INTERNAL_ERROR',
            '시스템 처리 중 오류가 발생했습니다.',
            500
        );
    }

    /**
     * 시스템 오류 로그 기록
     */
    private static function writeLog(
        Throwable $e
    ): void {

        error_log(sprintf(
            '[%s] %s: %s in %s:%d',
            date('c'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));
    }
}