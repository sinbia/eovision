<?php

declare(strict_types=1);

class LiabilityRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 가족별 활성 부채 목록 조회
     */
    public function findByFamilyId(string $familyId): array
    {
        $sql = $this->getLiabilitySelectSql() . "
            ORDER BY l.liability_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['family_id' => $familyId]);

        return $stmt->fetchAll();
    }

    /**
     * 활성 부채 상세 조회
     */
    public function findById(string $familyId, string $liabilityId): ?array
    {
        $sql = $this->getLiabilitySelectSql() . "
            AND l.liability_id = :liability_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 가족별 활성 부채 책임자 조회
     */
    public function findOwnersByFamilyId(string $familyId): array
    {
        $sql = $this->getOwnerSelectSql() . "
            ORDER BY o.liability_id, o.member_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['family_id' => $familyId]);

        return $stmt->fetchAll();
    }

    /**
     * 특정 활성 부채 책임자 조회
     */
    public function findOwnersByLiabilityId(string $familyId, string $liabilityId): array
    {
        $sql = $this->getOwnerSelectSql() . "
            AND l.liability_id = :liability_id
            ORDER BY o.member_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 부채 등록 (서비스에서 책임자 등록과 동일 트랜잭션으로 처리)
     */
    public function insert(string $familyId, array $data): string
    {
        $this->requireTransaction();

        $sql = "
            INSERT INTO tb_liability (
                family_id,
                liability_name,
                liability_type,
                start_date,
                initial_amount,
                maturity_date,
                interest_rate,
                description,
                liability_status,
                created_at
            ) VALUES (
                :family_id,
                :liability_name,
                :liability_type,
                :start_date,
                :initial_amount,
                :maturity_date,
                :interest_rate,
                :description,
                'ACTIVE',
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_name'      => $data['liabilityName'],
            'liability_type'      => $data['liabilityType'],
            'start_date'          => $data['startDate'],
            'initial_amount'      => $data['initialAmount'],
            'maturity_date'       => $data['maturityDate'],
            'interest_rate'       => $data['interestRate'],
            'description'         => $data['description'],
        ]);

        return (string) $this->pdo->lastInsertId();
    }

    /**
     * 부채 수정, 비활성화, 책임자 변경, 잔액 이력 등록 전 공통 행 잠금
     */
    public function lockById(string $familyId, string $liabilityId): ?array
    {
        $this->requireTransaction();

        $sql = "
            SELECT liability_id,
                   family_id,
                   liability_status,
                   start_date,
                   maturity_date,
                   initial_amount,
                   interest_rate
              FROM tb_liability
             WHERE family_id = :family_id
               AND liability_id = :liability_id
               AND liability_status = 'ACTIVE'
               FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 부채 기본정보 수정
     */
    public function update(string $familyId, string $liabilityId, array $data): void
    {
        $this->requireTransaction();

        $sql = "
            UPDATE tb_liability
               SET liability_name = :liability_name,
                   liability_type = :liability_type,
                   start_date = :start_date,
                   initial_amount = :initial_amount,
                   maturity_date = :maturity_date,
                   interest_rate = :interest_rate,
                   description = :description,
                   updated_at = NOW()
             WHERE family_id = :family_id
               AND liability_id = :liability_id
               AND liability_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
            'liability_name'      => $data['liabilityName'],
            'liability_type'      => $data['liabilityType'],
            'start_date'          => $data['startDate'],
            'initial_amount'      => $data['initialAmount'],
            'maturity_date'       => $data['maturityDate'],
            'interest_rate'       => $data['interestRate'],
            'description'         => $data['description'],
        ]);
    }

    /**
     * 책임자 신규 등록 또는 부담 지분 변경
     *
     * 서비스에서 먼저 대상 부채를 잠그고 가족/책임자/지분 합계를 검증한다.
     * 기존 매핑의 ID 및 created_at은 유지한다.
     */
    public function upsertOwner(
        string $familyId,
        string $liabilityId,
        string $memberId,
        string $responsibilityRatio
    ): void {
        $this->requireTransaction();

        $sql = "
            INSERT INTO tb_liability_owner (
                liability_id,
                member_id,
                responsibility_ratio,
                created_at
            )
            SELECT l.liability_id,
                   m.member_id,
                   :responsibility_ratio,
                   NOW()
              FROM tb_liability l
             INNER JOIN tb_family_member m
                ON m.family_id = l.family_id
               AND m.member_id = :member_id
             WHERE l.family_id = :family_id
               AND l.liability_id = :liability_id
               AND l.liability_status = 'ACTIVE'
            ON DUPLICATE KEY UPDATE
                responsibility_ratio = VALUES(responsibility_ratio)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
            'member_id'           => $memberId,
            'responsibility_ratio' => $responsibilityRatio,
        ]);
    }

    /**
     * 책임자 구성에서 제외된 현재 관계만 제거
     *
     * 부채 자체를 비활성화할 때는 호출하지 않는다.
     * 책임자 매핑 테이블에는 현재 별도의 상태/이력 컬럼이 없다.
     */
    public function deleteOwner(
        string $familyId,
        string $liabilityId,
        string $memberId
    ): void {
        $this->requireTransaction();

        $sql = "
            DELETE o
              FROM tb_liability_owner o
             INNER JOIN tb_liability l
                ON l.liability_id = o.liability_id
             WHERE l.family_id = :family_id
               AND l.liability_id = :liability_id
               AND l.liability_status = 'ACTIVE'
               AND o.member_id = :member_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
            'member_id'           => $memberId,
        ]);
    }

    /**
     * 부채 비활성화 (Soft Delete)
     *
     * 책임자와 잔액 이력은 그대로 보존한다.
     */
    public function deactivate(string $familyId, string $liabilityId): bool
    {
        $this->requireTransaction();

        $sql = "
            UPDATE tb_liability
               SET liability_status = 'INACTIVE',
                   updated_at = NOW()
             WHERE family_id = :family_id
               AND liability_id = :liability_id
               AND liability_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * 부채 잔액 이력 목록 조회
     */
    public function findHistoryByLiabilityId(string $familyId, string $liabilityId): array
    {
        $sql = $this->getHistorySelectSql() . "
            ORDER BY h.history_date DESC, h.history_id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 부채 잔액 이력 상세 조회
     */
    public function findHistoryById(
        string $familyId,
        string $liabilityId,
        string $historyId
    ): ?array {
        $sql = $this->getHistorySelectSql() . "
            AND h.history_id = :history_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
            'history_id'          => $historyId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 동일 기준 일자의 잔액 이력 확인 (먼저 부모 부채를 잠근 후 호출)
     */
    public function findHistoryByDate(
        string $familyId,
        string $liabilityId,
        string $historyDate
    ): ?array {
        $this->requireTransaction();

        $sql = $this->getHistorySelectSql() . "
            AND h.history_date = :history_date
            FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
            'history_date'        => $historyDate,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 잔액 이력 등록
     *
     * 동일 일자 중복은 UNIQUE 제약으로 차단하며 자동 덮어쓰지 않는다.
     */
    public function insertHistory(
        string $familyId,
        string $liabilityId,
        array $data
    ): string {
        $this->requireTransaction();

        $sql = "
            INSERT INTO tb_liability_history (
                liability_id,
                history_date,
                remaining_amount,
                memo,
                created_at
            )
            SELECT l.liability_id,
                   :history_date,
                   :remaining_amount,
                   :memo,
                   NOW()
              FROM tb_liability l
             WHERE l.family_id = :family_id
               AND l.liability_id = :liability_id
               AND l.liability_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'           => $familyId,
            'liability_id'        => $liabilityId,
            'history_date'        => $data['historyDate'],
            'remaining_amount'    => $data['remainingAmount'],
            'memo'                => $data['memo'],
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Liability history insert failed.');
        }

        return (string) $this->pdo->lastInsertId();
    }

    /**
     * 활성 부채 및 현재 잔액 조회 공통 SQL
     */
    private function getLiabilitySelectSql(): string
    {
        return "
            SELECT l.liability_id,
                   l.family_id,
                   l.liability_name,
                   l.liability_type,
                   l.start_date,
                   l.initial_amount,
                   l.maturity_date,
                   l.interest_rate,
                   l.description,
                   l.liability_status,
                   l.created_at,
                   l.updated_at,
                   COALESCE(h.remaining_amount, l.initial_amount) AS current_balance,
                   h.history_date AS latest_history_date,
                   CASE
                       WHEN h.history_id IS NOT NULL THEN 'HISTORY'
                       ELSE 'INITIAL'
                   END AS current_balance_source
              FROM tb_liability l
              LEFT JOIN tb_liability_history h
                ON h.liability_id = l.liability_id
               AND h.history_date = (
                   SELECT MAX(h2.history_date)
                     FROM tb_liability_history h2
                    WHERE h2.liability_id = l.liability_id
                      AND h2.history_date <= CURDATE()
               )
             WHERE l.family_id = :family_id
               AND l.liability_status = 'ACTIVE'
        ";
    }

    private function getOwnerSelectSql(): string
    {
        return "
            SELECT o.liability_owner_id,
                   o.liability_id,
                   o.member_id,
                   m.member_name,
                   m.relationship,
                   m.member_status,
                   o.responsibility_ratio,
                   o.created_at
              FROM tb_liability_owner o
             INNER JOIN tb_liability l
                ON l.liability_id = o.liability_id
             INNER JOIN tb_family_member m
                ON m.member_id = o.member_id
               AND m.family_id = l.family_id
             WHERE l.family_id = :family_id
               AND l.liability_status = 'ACTIVE'
        ";
    }

    private function getHistorySelectSql(): string
    {
        return "
            SELECT h.history_id,
                   h.liability_id,
                   h.history_date,
                   h.remaining_amount,
                   h.memo,
                   h.created_at
              FROM tb_liability_history h
             INNER JOIN tb_liability l
                ON l.liability_id = h.liability_id
             WHERE l.family_id = :family_id
               AND l.liability_id = :liability_id
               AND l.liability_status = 'ACTIVE'
        ";
    }

    private function requireTransaction(): void
    {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException('Transaction is required.');
        }
    }
}
