<?php

declare(strict_types=1);

class LiabilityService
{
    private $repository;
    private $familyService;
    private $familyRepository;

    public function __construct(
        ?LiabilityRepository $repository = null,
        ?FamilyService $familyService = null,
        ?FamilyRepository $familyRepository = null
    ) {
        $this->repository = $repository ?? new LiabilityRepository();
        $this->familyService = $familyService ?? new FamilyService();
        $this->familyRepository = $familyRepository ?? new FamilyRepository();
    }

    /**
     * 가족 그룹의 활성 부채 목록 조회
     */
    public function getLiabilities(string $familyId): array
    {
        $this->familyService->requireAccess($familyId);

        $liabilities = $this->repository->findByFamilyId($familyId);
        $owners = $this->repository->findOwnersByFamilyId($familyId);

        $ownerMap = [];

        foreach ($owners as $owner) {
            $ownerMap[(string) $owner['liability_id']][] = $this->formatOwner($owner);
        }

        $result = [];

        foreach ($liabilities as $liability) {
            $liabilityId = (string) $liability['liability_id'];
            $result[] = $this->formatLiability($liability, $ownerMap[$liabilityId] ?? []);
        }

        return $result;
    }

    /**
     * 부채 상세 조회
     */
    public function getLiability(string $familyId, string $liabilityId): array
    {
        $this->familyService->requireAccess($familyId);

        return $this->readLiability($familyId, $this->validateId($liabilityId, '부채'));
    }

    /**
     * 부채 및 책임자 등록
     */
    public function createLiability(string $familyId, array $input): array
    {
        $this->familyService->requireAdmin($familyId);

        $data = $this->validateLiabilityData($input);

        return Transaction::run(function () use ($familyId, $data, $input) {
            $owners = $this->validateOwners($familyId, $input['owners'] ?? null);

            $liabilityId = $this->repository->insert($familyId, $data);

            foreach ($owners as $owner) {
                $this->repository->upsertOwner(
                    $familyId,
                    $liabilityId,
                    $owner['memberId'],
                    $owner['responsibilityRatio']
                );
            }

            $liability = $this->readLiability($familyId, $liabilityId);
            $this->assertOwnersPersisted($owners, $liability['owners']);

            return $liability;
        });
    }

    /**
     * 부채 및 책임자 수정 (PUT: 부채 기본정보와 전체 책임자 목록)
     */
    public function updateLiability(
        string $familyId,
        string $liabilityId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        $liabilityId = $this->validateId($liabilityId, '부채');
        $data = $this->validateLiabilityData($input);

        return Transaction::run(function () use ($familyId, $liabilityId, $data, $input) {
            // 잔액 등록 및 비활성화와 동일한 부모 부채 잠금 순서를 사용한다.
            $existing = $this->lockLiability($familyId, $liabilityId);

            // 시작일 변경으로 기존 잔액 이력이 시작일 이전이 되는 것을 방지한다.
            if (
                $data['startDate'] !== null
                && $data['startDate'] !== $existing['start_date']
            ) {
                $history = $this->repository->findHistoryByLiabilityId($familyId, $liabilityId);

                foreach ($history as $row) {
                    if ($row['history_date'] < $data['startDate']) {
                        throw new ApiException(
                            'VALIDATION_ERROR',
                            '시작일은 기존 잔액 이력의 기준일보다 이후일 수 없습니다.',
                            400
                        );
                    }
                }
            }

            $owners = $this->validateOwners($familyId, $input['owners'] ?? null);
            $existingOwners = $this->repository->findOwnersByLiabilityId($familyId, $liabilityId);

            $this->repository->update($familyId, $liabilityId, $data);

            $retainedMembers = [];

            foreach ($owners as $owner) {
                $retainedMembers[$owner['memberId']] = true;

                // 기존 관계의 ID와 등록일은 유지하고 지분만 수정한다.
                $this->repository->upsertOwner(
                    $familyId,
                    $liabilityId,
                    $owner['memberId'],
                    $owner['responsibilityRatio']
                );
            }

            // 실제로 제외된 현재 책임 관계만 제거한다.
            foreach ($existingOwners as $owner) {
                $memberId = (string) $owner['member_id'];

                if (!isset($retainedMembers[$memberId])) {
                    $this->repository->deleteOwner($familyId, $liabilityId, $memberId);
                }
            }

            $liability = $this->readLiability($familyId, $liabilityId);
            $this->assertOwnersPersisted($owners, $liability['owners']);

            return $liability;
        });
    }

    /**
     * 부채 비활성화 (Soft Delete)
     */
    public function deactivateLiability(string $familyId, string $liabilityId): array
    {
        $this->familyService->requireAdmin($familyId);

        $liabilityId = $this->validateId($liabilityId, '부채');

        return Transaction::run(function () use ($familyId, $liabilityId) {
            $this->lockLiability($familyId, $liabilityId);

            if (!$this->repository->deactivate($familyId, $liabilityId)) {
                throw new ApiException(
                    'LIABILITY_DEACTIVATE_FAILED',
                    '부채 비활성화에 실패했습니다.',
                    500
                );
            }

            // 책임자 및 잔액 이력은 삭제하지 않는다.
            return [
                'liabilityId'     => $liabilityId,
                'familyId'        => $familyId,
                'liabilityStatus' => 'INACTIVE',
            ];
        });
    }

    /**
     * 부채 잔액 이력 목록 조회
     */
    public function getLiabilityHistory(string $familyId, string $liabilityId): array
    {
        $this->familyService->requireAccess($familyId);

        $liabilityId = $this->validateId($liabilityId, '부채');
        $this->requireLiability($familyId, $liabilityId);

        return array_map(
            [$this, 'formatHistory'],
            $this->repository->findHistoryByLiabilityId($familyId, $liabilityId)
        );
    }

    /**
     * 잔액 이력 상세 조회
     */
    public function getLiabilityHistoryDetail(
        string $familyId,
        string $liabilityId,
        string $historyId
    ): array {
        $this->familyService->requireAccess($familyId);

        $liabilityId = $this->validateId($liabilityId, '부채');
        $historyId = $this->validateId($historyId, '잔액 이력');
        $this->requireLiability($familyId, $liabilityId);

        return $this->readHistory($familyId, $liabilityId, $historyId);
    }

    /**
     * 일자별 잔액 이력 등록
     *
     * 기준일의 전체 남은 잔액을 기록한다(상환액이 아님).
     * 추가 차입 등으로 이전 잔액보다 증가할 수 있으며 만기 후 이력도 허용한다.
     * 기존 잔액 이력을 덮어쓰거나 물리적으로 삭제하지 않는다.
     */
    public function createLiabilityHistory(
        string $familyId,
        string $liabilityId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        $liabilityId = $this->validateId($liabilityId, '부채');

        $data = [
            'historyDate' => $this->validateDate(
                $input['historyDate'] ?? null,
                '기준일'
            ),
            'remainingAmount' => $this->validateAmount(
                $input['remainingAmount'] ?? null,
                '남은 부채금액'
            ),
            'memo' => Validator::optionalString(
                $input['memo'] ?? null,
                '메모',
                500
            ),
        ];

        return Transaction::run(function () use ($familyId, $liabilityId, $data) {
            $liability = $this->lockLiability($familyId, $liabilityId);

            if (
                $liability['start_date'] !== null
                && $data['historyDate'] < $liability['start_date']
            ) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '기준일은 시작일보다 이전일 수 없습니다.',
                    400
                );
            }

            if ($this->repository->findHistoryByDate(
                $familyId,
                $liabilityId,
                $data['historyDate']
            ) !== null) {
                throw $this->duplicateHistoryException();
            }

            // 부모 부채 잠금과 DB UNIQUE 제약을 함께 활용한다.
            try {
                $historyId = $this->repository->insertHistory(
                    $familyId,
                    $liabilityId,
                    $data
                );
            } catch (PDOException $e) {
                if (
                    isset($e->errorInfo[1])
                    && (int) $e->errorInfo[1] === 1062
                ) {
                    throw $this->duplicateHistoryException();
                }

                throw $e;
            }

            return $this->readHistory($familyId, $liabilityId, $historyId);
        });
    }

    private function validateLiabilityData(array $input): array
    {
        // 부채 유형 코드 목록은 추후 별도로 확정한다.
        $liabilityType = strtoupper(Validator::requiredString(
            $input['liabilityType'] ?? null,
            '부채 유형',
            30
        ));

        if (preg_match('/^[A-Z][A-Z0-9_]{0,29}$/D', $liabilityType) !== 1) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '부채 유형은 영문자, 숫자, 밑줄로 구성된 코드여야 합니다.',
                400
            );
        }

        $startDate = $input['startDate'] ?? null;
        $maturityDate = $input['maturityDate'] ?? null;
        $interestRate = $input['interestRate'] ?? null;

        $startDate = $startDate === null
            ? null : $this->validateDate($startDate, '시작일');
        $maturityDate = $maturityDate === null
            ? null : $this->validateDate($maturityDate, '만기일', true);

        if (
            $startDate !== null
            && $maturityDate !== null
            && $maturityDate < $startDate
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '만기일은 시작일보다 이전일 수 없습니다.',
                400
            );
        }

        $initialAmount = $this->validateAmount(
            $input['initialAmount'] ?? null,
            '최초 부채금액'
        );

        if ($initialAmount === '0.00') {
            throw new ApiException(
                'VALIDATION_ERROR',
                '최초 부채금액은 0보다 커야 합니다.',
                400
            );
        }

        return [
            'liabilityName' => Validator::requiredString(
                $input['liabilityName'] ?? null,
                '부채명',
                100
            ),
            'liabilityType' => $liabilityType,
            'initialAmount' => $initialAmount,
            'startDate'     => $startDate,
            'maturityDate'  => $maturityDate,
            'interestRate'  => $interestRate === null
                ? null : $this->validateInterestRate($interestRate),
            'description'   => Validator::optionalString(
                $input['description'] ?? null,
                '설명',
                500
            ),
        ];
    }

    /**
     * 시작일/잔액 기준일은 오늘까지, 만기일은 미래 날짜도 허용한다.
     */
    private function validateDate(
        $value,
        string $label,
        bool $allowFuture = false
    ): string {
        $date = (string) Validator::date($value, $label);

        if (
            $date < '1000-01-01'
            || $date > '9999-12-31'
            || (!$allowFuture && $date > date('Y-m-d'))
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                $allowFuture
                    ? $label . '는 유효한 날짜여야 합니다.'
                    : $label . '는 유효한 과거 또는 현재 날짜여야 합니다.',
                400
            );
        }

        return $date;
    }

    /**
     * DECIMAL(15,2) 범위의 0 이상 금액. 완납 상태의 잔액 0도 허용한다.
     * JSON에서는 금액을 문자열 또는 정수로 전달한다.
     */
    private function validateAmount($value, string $label): string
    {
        if (
            (!is_string($value) && !is_int($value))
            || preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', (string) $value) !== 1
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                $label . '은 0 이상의 금액이며 정수부 13자리, 소수부 2자리까지 허용됩니다.',
                400
            );
        }

        return $this->normalizeDecimal((string) $value);
    }

    /**
     * DECIMAL(5,2) 범위의 0 이상 이율(%) 검증.
     * 실제 이자 계산은 하지 않으며, 0.00과 미입력 null을 구분한다.
     */
    private function validateInterestRate($value): string
    {
        if (
            (!is_string($value) && !is_int($value))
            || preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', (string) $value) !== 1
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '이율은 0.00~999.99 범위의 숫자이며 소수점 두 자리까지 허용됩니다.',
                400
            );
        }

        return $this->normalizeDecimal((string) $value);
    }

    /**
     * 검증된 0 이상 소수 문자열을 부동소수점 연산 없이 소수점 두 자리로 정규화한다.
     */
    private function normalizeDecimal(string $value): string
    {
        $parts = explode('.', $value, 2);
        $whole = ltrim($parts[0], '0');

        return ($whole === '' ? '0' : $whole)
            . '.'
            . str_pad($parts[1] ?? '', 2, '0');
    }

    private function validateId($value, string $label): string
    {
        $id = ltrim((string) Validator::id($value, $label), '0');

        if (
            $id === ''
            || preg_match('/^\d+$/D', $id) !== 1
            || strlen($id) > 19
            || (strlen($id) === 19 && strcmp($id, '9223372036854775807') > 0)
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                $label . ' ID가 올바르지 않습니다.',
                400
            );
        }

        return $id;
    }

    /**
     * 하나 이상의 활성 가족 구성원 및 지분 합계 100.00 검증
     */
    private function validateOwners(string $familyId, $owners): array
    {
        if (
            !is_array($owners)
            || count($owners) === 0
            || array_keys($owners) !== range(0, count($owners) - 1)
        ) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '부채 책임자를 한 명 이상 등록해야 합니다.',
                400
            );
        }

        $result = [];
        $memberMap = [];
        $totalUnits = 0;

        foreach ($owners as $owner) {
            if (!is_array($owner)) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '올바른 책임자 정보가 아닙니다.',
                    400
                );
            }

            $memberId = $this->validateId($owner['memberId'] ?? null, '구성원');

            if (isset($memberMap[$memberId])) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '동일한 구성원을 중복 등록할 수 없습니다.',
                    400
                );
            }

            $member = $this->familyRepository->findMemberById($familyId, $memberId);

            if (
                $member === null
                || (isset($member['member_status']) && $member['member_status'] !== 'ACTIVE')
            ) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '등록할 수 없는 가족 구성원입니다.',
                    400
                );
            }

            $ratio = (string) Validator::ownershipRatio(
                $owner['responsibilityRatio'] ?? null,
                '책임 지분'
            );

            $totalUnits += Validator::ownershipRatioToUnits($ratio);
            $memberMap[$memberId] = true;

            $result[] = [
                'memberId'       => $memberId,
                'responsibilityRatio' => $ratio,
            ];
        }

        if ($totalUnits !== 10000) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '책임 지분의 합계는 100%여야 합니다.',
                400
            );
        }

        return $result;
    }

    /**
     * 책임 관계 저장 결과 검증. INSERT SELECT가 아무 행도 만들지 않는 경우도 검출한다.
     */
    private function assertOwnersPersisted(array $expected, array $actual): void
    {
        $expectedMap = [];
        $actualMap = [];

        foreach ($expected as $owner) {
            $expectedMap[$owner['memberId']] =
                Validator::ownershipRatioToUnits($owner['responsibilityRatio']);
        }

        foreach ($actual as $owner) {
            $actualMap[$owner['memberId']] =
                Validator::ownershipRatioToUnits($owner['responsibilityRatio']);
        }

        ksort($expectedMap);
        ksort($actualMap);

        if (count($actual) !== count($expected) || $expectedMap !== $actualMap) {
            throw new ApiException(
                'LIABILITY_OWNER_SAVE_FAILED',
                '부채 책임자 정보 저장에 실패했습니다.',
                500
            );
        }
    }

    private function lockLiability(string $familyId, string $liabilityId): array
    {
        $liability = $this->repository->lockById($familyId, $liabilityId);

        if ($liability === null) {
            throw $this->liabilityNotFoundException();
        }

        return $liability;
    }

    private function requireLiability(string $familyId, string $liabilityId): array
    {
        $liability = $this->repository->findById($familyId, $liabilityId);

        if ($liability === null) {
            throw $this->liabilityNotFoundException();
        }

        return $liability;
    }

    private function readLiability(string $familyId, string $liabilityId): array
    {
        $liability = $this->requireLiability($familyId, $liabilityId);
        $owners = $this->repository->findOwnersByLiabilityId($familyId, $liabilityId);

        return $this->formatLiability($liability, array_map([$this, 'formatOwner'], $owners));
    }

    private function readHistory(
        string $familyId,
        string $liabilityId,
        string $historyId
    ): array {
        $history = $this->repository->findHistoryById($familyId, $liabilityId, $historyId);

        if ($history === null) {
            throw new ApiException(
                'LIABILITY_HISTORY_NOT_FOUND',
                '부채 잔액 이력을 찾을 수 없습니다.',
                404
            );
        }

        return $this->formatHistory($history);
    }

    private function liabilityNotFoundException(): ApiException
    {
        return new ApiException(
            'LIABILITY_NOT_FOUND',
            '부채 정보를 찾을 수 없습니다.',
            404
        );
    }

    private function duplicateHistoryException(): ApiException
    {
        return new ApiException(
            'LIABILITY_HISTORY_ALREADY_EXISTS',
            '해당 일자의 잔액 이력이 이미 등록되어 있습니다.',
            409
        );
    }

    private function formatLiability(array $row, array $owners): array
    {
        return [
            'liabilityId'          => (string) $row['liability_id'],
            'familyId'             => (string) $row['family_id'],
            'liabilityName'        => $row['liability_name'],
            'liabilityType'        => $row['liability_type'],
            'initialAmount'        => (string) $row['initial_amount'],
            'startDate'            => $row['start_date'],
            'maturityDate'         => $row['maturity_date'],
            'interestRate'         => $row['interest_rate'] === null
                ? null : (string) $row['interest_rate'],
            'currentBalance'       => (string) $row['current_balance'],
            'currentBalanceSource' => $row['current_balance_source'],
            'latestHistoryDate'    => $row['latest_history_date'],
            'liabilityStatus'      => $row['liability_status'],
            'description'          => $row['description'],
            'owners'               => $owners,
            'createdAt'            => $row['created_at'],
            'updatedAt'            => $row['updated_at'],
        ];
    }

    private function formatOwner(array $row): array
    {
        return [
            'liabilityOwnerId'    => (string) $row['liability_owner_id'],
            'memberId'            => (string) $row['member_id'],
            'memberName'          => $row['member_name'],
            'relationship'        => $row['relationship'],
            'memberStatus'        => $row['member_status'],
            'responsibilityRatio' => (string) $row['responsibility_ratio'],
            'createdAt'           => $row['created_at'],
        ];
    }

    private function formatHistory(array $row): array
    {
        return [
            'historyId'       => (string) $row['history_id'],
            'liabilityId'     => (string) $row['liability_id'],
            'historyDate'     => $row['history_date'],
            'remainingAmount' => (string) $row['remaining_amount'],
            'memo'            => $row['memo'],
            'createdAt'       => $row['created_at'],
        ];
    }
}
