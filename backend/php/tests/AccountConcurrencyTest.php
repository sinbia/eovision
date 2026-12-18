<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$familyId = '1';
$accountId = '9';

$repository = new AccountRepository();
$pdo = Database::getConnection();

try {
    // Lock 대기 시간 최대 30초
    $pdo->exec(
        'SET SESSION innodb_lock_wait_timeout = 30'
    );

    echo "================================\n";
    echo "Account Concurrency Test\n";
    echo "================================\n";

    $startTime = microtime(true);

    Transaction::run(function () use (
        $repository,
        $familyId,
        $accountId,
        $startTime
    ) {
        echo "[WAIT] Requesting account lock...\n";

        $locked = $repository->lockById(
            $familyId,
            $accountId
        );

        $elapsed = microtime(true) - $startTime;

        if (!$locked) {
            throw new RuntimeException(
                'Account not found or inactive.'
            );
        }

        echo "[PASS] Account lock acquired\n";

        echo "Elapsed Time : "
            . number_format($elapsed, 3)
            . " seconds\n";
    });

    echo "================================\n";
    echo "Transaction : "
        . ($pdo->inTransaction() ? 'OPEN' : 'CLOSED')
        . "\n";
    echo "Result      : PASS\n";
    echo "================================\n";

    exit(0);

} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";

    echo "Transaction : "
        . ($pdo->inTransaction() ? 'OPEN' : 'CLOSED')
        . "\n";

    exit(1);
}