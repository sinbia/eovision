<?php

declare(strict_types=1);

class TransactionService
{
    private $repository;
    private $familyService;
    private $accountRepository;
    private $categoryRepository;

    public function __construct(
        ?TransactionRepository $repository = null,
        ?FamilyService $familyService = null,
        ?AccountRepository $accountRepository = null,
        ?CategoryRepository $categoryRepository = null
    ) {
        $this->repository = $repository
            ?? new TransactionRepository();

        $this->familyService = $familyService
            ?? new FamilyService();

        $this->accountRepository = $accountRepository
            ?? new AccountRepository();

        $this->categoryRepository = $categoryRepository
            ?? new CategoryRepository();
    }

    /**
     * 가족 그룹의 거래 목록 조회
     */
    public function getTransactions(
        string $familyId,
        array $filters = []
    ): array {
        $this->familyService->requireAccess($familyId);

        $filters = $this->validateFilters($filters);

        $transactions = $this->repository
            ->findByFamilyId($familyId, $filters);

        return array_map(
            [$this, 'formatTransaction'],
            $transactions
        );
    }

    /**
     * 거래 상세 조회
     */
    public function getTransaction(
        string $familyId,
        string $transactionId
    ): array {
        $this->familyService->requireAccess($familyId);

        $transactionId = $this->validateId(
            $transactionId,
            '거래'
        );

        return $this->readTransaction(
            $familyId,
            $transactionId
        );
    }

    /**
     * 거래 등록
     * userId는 Controller가 인증 정보에서 전달한다.
     * 요청 JSON의 createdBy/userId는 사용하지 않는다.
     */
    public function createTransaction(
        string $familyId,
        string $userId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        $userId = $this->validateId($userId, '등록자');

        $data = $this->validateTransactionData($input);

        return Transaction::run(function () use (
            $familyId,
            $userId,
            $data
        ) {
            // 계좌 잠금 및 유효성 검증
            $this->lockAccounts($familyId, $data);
            $this->validateAccountDates($familyId, $data);

            // 카테고리 검증
            $this->validateCategory($familyId, $data);

            // 거래 등록
            $transactionId = $this->repository->insert(
                $familyId,
                $userId,
                $data
            );

            // 등록된 거래 정보 반환
            return $this->readTransaction(
                $familyId,
                $transactionId
            );
        });
    }

    /**
     * 거래 정보 수정
     */
    public function updateTransaction(
        string $familyId,
        string $transactionId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        $transactionId = $this->validateId(
            $transactionId,
            '거래'
        );

        $data = $this->validateTransactionData($input);

        return Transaction::run(function () use (
            $familyId,
            $transactionId,
            $data
        ) {
            // 수정 대상 거래 잠금 및 존재 여부 확인
            $existing = $this->repository->lockById(
                $familyId,
                $transactionId
            );

            if ($existing === null) {
                throw new ApiException(
                    'TRANSACTION_NOT_FOUND',
                    '거래 정보를 찾을 수 없습니다.',
                    404
                );
            }

            // 기존 및 변경 후 거래 양쪽의 계좌 잠금
            $this->lockAccounts($familyId, $data, $existing);
            $this->validateAccountDates($familyId, $data);

            // 카테고리 검증
            $this->validateCategory($familyId, $data);

            // 거래 정보 수정
            $this->repository->update(
                $familyId,
                $transactionId,
                $data
            );

            // 수정된 거래 정보 반환
            return $this->readTransaction(
                $familyId,
                $transactionId
            );
        });
    }

    /**
     * 거래 비활성화 (Soft Delete)
     * 삭제자는 Controller가 인증 정보에서 전달한다.
     */
    public function deactivateTransaction(
        string $familyId,
        string $transactionId,
        string $userId
    ): array {
        $this->familyService->requireAdmin($familyId);

        $transactionId = $this->validateId(
            $transactionId,
            '거래'
        );

        $userId = $this->validateId($userId, '삭제자');

        return Transaction::run(function () use (
            $familyId,
            $transactionId,
            $userId
        ) {
            // ACTIVE 거래 잠금 및 존재 여부 확인
            $existing = $this->repository->lockById(
                $familyId,
                $transactionId
            );

            if ($existing === null) {
                throw new ApiException(
                    'TRANSACTION_NOT_FOUND',
                    '거래 정보를 찾을 수 없습니다.',
                    404
                );
            }

            // 삭제가 잔액에 영향을 주는 계좌를 ID 순서대로 잠금
            // 기존 수정 정책과 동일하게 비활성 계좌의 변경은 차단한다.
            $accountData = [
                'accountId' => (string) $existing['account_id'],
                'targetAccountId' => $existing['target_account_id'] === null
                    ? null
                    : (string) $existing['target_account_id'],
            ];

            $this->lockAccounts($familyId, $accountData);

            // 거래 레코드를 보존하며 비활성 상태로 변경
            if (!$this->repository->deactivate(
                $familyId,
                $transactionId,
                $userId
            )) {
                throw new ApiException(
                    'TRANSACTION_DEACTIVATE_FAILED',
                    '거래 비활성화에 실패했습니다.',
                    500
                );
            }

            return [
                'transactionId'     => $transactionId,
                'familyId'          => $familyId,
                'transactionStatus' => 'INACTIVE',
                'deletedBy'         => $userId,
            ];
        });
    }

    /**
     * 거래 입력 데이터 검증
     */
    private function validateTransactionData(
        array $input
    ): array {
        $transactionType = Validator::enum(
            $input['transactionType'] ?? null,
            '거래 유형',
            [
                'INCOME',
                'EXPENSE',
                'TRANSFER',
            ]
        );

        $accountId = $this->validateId(
            $input['accountId'] ?? null,
            '계좌'
        );

        $targetAccountId = $this->optionalId(
            $input['targetAccountId'] ?? null,
            '대상 계좌'
        );

        $categoryId = $this->optionalId(
            $input['categoryId'] ?? null,
            '카테고리'
        );

        if ($transactionType === 'TRANSFER') {
            if ($targetAccountId === null) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '이체 대상 계좌를 선택해야 합니다.',
                    400
                );
            }

            if ($accountId === $targetAccountId) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '출금 계좌와 입금 계좌는 서로 달라야 합니다.',
                    400
                );
            }

            if ($categoryId !== null) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '이체 거래에는 수입/지출 카테고리를 지정할 수 없습니다.',
                    400
                );
            }
        } elseif ($targetAccountId !== null) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '대상 계좌는 이체 거래에서만 지정할 수 있습니다.',
                400
            );
        }

        // DECIMAL(15,2): 정수부 최대 13자리, 소수부 최대 2자리
        $amount = (string) Validator::amount(
            $input['amount'] ?? null,
            '거래 금액',
            false
        );

        if (
            preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $amount) !== 1
            || preg_match('/^0+(?:\.0+)?$/D', $amount) === 1
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '거래 금액은 0보다 큰 금액이어야 하며 소수점은 두 자리까지 허용됩니다.',
                400
            );
        }

        return [
            'accountId'       => $accountId,
            'targetAccountId' => $targetAccountId,
            'categoryId'      => $categoryId,
            'transactionType' => $transactionType,
            'amount'          => $amount,

            'transactionDate' => $this->validateDateTime(
                $input['transactionDate'] ?? null
            ),

            'description' => Validator::optionalString(
                $input['description'] ?? null,
                '설명',
                200
            ),

            // utf8mb4 TEXT(최대 65,535바이트)의 안전한 길이 제한
            'memo' => Validator::optionalString(
                $input['memo'] ?? null,
                '메모',
                16000
            ),
        ];
    }

    /**
     * ID 검증 및 정규화
     * 동일 계좌 비교 및 잠금 순서에 정규화된 문자열 ID를 사용한다.
     */
    private function validateId(
        $value,
        string $label
    ): string {
        $id = (string) Validator::id($value, $label);
        $id = ltrim($id, '0');

        if ($id === '') {
            throw new ApiException(
                'VALIDATION_ERROR',
                $label . ' ID가 올바르지 않습니다.',
                400
            );
        }

        return $id;
    }

    /**
     * 선택 입력 ID 검증
     */
    private function optionalId(
        $value,
        string $label
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->validateId($value, $label);
    }

    /**
     * MySQL DATETIME 형식 검증
     * YYYY-MM-DD HH:mm:ss 또는 YYYY-MM-DDTHH:mm:ss를 허용한다.
     * 날짜만 입력할 경우 00:00:00으로 정규화한다.
     */
    private function validateDateTime($value): string
    {
        if (!is_string($value)) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '올바른 거래일시를 입력해야 합니다.',
                400
            );
        }

        $value = trim($value);

        if (strlen($value) === 10) {
            $value .= ' 00:00:00';
        }

        $value = str_replace('T', ' ', $value);

        if (
            preg_match(
                '/^([1-9]\d{3}-\d{2}-\d{2}) ((?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d)$/D',
                $value,
                $matches
            ) !== 1
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '거래일시는 YYYY-MM-DD HH:mm:ss 형식으로 입력해야 합니다.',
                400
            );
        }

        // 공통 Validator를 이용한 실제 달력 날짜 검증
        $date = Validator::date($matches[1], '거래일자');

        return $date . ' ' . $matches[2];
    }

    /**
     * 계좌 잠금 및 가족 소속, 활성 상태 검증
     * 여러 계좌를 잠글 때 ID 오름차순으로 잠근다.
     * BIGINT를 PHP int로 변환하지 않도록 문자열로 정렬한다.
     */
    private function lockAccounts(
        string $familyId,
        array $data,
        ?array $existing = null
    ): void {
        $accountIds = [
            $data['accountId'],
            $data['targetAccountId'],
        ];

        if ($existing !== null) {
            $accountIds[] = (string) $existing['account_id'];

            $accountIds[] = $existing['target_account_id'] === null
                ? null
                : (string) $existing['target_account_id'];
        }

        $accountIds = array_values(array_unique(
            array_filter($accountIds, function ($id) {
                return $id !== null;
            }),
            SORT_STRING
        ));

        usort($accountIds, function ($a, $b): int {
            $length = strlen($a) <=> strlen($b);

            return $length !== 0
                ? $length
                : strcmp($a, $b);
        });

        foreach ($accountIds as $accountId) {
            if (!$this->accountRepository->lockById(
                $familyId,
                $accountId
            )) {
                throw new ApiException(
                    'ACCOUNT_NOT_FOUND',
                    '사용할 수 없는 계좌입니다.',
                    404
                );
            }
        }
    }

    /**
     * 거래일자가 계좌 초기 잔액 기준일보다 이전인지 확인한다.
     * 초기 잔액 집계에서 거래가 누락되는 것을 방지한다.
     * 반드시 계좌 잠금을 모두 획득한 후 호출한다.
     */
    private function validateAccountDates(
        string $familyId,
        array $data
    ): void {
        $accountIds = [$data['accountId']];

        if ($data['targetAccountId'] !== null) {
            $accountIds[] = $data['targetAccountId'];
        }

        $transactionDate = substr($data['transactionDate'], 0, 10);

        foreach ($accountIds as $accountId) {
            $account = $this->accountRepository->findById(
                $familyId,
                $accountId
            );

            if ($account === null) {
                throw new ApiException(
                    'ACCOUNT_NOT_FOUND',
                    '사용할 수 없는 계좌입니다.',
                    404
                );
            }

            if (strcmp($transactionDate, $account['initial_date']) < 0) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '거래일자는 계좌 초기 잔액 기준일보다 이전일 수 없습니다.',
                    400
                );
            }
        }
    }

    /**
     * 수입/지출 카테고리 검증
     */
    private function validateCategory(
        string $familyId,
        array $data
    ): void {
        if ($data['categoryId'] === null) {
            return;
        }

        if (!$this->categoryRepository->lockForTransaction(
            $familyId,
            $data['categoryId'],
            $data['transactionType']
        )) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '해당 거래 유형에서 사용할 수 없는 카테고리입니다.',
                400
            );
        }
    }

    /**
     * 목록 검색 조건 검증 및 정규화
     */
    private function validateFilters(array $filters): array
    {
        $result = [
            'limit' => $this->validatePageNumber(
                $filters['limit'] ?? 100,
                '조회 건수',
                1,
                200
            ),

            'offset' => $this->validatePageNumber(
                $filters['offset'] ?? 0,
                '조회 시작 위치',
                0,
                999999999
            ),
        ];

        if (isset($filters['accountId']) && $filters['accountId'] !== '') {
            $result['accountId'] = $this->validateId(
                $filters['accountId'],
                '계좌'
            );
        }

        if (
            isset($filters['transactionType'])
            && $filters['transactionType'] !== ''
        ) {
            $result['transactionType'] = Validator::enum(
                $filters['transactionType'],
                '거래 유형',
                ['INCOME', 'EXPENSE', 'TRANSFER']
            );
        }

        if (isset($filters['fromDate']) && $filters['fromDate'] !== '') {
            $result['fromDate'] = Validator::date(
                $filters['fromDate'],
                '조회 시작일'
            ) . ' 00:00:00';
        }

        if (
            isset($filters['toDateExclusive'])
            && $filters['toDateExclusive'] !== ''
        ) {
            $result['toDateExclusive'] = Validator::date(
                $filters['toDateExclusive'],
                '조회 종료일(미포함)'
            ) . ' 00:00:00';
        }

        if (
            isset($result['fromDate'], $result['toDateExclusive'])
            && strcmp($result['fromDate'], $result['toDateExclusive']) >= 0
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '조회 종료일은 시작일보다 이후여야 합니다.',
                400
            );
        }

        return $result;
    }

    /**
     * 페이지 조회 파라미터 검증
     */
    private function validatePageNumber(
        $value,
        string $label,
        int $min,
        int $max
    ): int {
        if (
            !is_int($value)
            && (
                !is_string($value)
                || preg_match('/^\d{1,9}$/D', $value) !== 1
            )
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                $label . ' 값이 올바르지 않습니다.',
                400
            );
        }

        $number = (int) $value;

        if ($number < $min || $number > $max) {
            throw new ApiException(
                'VALIDATION_ERROR',
                $label . ' 범위가 올바르지 않습니다.',
                400
            );
        }

        return $number;
    }

    /**
     * 권한 검증을 마친 내부 로직 전용 거래 조회
     */
    private function readTransaction(
        string $familyId,
        string $transactionId
    ): array {
        $transaction = $this->repository->findById(
            $familyId,
            $transactionId
        );

        if ($transaction === null) {
            throw new ApiException(
                'TRANSACTION_NOT_FOUND',
                '거래 정보를 찾을 수 없습니다.',
                404
            );
        }

        return $this->formatTransaction($transaction);
    }

    /**
     * 거래 응답 데이터 변환
     */
    private function formatTransaction(array $row): array
    {
        return [
            'transactionId' => (string) $row['transaction_id'],
            'familyId'      => (string) $row['family_id'],
            'accountId'     => (string) $row['account_id'],
            'accountName'   => $row['account_name'],
            'accountStatus' => $row['account_status'],

            'targetAccountId' => $row['target_account_id'] === null
                ? null
                : (string) $row['target_account_id'],

            'targetAccountName'   => $row['target_account_name'],
            'targetAccountStatus' => $row['target_account_status'],

            'categoryId' => $row['category_id'] === null
                ? null
                : (string) $row['category_id'],

            'categoryName'    => $row['category_name'],
            'transactionType' => $row['transaction_type'],
            'transactionStatus' => $row['transaction_status'],
            'amount'          => (string) $row['amount'],
            'transactionDate' => $row['transaction_date'],
            'description'     => $row['description'],
            'memo'            => $row['memo'],

            'createdBy' => $row['created_by'] === null
                ? null
                : (string) $row['created_by'],

            'createdAt' => $row['created_at'],
            'updatedAt' => $row['updated_at'],
        ];
    }
}
