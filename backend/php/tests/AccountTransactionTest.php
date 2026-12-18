<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$pdo = Database::getConnection();
$repository = new AccountRepository($pdo);

$familyId = '1';
$memberId = '1';

$accountName = 'Rollback Test ' . bin2hex(random_bytes(8));
$accountId = null;

$expectedError = false;

try {
    Transaction::run(function () use (
        $repository,
        $familyId,
        $memberId,
        $accountName,
        &$accountId
    ) {
        // 1. 계좌 등록
        $accountId = $repository->insert(
            $familyId,
            [
                'accountName'     => $accountName,
                'accountType'     => 'BANK',
                'institutionName' => 'Rollback Test Bank',
                'initialBalance'  => '1000000.00',
                'initialDate'     => date('Y-m-d'),
                'description'     => 'Transaction rollback test',
            ]
        );

        echo '[PASS] Account INSERT : '
            . $accountId . PHP_EOL;

        // 2. 정상 소유자 등록
        $repository->insertOwner(
            $accountId,
            $memberId,
            '100.00'
        );

        echo '[PASS] First Owner INSERT' . PHP_EOL;

        // 3. 동일 소유자 중복 등록
        echo '[TEST] Duplicate Owner INSERT' . PHP_EOL;

        $repository->insertOwner(
            $accountId,
            $memberId,
            '100.00'
        );
    });

    echo '[FAIL] Transaction unexpectedly committed'
        . PHP_EOL;

} catch (PDOException $e) {

    $mysqlErrorCode = (int) ($e->errorInfo[1] ?? 0);

    if ($mysqlErrorCode === 1062) {
        $expectedError = true;

        echo '[PASS] Duplicate Entry detected'
            . PHP_EOL;

        echo 'MySQL Error Code : '
            . $mysqlErrorCode . PHP_EOL;

    } else {
        echo '[FAIL] Unexpected PDO Error : '
            . $e->getMessage() . PHP_EOL;
    }

} catch (Throwable $e) {
    echo '[FAIL] Unexpected Error : '
        . $e->getMessage() . PHP_EOL;
}

// 4. 계좌 데이터 확인
$stmt = $pdo->prepare("
    SELECT COUNT(*)
      FROM tb_account
     WHERE family_id = :family_id
       AND account_name = :account_name
");

$stmt->execute([
    'family_id'    => $familyId,
    'account_name' => $accountName,
]);

$accountCount = (int) $stmt->fetchColumn();

// 5. 소유자 데이터 확인
$stmt = $pdo->prepare("
    SELECT COUNT(*)
      FROM tb_account_owner
     WHERE account_id = :account_id
");

$stmt->execute([
    'account_id' => $accountId,
]);

$ownerCount = (int) $stmt->fetchColumn();

// 6. Transaction 종료 여부 확인
$transactionActive = $pdo->inTransaction();

$passed = $expectedError
    && $accountId !== null
    && $accountCount === 0
    && $ownerCount === 0
    && !$transactionActive;

echo PHP_EOL;
echo '==============================' . PHP_EOL;
echo 'Account Count : ' . $accountCount . PHP_EOL;
echo 'Owner Count   : ' . $ownerCount . PHP_EOL;
echo 'Transaction   : '
    . ($transactionActive ? 'ACTIVE' : 'CLOSED')
    . PHP_EOL;
echo 'Result        : '
    . ($passed ? 'PASS' : 'FAIL')
    . PHP_EOL;
echo '==============================' . PHP_EOL;

exit($passed ? 0 : 1);