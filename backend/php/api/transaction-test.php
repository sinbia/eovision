<?php

declare(strict_types=1);

require_once __DIR__ . '/../common/Request.php';
require_once __DIR__ . '/../common/Response.php';
require_once __DIR__ . '/../common/Transaction.php';
require_once __DIR__ . '/../common/ExceptionHandler.php';

ExceptionHandler::register();

$type = Request::query('type', 'commit');

$pdo = Database::getConnection();

// 실행 전 데이터 건수
$beforeCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM tb_test_transaction'
)->fetchColumn();

$result = Transaction::run(
    function (PDO $pdo) use ($type) {

        $sql = "
            INSERT INTO tb_test_transaction (
                test_name,
                created_at
            ) VALUES (
                :test_name,
                NOW()
            )
        ";

        $stmt = $pdo->prepare($sql);

        // 첫 번째 데이터 등록
        $stmt->execute([
            'test_name' => 'Transaction Test 1'
        ]);

        // 두 번째 데이터 등록
        $stmt->execute([
            'test_name' => 'Transaction Test 2'
        ]);

        // 강제 오류 발생
        if ($type === 'rollback') {

            throw new ApiException(
                'TRANSACTION_TEST_ERROR',
                '트랜잭션 롤백 테스트입니다.',
                422
            );
        }

        return [
            'insertedCount' => 2
        ];
    }
);

// 실행 후 데이터 건수
$afterCount = (int) $pdo->query(
    'SELECT COUNT(*) FROM tb_test_transaction'
)->fetchColumn();

Response::success([
    'type' => $type,
    'beforeCount' => $beforeCount,
    'afterCount' => $afterCount,
    'insertedCount' => $result['insertedCount'],
    'transactionActive' => Transaction::isActive()
]);