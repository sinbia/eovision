<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$familyId = '1';
$accountId = '9';

$worker = strtoupper($argv[1] ?? '');
$holdSeconds = ($worker === 'A') ? 10 : 0;

if (!in_array($worker, ['A', 'B'], true)) {
    echo "Usage: php AccountConcurrentUpdateTest.php A|B\n";
    exit(1);
}

$pdo = Database::getConnection();
$repository = new AccountRepository();

$data = [
    'accountName' => 'Concurrent Update ' . $worker,
    'accountType' => 'BANK',
    'institutionName' => 'Test Bank',
    'initialBalance' => $worker === 'A'
        ? '200000.00'
        : '300000.00',
    'initialDate' => '2026-12-17',
    'description' => 'Concurrency Test ' . $worker
];

$owners = $worker === 'A'
    ? [
        ['memberId' => '1', 'ownershipRatio' => '60.00'],
        ['memberId' => '2', 'ownershipRatio' => '40.00']
    ]
    : [
        ['memberId' => '1', 'ownershipRatio' => '70.00'],
        ['memberId' => '3', 'ownershipRatio' => '30.00']
    ];

try {
    $pdo->exec(
        'SET SESSION innodb_lock_wait_timeout = 30'
    );

    echo "================================\n";
    echo "Concurrent Update Worker {$worker}\n";
    echo "================================\n";

    Transaction::run(function () use (
        $repository,
        $familyId,
        $accountId,
        $worker,
        $holdSeconds,
        $data,
        $owners
    ) {
        $startTime = microtime(true);

        echo "[{$worker}] Requesting lock...\n";

        if (!$repository->lockById($familyId, $accountId)) {
            throw new RuntimeException('Account not found.');
        }

        $elapsed = microtime(true) - $startTime;

        echo "[{$worker}] Lock acquired : "
            . number_format($elapsed, 3)
            . " seconds\n";

        $repository->update(
            $familyId,
            $accountId,
            $data
        );

        $repository->deleteOwners(
            $familyId,
            $accountId
        );

        foreach ($owners as $owner) {
            $repository->insertOwner(
                $accountId,
                $owner['memberId'],
                $owner['ownershipRatio']
            );
        }

        echo "[{$worker}] Account updated\n";
        echo "[{$worker}] Owners updated\n";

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

} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";

    echo "Transaction : "
        . ($pdo->inTransaction() ? 'OPEN' : 'CLOSED')
        . "\n";

    exit(1);
}