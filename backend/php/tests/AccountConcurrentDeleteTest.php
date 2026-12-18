<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$familyId = '1';
$accountId = '9';

$worker = strtoupper($argv[1] ?? 'B');

if (!in_array($worker, ['A', 'B'], true)) {
    echo "Usage: php AccountConcurrentDeleteTest.php A|B\n";
    exit(1);
}

$holdSeconds = ($worker === 'A') ? 10 : 0;

$pdo = Database::getConnection();
$repository = new AccountRepository();

try {
    $pdo->exec(
        'SET SESSION innodb_lock_wait_timeout = 30'
    );

    echo "================================\n";
    echo "Concurrent Delete Worker {$worker}\n";
    echo "================================\n";

    Transaction::run(function () use (
        $repository,
        $familyId,
        $accountId,
        $worker,
        $holdSeconds
    ) {
        $startTime = microtime(true);

        echo "[{$worker}] Requesting lock...\n";

        $locked = $repository->lockById(
            $familyId,
            $accountId
        );

        $elapsed = microtime(true) - $startTime;

        echo "[{$worker}] Lock check completed : "
            . number_format($elapsed, 3)
            . " seconds\n";

        if (!$locked) {
            throw new ApiException(
                'ACCOUNT_NOT_FOUND',
                '계좌 정보를 찾을 수 없습니다.',
                404
            );
        }

        echo "[{$worker}] Lock acquired\n";

        if (!$repository->deactivate(
            $familyId,
            $accountId
        )) {
            throw new RuntimeException(
                'Account deactivation failed.'
            );
        }

        echo "[{$worker}] Account deactivated\n";

        if ($holdSeconds > 0) {
            echo "[{$worker}] Holding lock for "
                . $holdSeconds . " seconds...\n";

            sleep($holdSeconds);
        }
    });

    echo "[{$worker}] COMMIT completed\n";

    echo "Transaction : "
        . ($pdo->inTransaction() ? 'OPEN' : 'CLOSED')
        . "\n";

    echo "Result : PASS\n";

    exit(0);

} catch (ApiException $e) {
    echo "[{$worker}] API Error : "
        . $e->getErrorCode() . "\n";

    echo "Transaction : "
        . ($pdo->inTransaction() ? 'OPEN' : 'CLOSED')
        . "\n";

    exit(1);

} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";

    echo "Transaction : "
        . ($pdo->inTransaction() ? 'OPEN' : 'CLOSED')
        . "\n";

    exit(1);
}