<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

class Transaction
{
    /**
     * 트랜잭션 단위 업무 실행
     */
    public static function run(callable $callback)
    {
        $pdo = Database::getConnection();

        // 기존 트랜잭션이 있으면 해당 트랜잭션에 참여
        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        $pdo->beginTransaction();

        try {

            // 업무 로직 실행
            $result = $callback($pdo);

            // 정상 처리
            $pdo->commit();

            return $result;

        } catch (Throwable $e) {

            // 오류 발생 시 롤백
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // 공통 ExceptionHandler로 예외 전달
            throw $e;
        }
    }

    /**
     * 트랜잭션 활성화 여부
     */
    public static function isActive(): bool
    {
        return Database::getConnection()
            ->inTransaction();
    }
}