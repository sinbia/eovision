<?php

declare(strict_types=1);

class TransactionController
{
    /**
     * 가족 그룹의 거래 목록 조회
     */
    public static function index(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $filters = self::getFilters();

        $service = new TransactionService();

        Response::success(
            $service->getTransactions(
                $familyId,
                $filters
            )
        );
    }

    /**
     * 거래 상세 조회
     */
    public static function show(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $transactionId = Validator::id(
            $params['id'] ?? null,
            '거래'
        );

        $service = new TransactionService();

        Response::success(
            $service->getTransaction(
                $familyId,
                $transactionId
            )
        );
    }

    /**
     * 거래 등록
     */
    public static function create(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        // 등록자는 요청 데이터가 아닌 현재 인증된 사용자로 지정한다.
        Auth::requireLogin();

        $userId = Validator::id(
            Auth::id(),
            '등록자'
        );

        $input = Request::json();

        $service = new TransactionService();

        $transaction = $service->createTransaction(
            $familyId,
            $userId,
            $input
        );

        Response::success(
            $transaction,
            '거래가 등록되었습니다.',
            'SUCCESS',
            201
        );
    }

    /**
     * 거래 정보 수정
     */
    public static function update(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $transactionId = Validator::id(
            $params['id'] ?? null,
            '거래'
        );

        $input = Request::json();

        $service = new TransactionService();

        $transaction = $service->updateTransaction(
            $familyId,
            $transactionId,
            $input
        );

        Response::success(
            $transaction,
            '거래 정보가 수정되었습니다.'
        );
    }

    /**
     * 거래 비활성화 (Soft Delete)
     */
    public static function delete(array $params = []): void
    {
        $familyId = Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );

        $transactionId = Validator::id(
            $params['id'] ?? null,
            '거래'
        );

        // 삭제자는 요청 데이터가 아닌 현재 인증된 사용자로 지정한다.
        Auth::requireLogin();

        $userId = Validator::id(
            Auth::id(),
            '삭제자'
        );

        $service = new TransactionService();

        $result = $service->deactivateTransaction(
            $familyId,
            $transactionId,
            $userId
        );

        Response::success(
            $result,
            '거래가 비활성화되었습니다.'
        );
    }

    /**
     * 거래 목록 검색 조건 조회
     * 값의 업무 규칙 검증은 TransactionService에서 수행한다.
     */
    private static function getFilters(): array
    {
        $keys = [
            'fromDate',
            'toDateExclusive',
            'accountId',
            'transactionType',
            'limit',
            'offset',
        ];

        $filters = [];

        foreach ($keys as $key) {
            $value = Request::query($key);

            if ($value === null) {
                continue;
            }

            // query[]=... 형태의 배열 입력을 차단한다.
            if (!is_string($value) && !is_int($value)) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '올바르지 않은 조회 조건입니다.',
                    400
                );
            }

            $filters[$key] = $value;
        }

        return $filters;
    }
}
