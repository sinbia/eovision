<?php

declare(strict_types=1);

class AccountService
{
    private $repository;
    private $familyService;

    public function __construct(
        ?AccountRepository $repository = null,
        ?FamilyService $familyService = null
    ) {
        $this->repository = $repository
            ?? new AccountRepository();

        $this->familyService = $familyService
            ?? new FamilyService();
    }

    /**
     * 가족 그룹의 계좌 목록 조회
     */
    public function getAccounts(string $familyId): array
    {
        $this->familyService->requireAccess($familyId);

        $accounts = $this->repository
            ->findByFamilyId($familyId);

        $owners = $this->repository
            ->findOwnersByFamilyId($familyId);

        // 계좌별 소유자 정보 그룹화
        $ownerMap = [];

        foreach ($owners as $owner) {
            $accountId = (string) $owner['account_id'];

            $ownerMap[$accountId][] = 
                $this->formatOwner($owner);
        }

        $result = [];

        foreach ($accounts as $account) {
            $accountId = (string) $account['account_id'];

            $result[] = $this->formatAccount(
                $account,
                $ownerMap[$accountId] ?? []
            );
        }

        return $result;
    }

    /**
     * 계좌 상세 조회
     */
    public function getAccount(
        string $familyId,
        string $accountId
    ): array {
        $this->familyService->requireAccess($familyId);

        $account = $this->repository->findById(
            $familyId,
            $accountId
        );

        if ($account === null) {
            throw new ApiException(
                'ACCOUNT_NOT_FOUND',
                '계좌 정보를 찾을 수 없습니다.',
                404
            );
        }

        $owners = $this->repository
            ->findOwnersByAccountId(
                $familyId,
                $accountId
            );

        return $this->formatAccount(
            $account,
            array_map(
                [$this, 'formatOwner'],
                $owners
            )
        );
    }

    /**
     * 계좌 응답 데이터 변환
     */
    private function formatAccount(
        array $row,
        array $owners
    ): array {
        return [
            'accountId'        => (string) $row['account_id'],
            'familyId'         => (string) $row['family_id'],
            'accountName'      => $row['account_name'],
            'accountType'      => $row['account_type'],
            'institutionName'  => $row['institution_name'],
            'initialBalance'   => (string) $row['initial_balance'],
            'incomeTotal'      => (string) $row['income_total'],
            'expenseTotal'     => (string) $row['expense_total'],
            'transferInTotal'  => (string) $row['transfer_in_total'],
            'transferOutTotal' => (string) $row['transfer_out_total'],
            'currentBalance'   => (string) $row['current_balance'],
            'initialDate'      => $row['initial_date'],
            'accountStatus'    => $row['account_status'],
            'description'      => $row['description'],
            'owners'           => $owners,
            'createdAt'        => $row['created_at'],
            'updatedAt'        => $row['updated_at'],
        ];
    }

    /**
     * 계좌 소유자 응답 데이터 변환
     */
    private function formatOwner(array $row): array
    {
        return [
            'accountOwnerId' => (string) $row['account_owner_id'],
            'memberId'       => (string) $row['member_id'],
            'memberName'     => $row['member_name'],
            'relationship'   => $row['relationship'],
            'memberStatus'   => $row['member_status'],
            'ownershipRatio' => (string) $row['ownership_ratio'],
            'createdAt'      => $row['created_at'],
        ];
    }

    /**
     * 계좌 및 소유자 등록
     */
    public function createAccount(
        string $familyId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        // 계좌 입력값 검증
        $data = $this->validateAccountData($input);

        // 계좌 및 소유자 등록
        return Transaction::run(function () use (
            $familyId,
            $data,
            $input
        ) {
            // 소유자 정보 검증
            $owners = $this->validateOwners(
                $familyId,
                $input['owners'] ?? null
            );

            // 계좌 등록
            $accountId = $this->repository->insert(
                $familyId,
                $data
            );

            // 소유자 등록
            foreach ($owners as $owner) {
                $this->repository->insertOwner(
                    $accountId,
                    $owner['memberId'],
                    $owner['ownershipRatio']
                );
            }

            // 등록된 계좌 정보 반환
            return $this->getAccount(
                $familyId,
                $accountId
            );
        });
    }    

    /**
     * 계좌 입력 데이터 검증
     */
    private function validateAccountData(
        array $input
    ): array {
        return [
            'accountName' => Validator::requiredString(
                $input['accountName'] ?? null,
                '계좌명',
                100
            ),

            'accountType' => Validator::enum(
                $input['accountType'] ?? null,
                '계좌 유형',
                [
                    'CASH',
                    'BANK',
                    'SAVINGS',
                    'STOCK',
                    'PENSION',
                    'OTHER',
                ]
            ),

            'institutionName' => Validator::optionalString(
                $input['institutionName'] ?? null,
                '금융기관명',
                100
            ),

            'initialBalance' => Validator::amount(
                $input['initialBalance'] ?? null,
                '초기 잔액',
                true
            ),

            'initialDate' => Validator::date(
                $input['initialDate'] ?? null,
                '초기 잔액 기준일'
            ),

            'description' => Validator::optionalString(
                $input['description'] ?? null,
                '설명',
                500
            ),
        ];
    }    

    /**
     * 계좌 소유자 및 소유권 비율 검증
     */
    private function validateOwners(
        string $familyId,
        $owners
    ): array {
        if (
            !is_array($owners)
            || count($owners) === 0
            || array_keys($owners) !== range(0, count($owners) - 1)
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '계좌 소유자를 한 명 이상 등록해야 합니다.',
                400
            );
        }

        $familyRepository = new FamilyRepository();

        $result = [];
        $memberMap = [];
        $totalUnits = 0;

        foreach ($owners as $owner) {
            if (!is_array($owner)) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '올바른 소유자 정보가 아닙니다.',
                    400
                );
            }

            // 구성원 ID 검증
            $memberId = Validator::id(
                $owner['memberId'] ?? null,
                '구성원'
            );

            // 동일 구성원 중복 검증
            if (isset($memberMap[$memberId])) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '동일한 구성원을 중복 등록할 수 없습니다.',
                    400
                );
            }

            // 가족 소속 및 활성 상태 검증
            $member = $familyRepository->findMemberById(
                $familyId,
                $memberId
            );

            if ($member === null) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '등록할 수 없는 가족 구성원입니다.',
                    400
                );
            }

            // 소유권 비율 검증
            $ratio = Validator::ownershipRatio(
                $owner['ownershipRatio'] ?? null,
                '소유권 비율'
            );

            // 소유권 비율 정수 합산
            $totalUnits += Validator::ownershipRatioToUnits(
                $ratio
            );

            $memberMap[$memberId] = true;

            $result[] = [
                'memberId'       => $memberId,
                'ownershipRatio' => $ratio,
            ];
        }

        // 소유권 비율 합계 100% 검증
        if ($totalUnits !== 10000) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '소유권 비율의 합계는 100%여야 합니다.',
                400
            );
        }

        return $result;
    }   
    
    /**
     * 계좌 및 소유자 정보 수정
     */
    public function updateAccount(
        string $familyId,
        string $accountId,
        array $input
    ): array {
        // 관리자 권한 검증
        $this->familyService->requireAdmin($familyId);

        // 계좌 입력값 검증
        $data = $this->validateAccountData($input);

        return Transaction::run(function () use (
            $familyId,
            $accountId,
            $data,
            $input
        ) {
            // 수정 대상 계좌 잠금
            if (!$this->repository->lockById(
                $familyId,
                $accountId
            )) {
                throw new ApiException(
                    'ACCOUNT_NOT_FOUND',
                    '계좌 정보를 찾을 수 없습니다.',
                    404
                );
            }

            // 소유자 정보 검증
            $owners = $this->validateOwners(
                $familyId,
                $input['owners'] ?? null
            );

            // 계좌 정보 수정
            $this->repository->update(
                $familyId,
                $accountId,
                $data
            );

            // 기존 소유자 정보 삭제
            $this->repository->deleteOwners(
                $familyId,
                $accountId
            );

            // 변경된 소유자 정보 등록
            foreach ($owners as $owner) {
                $this->repository->insertOwner(
                    $accountId,
                    $owner['memberId'],
                    $owner['ownershipRatio']
                );
            }

            // 수정된 계좌 정보 반환
            return $this->getAccount(
                $familyId,
                $accountId
            );
        });
    }    

    /**
     * 계좌 비활성화
     */
    public function deactivateAccount(
        string $familyId,
        string $accountId
    ): array {
        // 관리자 권한 검증
        $this->familyService->requireAdmin($familyId);

        return Transaction::run(function () use (
            $familyId,
            $accountId
        ) {
            // 계좌 잠금 및 존재 여부 확인
            if (!$this->repository->lockById(
                $familyId,
                $accountId
            )) {
                throw new ApiException(
                    'ACCOUNT_NOT_FOUND',
                    '계좌 정보를 찾을 수 없습니다.',
                    404
                );
            }

            // 계좌 비활성화
            if (!$this->repository->deactivate(
                $familyId,
                $accountId
            )) {
                throw new ApiException(
                    'ACCOUNT_DEACTIVATE_FAILED',
                    '계좌 비활성화에 실패했습니다.',
                    500
                );
            }

            return [
                'accountId'     => $accountId,
                'familyId'      => $familyId,
                'accountStatus' => 'INACTIVE',
            ];
        });
    }    
}