<?php

declare(strict_types=1);

class AssetService
{
    private $repository;
    private $familyService;
    private $familyRepository;

    public function __construct(
        ?AssetRepository $repository = null,
        ?FamilyService $familyService = null,
        ?FamilyRepository $familyRepository = null
    ) {
        $this->repository = $repository ?? new AssetRepository();
        $this->familyService = $familyService ?? new FamilyService();
        $this->familyRepository = $familyRepository ?? new FamilyRepository();
    }

    /**
     * 가족 그룹의 보유 자산 목록 조회
     */
    public function getAssets(string $familyId): array
    {
        $this->familyService->requireAccess($familyId);

        $assets = $this->repository->findByFamilyId($familyId);
        $owners = $this->repository->findOwnersByFamilyId($familyId);

        $ownerMap = [];

        foreach ($owners as $owner) {
            $ownerMap[(string) $owner['asset_id']][] = $this->formatOwner($owner);
        }

        $result = [];

        foreach ($assets as $asset) {
            $assetId = (string) $asset['asset_id'];
            $result[] = $this->formatAsset($asset, $ownerMap[$assetId] ?? []);
        }

        return $result;
    }

    /**
     * 자산 상세 조회
     */
    public function getAsset(string $familyId, string $assetId): array
    {
        $this->familyService->requireAccess($familyId);

        return $this->readAsset($familyId, $this->validateId($assetId, '자산'));
    }

    /**
     * 자산 및 소유자 등록
     */
    public function createAsset(string $familyId, array $input): array
    {
        $this->familyService->requireAdmin($familyId);

        $data = $this->validateAssetData($input);

        return Transaction::run(function () use ($familyId, $data, $input) {
            $owners = $this->validateOwners($familyId, $input['owners'] ?? null);

            $assetId = $this->repository->insert($familyId, $data);

            foreach ($owners as $owner) {
                $this->repository->upsertOwner(
                    $familyId,
                    $assetId,
                    $owner['memberId'],
                    $owner['ownershipRatio']
                );
            }

            $asset = $this->readAsset($familyId, $assetId);
            $this->assertOwnersPersisted($owners, $asset['owners']);

            return $asset;
        });
    }

    /**
     * 자산 및 소유자 수정 (PUT: 자산 기본정보와 전체 소유자 목록)
     */
    public function updateAsset(
        string $familyId,
        string $assetId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        $assetId = $this->validateId($assetId, '자산');
        $data = $this->validateAssetData($input);

        return Transaction::run(function () use ($familyId, $assetId, $data, $input) {
            // 평가 등록 및 비활성화와 동일한 부모 자산 잠금 순서를 사용한다.
            $existing = $this->lockAsset($familyId, $assetId);

            // 취득일 변경으로 기존 평가 이력이 취득일 이전이 되는 것을 방지한다.
            if (
                $data['acquisitionDate'] !== null
                && $data['acquisitionDate'] !== $existing['acquisition_date']
            ) {
                $history = $this->repository->findHistoryByAssetId($familyId, $assetId);

                foreach ($history as $row) {
                    if ($row['valuation_date'] < $data['acquisitionDate']) {
                        throw new ApiException(
                            'VALIDATION_ERROR',
                            '취득일은 기존 평가 이력의 평가일보다 이후일 수 없습니다.',
                            400
                        );
                    }
                }
            }

            $owners = $this->validateOwners($familyId, $input['owners'] ?? null);
            $existingOwners = $this->repository->findOwnersByAssetId($familyId, $assetId);

            $this->repository->update($familyId, $assetId, $data);

            $retainedMembers = [];

            foreach ($owners as $owner) {
                $retainedMembers[$owner['memberId']] = true;

                // 기존 관계의 ID와 등록일은 유지하고 지분만 수정한다.
                $this->repository->upsertOwner(
                    $familyId,
                    $assetId,
                    $owner['memberId'],
                    $owner['ownershipRatio']
                );
            }

            // 실제로 제외된 현재 소유 관계만 제거한다.
            foreach ($existingOwners as $owner) {
                $memberId = (string) $owner['member_id'];

                if (!isset($retainedMembers[$memberId])) {
                    $this->repository->deleteOwner($familyId, $assetId, $memberId);
                }
            }

            $asset = $this->readAsset($familyId, $assetId);
            $this->assertOwnersPersisted($owners, $asset['owners']);

            return $asset;
        });
    }

    /**
     * 자산 비활성화 (Soft Delete)
     */
    public function deactivateAsset(string $familyId, string $assetId): array
    {
        $this->familyService->requireAdmin($familyId);

        $assetId = $this->validateId($assetId, '자산');

        return Transaction::run(function () use ($familyId, $assetId) {
            $this->lockAsset($familyId, $assetId);

            if (!$this->repository->deactivate($familyId, $assetId)) {
                throw new ApiException(
                    'ASSET_DEACTIVATE_FAILED',
                    '자산 비활성화에 실패했습니다.',
                    500
                );
            }

            // 소유자 및 평가 이력은 삭제하지 않는다.
            return [
                'assetId'     => $assetId,
                'familyId'    => $familyId,
                'assetStatus' => 'INACTIVE',
            ];
        });
    }

    /**
     * 자산 평가 이력 목록 조회
     */
    public function getAssetHistory(string $familyId, string $assetId): array
    {
        $this->familyService->requireAccess($familyId);

        $assetId = $this->validateId($assetId, '자산');
        $this->requireAsset($familyId, $assetId);

        return array_map(
            [$this, 'formatHistory'],
            $this->repository->findHistoryByAssetId($familyId, $assetId)
        );
    }

    /**
     * 평가 이력 상세 조회
     */
    public function getAssetHistoryDetail(
        string $familyId,
        string $assetId,
        string $historyId
    ): array {
        $this->familyService->requireAccess($familyId);

        $assetId = $this->validateId($assetId, '자산');
        $historyId = $this->validateId($historyId, '평가 이력');
        $this->requireAsset($familyId, $assetId);

        return $this->readHistory($familyId, $assetId, $historyId);
    }

    /**
     * 일자별 평가 이력 등록
     *
     * 기존 평가 이력을 덮어쓰거나 물리적으로 삭제하지 않는다.
     */
    public function createAssetHistory(
        string $familyId,
        string $assetId,
        array $input
    ): array {
        $this->familyService->requireAdmin($familyId);

        $assetId = $this->validateId($assetId, '자산');

        $data = [
            'valuationDate' => $this->validateDate(
                $input['valuationDate'] ?? null,
                '평가일'
            ),
            'valuationAmount' => $this->validateAmount(
                $input['valuationAmount'] ?? null,
                '평가금액'
            ),
            'memo' => Validator::optionalString(
                $input['memo'] ?? null,
                '메모',
                500
            ),
        ];

        return Transaction::run(function () use ($familyId, $assetId, $data) {
            $asset = $this->lockAsset($familyId, $assetId);

            if (
                $asset['acquisition_date'] !== null
                && $data['valuationDate'] < $asset['acquisition_date']
            ) {
                throw new ApiException(
                    'VALIDATION_ERROR',
                    '평가일은 취득일보다 이전일 수 없습니다.',
                    400
                );
            }

            if ($this->repository->findHistoryByDate(
                $familyId,
                $assetId,
                $data['valuationDate']
            ) !== null) {
                throw $this->duplicateHistoryException();
            }

            // 부모 자산 잠금과 DB UNIQUE 제약을 함께 활용한다.
            try {
                $historyId = $this->repository->insertHistory(
                    $familyId,
                    $assetId,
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

            return $this->readHistory($familyId, $assetId, $historyId);
        });
    }

    private function validateAssetData(array $input): array
    {
        // 자산 유형 코드 목록은 추후 별도로 확정한다.
        $assetType = strtoupper(Validator::requiredString(
            $input['assetType'] ?? null,
            '자산 유형',
            30
        ));

        if (preg_match('/^[A-Z][A-Z0-9_]{0,29}$/D', $assetType) !== 1) {
            throw new ApiException(
                'VALIDATION_ERROR',
                '자산 유형은 영문자, 숫자, 밑줄로 구성된 코드여야 합니다.',
                400
            );
        }

        $acquisitionDate = $input['acquisitionDate'] ?? null;
        $acquisitionAmount = $input['acquisitionAmount'] ?? null;

        return [
            'assetName' => Validator::requiredString(
                $input['assetName'] ?? null,
                '자산명',
                100
            ),
            'assetType' => $assetType,
            'acquisitionDate' => $acquisitionDate === null
                ? null
                : $this->validateDate($acquisitionDate, '취득일'),
            'acquisitionAmount' => $acquisitionAmount === null
                ? null
                : $this->validateAmount($acquisitionAmount, '취득금액'),
            'description' => Validator::optionalString(
                $input['description'] ?? null,
                '설명',
                500
            ),
        ];
    }

    /**
     * 날짜 및 미래일 제한 (PHP 기준 시간대: bootstrap.php의 Asia/Seoul)
     */
    private function validateDate($value, string $label): string
    {
        $date = (string) Validator::date($value, $label);

        if ($date < '1000-01-01' || $date > date('Y-m-d')) {
            throw new ApiException(
                'VALIDATION_ERROR',
                $label . '는 유효한 과거 또는 현재 날짜여야 합니다.',
                400
            );
        }

        return $date;
    }

    /**
     * DECIMAL(15,2) 범위의 0 이상 금액. 부동소수점 연산을 사용하지 않는다.
     */
    private function validateAmount($value, string $label): string
    {
        // 원본 값도 확인하여 초과 소수 자릿수가 반올림되어 저장되지 않도록 한다.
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

        return (string) Validator::amount($value, $label, true);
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
                '자산 소유자를 한 명 이상 등록해야 합니다.',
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
                    '올바른 소유자 정보가 아닙니다.',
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
                $owner['ownershipRatio'] ?? null,
                '소유권 비율'
            );

            $totalUnits += Validator::ownershipRatioToUnits($ratio);
            $memberMap[$memberId] = true;

            $result[] = [
                'memberId'       => $memberId,
                'ownershipRatio' => $ratio,
            ];
        }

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
     * 소유 관계 저장 결과 검증. INSERT SELECT가 아무 행도 만들지 않는 경우도 검출한다.
     */
    private function assertOwnersPersisted(array $expected, array $actual): void
    {
        $expectedMap = [];
        $actualMap = [];

        foreach ($expected as $owner) {
            $expectedMap[$owner['memberId']] =
                Validator::ownershipRatioToUnits($owner['ownershipRatio']);
        }

        foreach ($actual as $owner) {
            $actualMap[$owner['memberId']] =
                Validator::ownershipRatioToUnits($owner['ownershipRatio']);
        }

        ksort($expectedMap);
        ksort($actualMap);

        if (count($actual) !== count($expected) || $expectedMap !== $actualMap) {
            throw new ApiException(
                'ASSET_OWNER_SAVE_FAILED',
                '자산 소유자 정보 저장에 실패했습니다.',
                500
            );
        }
    }

    private function lockAsset(string $familyId, string $assetId): array
    {
        $asset = $this->repository->lockById($familyId, $assetId);

        if ($asset === null) {
            throw $this->assetNotFoundException();
        }

        return $asset;
    }

    private function requireAsset(string $familyId, string $assetId): array
    {
        $asset = $this->repository->findById($familyId, $assetId);

        if ($asset === null) {
            throw $this->assetNotFoundException();
        }

        return $asset;
    }

    private function readAsset(string $familyId, string $assetId): array
    {
        $asset = $this->requireAsset($familyId, $assetId);
        $owners = $this->repository->findOwnersByAssetId($familyId, $assetId);

        return $this->formatAsset($asset, array_map([$this, 'formatOwner'], $owners));
    }

    private function readHistory(
        string $familyId,
        string $assetId,
        string $historyId
    ): array {
        $history = $this->repository->findHistoryById($familyId, $assetId, $historyId);

        if ($history === null) {
            throw new ApiException(
                'ASSET_HISTORY_NOT_FOUND',
                '자산 평가 이력을 찾을 수 없습니다.',
                404
            );
        }

        return $this->formatHistory($history);
    }

    private function assetNotFoundException(): ApiException
    {
        return new ApiException(
            'ASSET_NOT_FOUND',
            '자산 정보를 찾을 수 없습니다.',
            404
        );
    }

    private function duplicateHistoryException(): ApiException
    {
        return new ApiException(
            'ASSET_HISTORY_ALREADY_EXISTS',
            '해당 일자의 평가 이력이 이미 등록되어 있습니다.',
            409
        );
    }

    private function formatAsset(array $row, array $owners): array
    {
        return [
            'assetId'             => (string) $row['asset_id'],
            'familyId'            => (string) $row['family_id'],
            'assetName'           => $row['asset_name'],
            'assetType'           => $row['asset_type'],
            'acquisitionDate'     => $row['acquisition_date'],
            'acquisitionAmount'   => $row['acquisition_amount'] === null
                ? null : (string) $row['acquisition_amount'],
            'currentValue'        => $row['current_value'] === null
                ? null : (string) $row['current_value'],
            'currentValueSource'  => $row['current_value_source'],
            'latestValuationDate' => $row['latest_valuation_date'],
            'description'         => $row['description'],
            'assetStatus'         => $row['asset_status'],
            'owners'              => $owners,
            'createdAt'           => $row['created_at'],
            'updatedAt'           => $row['updated_at'],
        ];
    }

    private function formatOwner(array $row): array
    {
        return [
            'assetOwnerId'   => (string) $row['asset_owner_id'],
            'memberId'       => (string) $row['member_id'],
            'memberName'     => $row['member_name'],
            'relationship'   => $row['relationship'],
            'memberStatus'   => $row['member_status'],
            'ownershipRatio' => (string) $row['ownership_ratio'],
            'createdAt'      => $row['created_at'],
        ];
    }

    private function formatHistory(array $row): array
    {
        return [
            'historyId'       => (string) $row['history_id'],
            'assetId'         => (string) $row['asset_id'],
            'valuationDate'   => $row['valuation_date'],
            'valuationAmount' => (string) $row['valuation_amount'],
            'memo'            => $row['memo'],
            'createdAt'       => $row['created_at'],
        ];
    }
}
