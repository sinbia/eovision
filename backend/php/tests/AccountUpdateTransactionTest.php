<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$pdo = Database::getConnection();
$repository = new AccountRepository($pdo);

$familyId = '1';
$accountId = '4';
$memberId = '1';

// 1. 수정 전 데이터 저장
$beforeAccount = $repository->findById(
    $familyId,
    $accountId
);

$beforeOwners = $repository->findOwnersByAccountId(
    $familyId,
    $accountId
);

if ($beforeAccount === null || count($beforeOwners) === 0) {
    echo '[FAIL] Test account not found' . PHP_EOL;
    exit(1);
}

echo '[PASS] Original account loaded' . PHP_EOL;
echo 'Original Balance : '
    . $beforeAccount['initial_balance'] . PHP_EOL;
echo 'Original Owners  : '
    . count($beforeOwners) . PHP_EOL;

$expectedError = false;
$duplicateStage = false;

try {
    Transaction::run(function () use (
        $repository,
        $familyId,
        $accountId,
        $memberId,
        &$duplicateStage
    ) {
        // 2. 계좌 잠금
        if (!$repository->lockById(
            $familyId,
            $accountId
        )) {
            throw new RuntimeException(
                'Account lock failed.'
            );
        }

        echo '[PASS] Account locked' . PHP_EOL;

        // 3. 계좌 정보 강제 수정
        $repository->update(
            $familyId,
            $accountId,
            [
                'accountName'     => 'Rollback Update Test',
                'accountType'     => 'BANK',
                'institutionName' => 'Rollback Bank',
                'initialBalance'  => '1000.00',
                'initialDate'     => date('Y-m-d'),
                'description'     => 'Rollback update test',
            ]
        );

        $updated = $repository->findById(
            $familyId,
            $accountId
        );

        if ($updated === null
            || $updated['initial_balance'] !== '1000.00'
            || $updated['account_name'] !== 'Rollback Update Test'
        ) {
            throw new RuntimeException(
                'Account update verification failed.'
            );
        }

        echo '[PASS] Account UPDATE' . PHP_EOL;

        // 4. 기존 소유자 삭제
        $repository->deleteOwners(
            $familyId,
            $accountId
        );

        $owners = $repository->findOwnersByAccountId(
            $familyId,
            $accountId
        );

        if (count($owners) !== 0) {
            throw new RuntimeException(
                'Owner delete verification failed.'
            );
        }

        echo '[PASS] Original Owners DELETE' . PHP_EOL;

        // 5. 신규 소유자 등록
        $repository->insertOwner(
            $accountId,
            $memberId,
            '100.00'
        );

        echo '[PASS] New Owner INSERT' . PHP_EOL;

        // 6. 중복 소유자 등록으로 오류 발생
        echo '[TEST] Duplicate Owner INSERT' . PHP_EOL;

        $duplicateStage = true;

        $repository->insertOwner(
            $accountId,
            $memberId,
            '100.00'
        );

        // 중복 제약조건이 작동하지 않더라도
        // 테스트 데이터가 COMMIT되지 않도록 방지
        throw new RuntimeException(
            'Expected duplicate error was not raised.'
        );
    });

} catch (PDOException $e) {

    $mysqlErrorCode = (int) ($e->errorInfo[1] ?? 0);

    if ($duplicateStage && $mysqlErrorCode === 1062) {
        $expectedError = true;

        echo '[PASS] Duplicate Entry detected' . PHP_EOL;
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

// 7. Rollback 이후 데이터 조회
$afterAccount = $repository->findById(
    $familyId,
    $accountId
);

$afterOwners = $repository->findOwnersByAccountId(
    $familyId,
    $accountId
);

// 8. 수정 전후 전체 데이터 비교
$accountRestored = $beforeAccount === $afterAccount;
$ownersRestored = $beforeOwners === $afterOwners;
$transactionClosed = !$pdo->inTransaction();

$passed = $expectedError
    && $accountRestored
    && $ownersRestored
    && $transactionClosed;

echo PHP_EOL;
echo '================================' . PHP_EOL;

echo 'Account Restored : '
    . ($accountRestored ? 'PASS' : 'FAIL')
    . PHP_EOL;

echo 'Owners Restored  : '
    . ($ownersRestored ? 'PASS' : 'FAIL')
    . PHP_EOL;

echo 'Transaction      : '
    . ($transactionClosed ? 'CLOSED' : 'ACTIVE')
    . PHP_EOL;

echo 'Result           : '
    . ($passed ? 'PASS' : 'FAIL')
    . PHP_EOL;

echo '================================' . PHP_EOL;

exit($passed ? 0 : 1);