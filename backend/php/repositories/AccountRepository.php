<?php

declare(strict_types=1);

class AccountRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 가족 그룹별 계좌 목록 조회
     */
    public function findByFamilyId(string $familyId): array
    {
        $sql = $this->getAccountSelectSql() . "
            ) b
            ORDER BY b.account_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id' => $familyId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 계좌 상세 조회
     */
    public function findById(
        string $familyId,
        string $accountId
    ): ?array {
        $sql = $this->getAccountSelectSql() . "
                    AND a.account_id = :account_id
            ) b
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'  => $familyId,
            'account_id' => $accountId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 가족 그룹의 계좌 소유자 목록 조회
     */
    public function findOwnersByFamilyId(
        string $familyId
    ): array {
        $sql = "
            SELECT o.account_owner_id,
                   o.account_id,
                   o.member_id,
                   m.member_name,
                   m.relationship,
                   m.member_status,
                   o.ownership_ratio,
                   o.created_at
              FROM tb_account_owner o
             INNER JOIN tb_account a
                ON o.account_id = a.account_id
             INNER JOIN tb_family_member m
                ON o.member_id = m.member_id
               AND a.family_id = m.family_id
             WHERE a.family_id = :family_id
               AND a.account_status = 'ACTIVE'
             ORDER BY o.account_id, o.member_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id' => $familyId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 특정 계좌의 소유자 목록 조회
     */
    public function findOwnersByAccountId(
        string $familyId,
        string $accountId
    ): array {
        $sql = "
            SELECT o.account_owner_id,
                   o.account_id,
                   o.member_id,
                   m.member_name,
                   m.relationship,
                   m.member_status,
                   o.ownership_ratio,
                   o.created_at
              FROM tb_account_owner o
             INNER JOIN tb_account a
                ON o.account_id = a.account_id
             INNER JOIN tb_family_member m
                ON o.member_id = m.member_id
               AND a.family_id = m.family_id
             WHERE a.family_id = :family_id
               AND a.account_id = :account_id
               AND a.account_status = 'ACTIVE'
             ORDER BY o.member_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'  => $familyId,
            'account_id' => $accountId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 계좌 등록
     */
    public function insert(
        string $familyId,
        array $data
    ): string {
        $sql = "
            INSERT INTO tb_account (
                family_id,
                account_name,
                account_type,
                institution_name,
                initial_balance,
                initial_date,
                account_status,
                description,
                created_at
            ) VALUES (
                :family_id,
                :account_name,
                :account_type,
                :institution_name,
                :initial_balance,
                :initial_date,
                'ACTIVE',
                :description,
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'        => $familyId,
            'account_name'     => $data['accountName'],
            'account_type'     => $data['accountType'],
            'institution_name' => $data['institutionName'],
            'initial_balance'  => $data['initialBalance'],
            'initial_date'     => $data['initialDate'],
            'description'      => $data['description'],
        ]);

        return (string) $this->pdo->lastInsertId();
    }

    /**
     * 계좌 소유자 등록
     */
    public function insertOwner(
        string $accountId,
        string $memberId,
        string $ownershipRatio
    ): void {
        $sql = "
            INSERT INTO tb_account_owner (
                account_id,
                member_id,
                ownership_ratio,
                created_at
            ) VALUES (
                :account_id,
                :member_id,
                :ownership_ratio,
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'account_id'      => $accountId,
            'member_id'       => $memberId,
            'ownership_ratio' => $ownershipRatio,
        ]);
    }   
    
    /**
     * 수정 대상 계좌 잠금
     */
    public function lockById(
        string $familyId,
        string $accountId
    ): bool {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException(
                'Transaction is required.'
            );
        }

        $sql = "
            SELECT account_id
            FROM tb_account
            WHERE family_id = :family_id
            AND account_id = :account_id
            AND account_status = 'ACTIVE'
            FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'  => $familyId,
            'account_id' => $accountId,
        ]);

        return $stmt->fetchColumn() !== false;
    }    

    /**
     * 계좌 정보 수정
     */
    public function update(
        string $familyId,
        string $accountId,
        array $data
    ): void {
        $sql = "
            UPDATE tb_account
            SET account_name     = :account_name,
                account_type     = :account_type,
                institution_name = :institution_name,
                initial_balance  = :initial_balance,
                initial_date     = :initial_date,
                description      = :description,
                updated_at       = NOW()
            WHERE family_id = :family_id
            AND account_id = :account_id
            AND account_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'        => $familyId,
            'account_id'       => $accountId,
            'account_name'     => $data['accountName'],
            'account_type'     => $data['accountType'],
            'institution_name' => $data['institutionName'],
            'initial_balance'  => $data['initialBalance'],
            'initial_date'     => $data['initialDate'],
            'description'      => $data['description'],
        ]);
    }    

    /**
     * 계좌 소유자 정보 삭제
     */
    public function deleteOwners(
        string $familyId,
        string $accountId
    ): void {
        $sql = "
            DELETE o
            FROM tb_account_owner o
            INNER JOIN tb_account a
                ON o.account_id = a.account_id
            WHERE a.family_id = :family_id
            AND a.account_id = :account_id
            AND a.account_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'  => $familyId,
            'account_id' => $accountId,
        ]);
    }    

    /**
     * 계좌 비활성화 (Soft Delete)
     */
    public function deactivate(
        string $familyId,
        string $accountId
    ): bool {
        $sql = "
            UPDATE tb_account
            SET account_status = 'INACTIVE',
                updated_at = NOW()
            WHERE family_id = :family_id
            AND account_id = :account_id
            AND account_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id'  => $familyId,
            'account_id' => $accountId,
        ]);

        return $stmt->rowCount() === 1;
    }    

    /**
     * 계좌 정보 및 잔액 계산 공통 SQL
     */
    private function getAccountSelectSql(): string
    {
        return "
            SELECT b.*,
                (
                    b.initial_balance
                    + b.income_total
                    - b.expense_total
                    + b.transfer_in_total
                    - b.transfer_out_total
                ) AS current_balance
            FROM (
                    SELECT a.account_id,
                        a.family_id,
                        a.account_name,
                        a.account_type,
                        a.institution_name,
                        a.initial_balance,
                        a.initial_date,
                        a.account_status,
                        a.description,
                        a.created_at,
                        a.updated_at,

                        COALESCE((
                            SELECT SUM(t.amount)
                                FROM tb_transaction t
                                WHERE t.family_id = a.family_id
                                AND t.transaction_status = 'ACTIVE'
                                AND t.account_id = a.account_id
                                AND t.transaction_type = 'INCOME'
                                AND t.transaction_date >= a.initial_date
                                AND t.transaction_date <= NOW()
                        ), 0.00) AS income_total,

                        COALESCE((
                            SELECT SUM(t.amount)
                                FROM tb_transaction t
                                WHERE t.family_id = a.family_id
                                AND t.transaction_status = 'ACTIVE'
                                AND t.account_id = a.account_id
                                AND t.transaction_type = 'EXPENSE'
                                AND t.transaction_date >= a.initial_date
                                AND t.transaction_date <= NOW()
                        ), 0.00) AS expense_total,

                        COALESCE((
                            SELECT SUM(t.amount)
                                FROM tb_transaction t
                                WHERE t.family_id = a.family_id
                                AND t.transaction_status = 'ACTIVE'
                                AND t.target_account_id = a.account_id
                                AND t.transaction_type = 'TRANSFER'
                                AND t.transaction_date >= a.initial_date
                                AND t.transaction_date <= NOW()
                        ), 0.00) AS transfer_in_total,

                        COALESCE((
                            SELECT SUM(t.amount)
                                FROM tb_transaction t
                                WHERE t.family_id = a.family_id
                                AND t.transaction_status = 'ACTIVE'
                                AND t.account_id = a.account_id
                                AND t.transaction_type = 'TRANSFER'
                                AND t.transaction_date >= a.initial_date
                                AND t.transaction_date <= NOW()
                        ), 0.00) AS transfer_out_total

                    FROM tb_account a
                    WHERE a.family_id = :family_id
                    AND a.account_status = 'ACTIVE'
        ";
    }    
}