<?php

declare(strict_types=1);

class Validator
{
    /**
     * BIGINT ID 검증
     */
    public static function id($value, string $label): string
    {
        if (!is_string($value) && !is_int($value)) {
            self::fail($label, '올바른 ID가 아닙니다.');
        }

        $value = (string) $value;

        if (
            !preg_match('/^[1-9][0-9]{0,18}$/D', $value)
            || (
                strlen($value) === 19
                && strcmp($value, '9223372036854775807') > 0
            )
        ) {
            self::fail($label, '올바른 ID가 아닙니다.');
        }

        return $value;
    }

    /**
     * 필수 문자열 검증
     */
    public static function requiredString(
        $value,
        string $label,
        int $maxLength
    ): string {
        if (!is_string($value)) {
            self::fail($label, '문자열이어야 합니다.');
        }

        $value = trim($value);

        if ($value === '') {
            self::fail($label, '필수 입력 항목입니다.');
        }

        if (mb_strlen($value, 'UTF-8') > $maxLength) {
            self::fail(
                $label,
                $maxLength . '자 이하로 입력해 주세요.'
            );
        }

        return $value;
    }

    /**
     * 선택 문자열 검증
     */
    public static function optionalString(
        $value,
        string $label,
        int $maxLength
    ): ?string {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            self::fail($label, '문자열이어야 합니다.');
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return self::requiredString(
            $value,
            $label,
            $maxLength
        );
    }

    /**
     * 허용된 코드값 검증
     */
    public static function enum(
        $value,
        string $label,
        array $allowedValues
    ): string {
        if (
            !is_string($value)
            || !in_array($value, $allowedValues, true)
        ) {
            self::fail($label, '허용되지 않는 값입니다.');
        }

        return $value;
    }

    /**
     * 금액 검증 (DECIMAL 15,2)
     */
    public static function amount(
        $value,
        string $label,
        bool $allowNegative = false
    ): string {
        if (!is_string($value) && !is_int($value)) {
            self::fail($label, '올바른 금액이 아닙니다.');
        }

        $value = (string) $value;

        $pattern = $allowNegative
            ? '/^-?[0-9]{1,13}(\.[0-9]{1,2})?$/D'
            : '/^[0-9]{1,13}(\.[0-9]{1,2})?$/D';

        if (!preg_match($pattern, $value)) {
            self::fail(
                $label,
                '정수 13자리, 소수점 이하 2자리까지 입력 가능합니다.'
            );
        }

        return $value;
    }

    /**
     * 날짜 검증 (YYYY-MM-DD)
     */
    public static function date(
        $value,
        string $label
    ): string {
        if (
            !is_string($value)
            || !preg_match(
                '/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',
                $value
            )
        ) {
            self::fail(
                $label,
                'YYYY-MM-DD 형식으로 입력해 주세요.'
            );
        }

        $parts = explode('-', $value);

        if (
            (int) $parts[0] < 1000
            || !checkdate(
                (int) $parts[1],
                (int) $parts[2],
                (int) $parts[0]
            )
        ) {
            self::fail($label, '유효하지 않은 날짜입니다.');
        }

        return $value;
    }
    
    /**
     * 소유권 비율 검증
     *
     * 0.01 ~ 100.00
     */
    public static function ownershipRatio(
        $value,
        string $label
    ): string {
        if (!is_string($value) && !is_int($value)) {
            self::fail($label, '올바른 소유권 비율이 아닙니다.');
        }

        $value = (string) $value;

        if (!preg_match('/^[0-9]{1,3}(\.[0-9]{1,2})?$/D', $value)) {
            self::fail(
                $label,
                '소수점 이하 2자리까지 입력 가능합니다.'
            );
        }

        $parts = explode('.', $value);

        $integer = (int) $parts[0];

        $decimal = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        // 소유권 비율을 정수 단위로 변환
        $units = ($integer * 100) + (int) $decimal;

        if ($units < 1 || $units > 10000) {
            self::fail(
                $label,
                '소유권 비율은 0.01~100.00 사이여야 합니다.'
            );
        }

        return intdiv($units, 100)
            . '.'
            . str_pad(
                (string) ($units % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }

    /**
     * 소유권 비율을 정수 단위로 변환
     *
     * 100.00 = 10000
     *  50.50 = 5050
     *   0.01 = 1
     */
    public static function ownershipRatioToUnits(
        $value,
        string $label = '소유권 비율'
    ): int {
        $ratio = self::ownershipRatio($value, $label);

        return (int) str_replace('.', '', $ratio);
    }

    /**
     * 유효성 검증 오류 처리
     */
    private static function fail(
        string $label,
        string $message
    ): void {
        throw new ApiException(
            'VALIDATION_ERROR',
            $label . ': ' . $message,
            400
        );
    }
}