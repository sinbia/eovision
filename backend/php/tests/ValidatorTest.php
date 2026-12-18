<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$tests = [
    // ID 검증
    ['ID Normal', true, function () {
        Validator::id('1', 'ID');
    }],
    ['ID Max BIGINT', true, function () {
        Validator::id('9223372036854775807', 'ID');
    }],
    ['ID Overflow', false, function () {
        Validator::id('9223372036854775808', 'ID');
    }],
    ['ID Zero', false, function () {
        Validator::id('0', 'ID');
    }],
    ['ID Negative', false, function () {
        Validator::id('-1', 'ID');
    }],
    ['ID Invalid', false, function () {
        Validator::id('abc', 'ID');
    }],

    // 문자열 검증
    ['String Normal', true, function () {
        Validator::requiredString('Chronicle', 'Name', 100);
    }],
    ['String Empty', false, function () {
        Validator::requiredString('   ', 'Name', 100);
    }],
    ['String Too Long', false, function () {
        Validator::requiredString('ABCDE', 'Name', 4);
    }],
    ['Optional Null', true, function () {
        Validator::optionalString(null, 'Name', 100);
    }],

    // 코드값 검증
    ['Enum Normal', true, function () {
        Validator::enum('BANK', 'Type', ['CASH', 'BANK']);
    }],
    ['Enum Invalid', false, function () {
        Validator::enum('UNKNOWN', 'Type', ['CASH', 'BANK']);
    }],

    // 금액 검증
    ['Amount Normal', true, function () {
        Validator::amount('100000.50', 'Amount');
    }],
    ['Amount Zero', true, function () {
        Validator::amount('0.00', 'Amount');
    }],
    ['Amount Max', true, function () {
        Validator::amount('9999999999999.99', 'Amount');
    }],
    ['Amount Overflow', false, function () {
        Validator::amount('10000000000000', 'Amount');
    }],
    ['Amount Scale Invalid', false, function () {
        Validator::amount('100.123', 'Amount');
    }],
    ['Amount Negative Denied', false, function () {
        Validator::amount('-10000', 'Amount');
    }],
    ['Amount Negative Allowed', true, function () {
        Validator::amount('-10000', 'Amount', true);
    }],
    ['Amount Float Denied', false, function () {
        Validator::amount(100.50, 'Amount');
    }],

    // 날짜 검증
    ['Date Normal', true, function () {
        Validator::date('2026-12-17', 'Date');
    }],
    ['Date Leap Year', true, function () {
        Validator::date('2028-02-29', 'Date');
    }],
    ['Date Invalid Leap Year', false, function () {
        Validator::date('2026-02-29', 'Date');
    }],
    ['Date Invalid Month', false, function () {
        Validator::date('2026-13-01', 'Date');
    }],
    ['Date Invalid Format', false, function () {
        Validator::date('2026/12/17', 'Date');
    }],

    // 소유권 비율 검증
    ['Ratio Normal', true, function () {
        Validator::ownershipRatio('50.50', 'Ratio');
    }],
    ['Ratio Minimum', true, function () {
        Validator::ownershipRatio('0.01', 'Ratio');
    }],
    ['Ratio Maximum', true, function () {
        Validator::ownershipRatio('100.00', 'Ratio');
    }],
    ['Ratio Zero', false, function () {
        Validator::ownershipRatio('0.00', 'Ratio');
    }],
    ['Ratio Overflow', false, function () {
        Validator::ownershipRatio('100.01', 'Ratio');
    }],
    ['Ratio Negative', false, function () {
        Validator::ownershipRatio('-10', 'Ratio');
    }],
    ['Ratio Scale Invalid', false, function () {
        Validator::ownershipRatio('33.333', 'Ratio');
    }],
    ['Ratio Float Denied', false, function () {
        Validator::ownershipRatio(33.33, 'Ratio');
    }],
    ['Ratio Format', true, function () {
        $result = Validator::ownershipRatio('50.5', 'Ratio');

        if ($result !== '50.50') {
            throw new RuntimeException('Ratio format mismatch');
        }
    }],
    ['Ratio Units Sum', true, function () {
        $total = Validator::ownershipRatioToUnits('33.33')
            + Validator::ownershipRatioToUnits('33.33')
            + Validator::ownershipRatioToUnits('33.34');

        if ($total !== 10000) {
            throw new RuntimeException('Ratio sum mismatch');
        }
    }],    
];

$passed = 0;
$failed = 0;

foreach ($tests as $test) {
    list($name, $expected, $callback) = $test;

    try {
        $callback();
        $actual = true;

    } catch (ApiException $e) {
        $actual = false;

    } catch (Throwable $e) {
        $failed++;

        echo '[FAIL] ' . $name
            . ' - ' . $e->getMessage()
            . PHP_EOL;

        continue;
    }

    if ($actual === $expected) {
        $passed++;
        echo '[PASS] ' . $name . PHP_EOL;
    } else {
        $failed++;
        echo '[FAIL] ' . $name . PHP_EOL;
    }
}

echo PHP_EOL;
echo '==============================' . PHP_EOL;
echo 'Total  : ' . count($tests) . PHP_EOL;
echo 'Passed : ' . $passed . PHP_EOL;
echo 'Failed : ' . $failed . PHP_EOL;
echo '==============================' . PHP_EOL;

exit($failed === 0 ? 0 : 1);