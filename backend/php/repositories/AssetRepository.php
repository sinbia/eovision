<?php

declare(strict_types=1);

class AssetRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 가족별 보유 자산 목록 조회
     */
    public function findByFamilyId(string $familyId): array
    {
        $sql = $this->getAssetSelectSql() . "
            ORDER BY a.asset_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['family_id' => $familyId]);

        return $stmt->fetchAll();
    }

    /**
     * 보유 자산 상세 조회
     */
    public function findById(string $familyId, string $assetId): ?array
    {
        $sql = $this->getAssetSelectSql() . "
            AND a.asset_id = :asset_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id' => $familyId,
            'asset_id'  => $assetId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 가족별 보유 자산 소유자 조회
     */
    public function findOwnersByFamilyId(string $familyId): array
    {
        $sql = $this->getOwnerSelectSql() . "
            ORDER BY o.asset_id, o.member_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['family_id' => $familyId]);

        return $stmt->fetchAll();
    }

    /**
     * 특정 보유 자산 소유자 조회
     */
    public function findOwnersByAssetId(string $familyId, string $assetId): array
    {
        $sql = $this->getOwnerSelectSql() . "
            AND a.asset_id = :asset_id
            ORDER BY o.member_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id' => $familyId,
            'asset_id'  => $assetId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 자산 등록 (서비스에서 소유자 등록과 동일 트랜잭션으로 처리)
     */
    public function insert(string $familyId, array $data): string
    {
        $this->requireTransaction();

        $sql = "
            INSERT INTO tb_asset (
                family_id,
                asset_name,
                asset_type,
                acquisition_date,
                acquisition_amount,
                description,
                asset_status,
                created_at
            ) VALUES (
                :family_id,
                :asset_name,
                :asset_type,
                :acquisition_date,
                :acquisition_amount,
                :description,
                'OWNED',
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'          => $familyId,
            'asset_name'         => $data['assetName'],
            'asset_type'         => $data['assetType'],
            'acquisition_date'   => $data['acquisitionDate'],
            'acquisition_amount' => $data['acquisitionAmount'],
            'description'        => $data['description'],
        ]);

        return (string) $this->pdo->lastInsertId();
    }

    /**
     * 자산 수정, 비활성화, 소유자 변경, 평가 등록 전 공통 행 잠금
     */
    public function lockById(string $familyId, string $assetId): ?array
    {
        $this->requireTransaction();

        $sql = "
            SELECT asset_id,
                   family_id,
                   asset_status,
                   acquisition_date
              FROM tb_asset
             WHERE family_id = :family_id
               AND asset_id = :asset_id
               AND asset_status = 'OWNED'
               FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id' => $familyId,
            'asset_id'  => $assetId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 자산 기본정보 수정
     */
    public function update(string $familyId, string $assetId, array $data): void
    {
        $this->requireTransaction();

        $sql = "
            UPDATE tb_asset
               SET asset_name = :asset_name,
                   asset_type = :asset_type,
                   acquisition_date = :acquisition_date,
                   acquisition_amount = :acquisition_amount,
                   description = :description,
                   updated_at = NOW()
             WHERE family_id = :family_id
               AND asset_id = :asset_id
               AND asset_status = 'OWNED'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'          => $familyId,
            'asset_id'           => $assetId,
            'asset_name'         => $data['assetName'],
            'asset_type'         => $data['assetType'],
            'acquisition_date'   => $data['acquisitionDate'],
            'acquisition_amount' => $data['acquisitionAmount'],
            'description'        => $data['description'],
        ]);
    }

    /**
     * 소유자 신규 등록 또는 지분 변경
     *
     * 서비스에서 먼저 대상 자산을 잠그고 가족/소유자/지분 합계를 검증한다.
     * 기존 매핑의 ID 및 created_at은 유지한다.
     */
    public function upsertOwner(
        string $familyId,
        string $assetId,
        string $memberId,
        string $ownershipRatio
    ): void {
        $this->requireTransaction();

        $sql = "
            INSERT INTO tb_asset_owner (
                asset_id,
                member_id,
                ownership_ratio,
                created_at
            )
            SELECT a.asset_id,
                   m.member_id,
                   :ownership_ratio,
                   NOW()
              FROM tb_asset a
             INNER JOIN tb_family_member m
                ON m.family_id = a.family_id
               AND m.member_id = :member_id
             WHERE a.family_id = :family_id
               AND a.asset_id = :asset_id
               AND a.asset_status = 'OWNED'
            ON DUPLICATE KEY UPDATE
                ownership_ratio = VALUES(ownership_ratio)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'       => $familyId,
            'asset_id'        => $assetId,
            'member_id'       => $memberId,
            'ownership_ratio' => $ownershipRatio,
        ]);
    }

    /**
     * 소유자 구성에서 제외된 현재 관계만 제거
     *
     * 자산 자체를 비활성화할 때는 호출하지 않는다.
     * 소유자 매핑 테이블에는 현재 별도의 상태/이력 컬럼이 없다.
     */
    public function deleteOwner(
        string $familyId,
        string $assetId,
        string $memberId
    ): void {
        $this->requireTransaction();

        $sql = "
            DELETE o
              FROM tb_asset_owner o
             INNER JOIN tb_asset a
                ON a.asset_id = o.asset_id
             WHERE a.family_id = :family_id
               AND a.asset_id = :asset_id
               AND a.asset_status = 'OWNED'
               AND o.member_id = :member_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id' => $familyId,
            'asset_id'  => $assetId,
            'member_id' => $memberId,
        ]);
    }

    /**
     * 자산 비활성화 (Soft Delete)
     *
     * 소유자와 평가 이력은 그대로 보존한다.
     */
    public function deactivate(string $familyId, string $assetId): bool
    {
        $this->requireTransaction();

        $sql = "
            UPDATE tb_asset
               SET asset_status = 'INACTIVE',
                   updated_at = NOW()
             WHERE family_id = :family_id
               AND asset_id = :asset_id
               AND asset_status = 'OWNED'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id' => $familyId,
            'asset_id'  => $assetId,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * 자산 평가 이력 목록 조회
     */
    public function findHistoryByAssetId(string $familyId, string $assetId): array
    {
        $sql = $this->getHistorySelectSql() . "
            ORDER BY h.valuation_date DESC, h.history_id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id' => $familyId,
            'asset_id'  => $assetId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 자산 평가 이력 상세 조회
     */
    public function findHistoryById(
        string $familyId,
        string $assetId,
        string $historyId
    ): ?array {
        $sql = $this->getHistorySelectSql() . "
            AND h.history_id = :history_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'  => $familyId,
            'asset_id'   => $assetId,
            'history_id' => $historyId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 동일 평가 일자의 이력 확인 (먼저 부모 자산을 잠근 후 호출)
     */
    public function findHistoryByDate(
        string $familyId,
        string $assetId,
        string $valuationDate
    ): ?array {
        $this->requireTransaction();

        $sql = $this->getHistorySelectSql() . "
            AND h.valuation_date = :valuation_date
            FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'      => $familyId,
            'asset_id'       => $assetId,
            'valuation_date' => $valuationDate,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 평가 이력 등록
     *
     * 동일 일자 중복은 UNIQUE 제약으로 차단하며 자동 덮어쓰지 않는다.
     */
    public function insertHistory(
        string $familyId,
        string $assetId,
        array $data
    ): string {
        $this->requireTransaction();

        $sql = "
            INSERT INTO tb_asset_history (
                asset_id,
                valuation_date,
                valuation_amount,
                memo,
                created_at
            )
            SELECT a.asset_id,
                   :valuation_date,
                   :valuation_amount,
                   :memo,
                   NOW()
              FROM tb_asset a
             WHERE a.family_id = :family_id
               AND a.asset_id = :asset_id
               AND a.asset_status = 'OWNED'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'        => $familyId,
            'asset_id'         => $assetId,
            'valuation_date'   => $data['valuationDate'],
            'valuation_amount' => $data['valuationAmount'],
            'memo'             => $data['memo'],
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Asset history insert failed.');
        }

        return (string) $this->pdo->lastInsertId();
    }

    /**
     * 보유 자산 및 현재 평가금액 조회 공통 SQL
     */
    private function getAssetSelectSql(): string
    {
        return "
            SELECT a.asset_id,
                   a.family_id,
                   a.asset_name,
                   a.asset_type,
                   a.acquisition_date,
                   a.acquisition_amount,
                   a.description,
                   a.asset_status,
                   a.created_at,
                   a.updated_at,
                   COALESCE(h.valuation_amount, a.acquisition_amount) AS current_value,
                   h.valuation_date AS latest_valuation_date,
                   CASE
                       WHEN h.history_id IS NOT NULL THEN 'VALUATION'
                       WHEN a.acquisition_amount IS NOT NULL THEN 'ACQUISITION'
                       ELSE NULL
                   END AS current_value_source
              FROM tb_asset a
              LEFT JOIN tb_asset_history h
                ON h.asset_id = a.asset_id
               AND h.valuation_date = (
                   SELECT MAX(h2.valuation_date)
                     FROM tb_asset_history h2
                    WHERE h2.asset_id = a.asset_id
                      AND h2.valuation_date <= CURDATE()
               )
             WHERE a.family_id = :family_id
               AND a.asset_status = 'OWNED'
        ";
    }

    private function getOwnerSelectSql(): string
    {
        return "
            SELECT o.asset_owner_id,
                   o.asset_id,
                   o.member_id,
                   m.member_name,
                   m.relationship,
                   m.member_status,
                   o.ownership_ratio,
                   o.created_at
              FROM tb_asset_owner o
             INNER JOIN tb_asset a
                ON a.asset_id = o.asset_id
             INNER JOIN tb_family_member m
                ON m.member_id = o.member_id
               AND m.family_id = a.family_id
             WHERE a.family_id = :family_id
               AND a.asset_status = 'OWNED'
        ";
    }

    private function getHistorySelectSql(): string
    {
        return "
            SELECT h.history_id,
                   h.asset_id,
                   h.valuation_date,
                   h.valuation_amount,
                   h.memo,
                   h.created_at
              FROM tb_asset_history h
             INNER JOIN tb_asset a
                ON a.asset_id = h.asset_id
             WHERE a.family_id = :family_id
               AND a.asset_id = :asset_id
               AND a.asset_status = 'OWNED'
        ";
    }

    private function requireTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException('Transaction is required.');
        }
    }
}
