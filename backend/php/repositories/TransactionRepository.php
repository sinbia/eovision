<?php

declare(strict_types=1);

class TransactionRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 가족 그룹별 거래 목록 조회
     * filters: fromDate(포함), toDateExclusive(미포함), accountId,
     * transactionType, limit, offset
     *
     * 날짜, ID, 거래 유형은 Service에서 검증한 값을 전달한다.
     */
    public function findByFamilyId(
        string $familyId,
        array $filters = []
    ): array {
        $sql = $this->getTransactionSelectSql();

        $params = [
            'family_id' => $familyId,
        ];

        if (isset($filters['fromDate'])) {
            $sql .= "
                AND t.transaction_date >= :from_date
            ";

            $params['from_date'] = $filters['fromDate'];
        }

        if (isset($filters['toDateExclusive'])) {
            $sql .= "
                AND t.transaction_date < :to_date
            ";

            $params['to_date'] = $filters['toDateExclusive'];
        }

        if (isset($filters['accountId'])) {
            $sql .= "
                AND (
                    t.account_id = :source_account_id
                    OR t.target_account_id = :target_account_id
                )
            ";

            $params['source_account_id'] = $filters['accountId'];
            $params['target_account_id'] = $filters['accountId'];
        }

        if (isset($filters['transactionType'])) {
            $sql .= "
                AND t.transaction_type = :transaction_type
            ";

            $params['transaction_type'] = $filters['transactionType'];
        }

        $limit  = $filters['limit'] ?? 100;
        $offset = $filters['offset'] ?? 0;

        if (
            !is_int($limit) || $limit < 1 || $limit > 200
            || !is_int($offset) || $offset < 0
        ) {
            throw new InvalidArgumentException(
                'Invalid pagination parameters.'
            );
        }

        $sql .= "
            ORDER BY t.transaction_date DESC,
                     t.transaction_id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * 거래 상세 조회
     */
    public function findById(
        string $familyId,
        string $transactionId
    ): ?array {
        $sql = $this->getTransactionSelectSql() . "
            AND t.transaction_id = :transaction_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'      => $familyId,
            'transaction_id' => $transactionId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 거래 등록
     * data는 Service에서 정규화한 값만 전달한다.
     */
    public function insert(
        string $familyId,
        string $userId,
        array $data
    ): string {
        $sql = "
            INSERT INTO tb_transaction (
                family_id,
                account_id,
                target_account_id,
                category_id,
                transaction_type,
                transaction_status,
                amount,
                transaction_date,
                description,
                memo,
                created_by,
                created_at
            ) VALUES (
                :family_id,
                :account_id,
                :target_account_id,
                :category_id,
                :transaction_type,
                'ACTIVE',
                :amount,
                :transaction_date,
                :description,
                :memo,
                :created_by,
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'         => $familyId,
            'account_id'        => $data['accountId'],
            'target_account_id' => $data['targetAccountId'],
            'category_id'       => $data['categoryId'],
            'transaction_type'  => $data['transactionType'],
            'amount'            => $data['amount'],
            'transaction_date'  => $data['transactionDate'],
            'description'       => $data['description'],
            'memo'              => $data['memo'],
            'created_by'        => $userId,
        ]);

        return (string) $this->pdo->lastInsertId();
    }

    /**
     * 수정/삭제 대상 거래 잠금
     * 트랜잭션 내부에서만 호출한다.
     * 조회한 기존 계좌 ID를 Service의 정합성 검증에 사용한다.
     */
    public function lockById(
        string $familyId,
        string $transactionId
    ): ?array {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException(
                'Transaction is required.'
            );
        }

        $sql = "
            SELECT transaction_id,
                   family_id,
                   account_id,
                   target_account_id,
                   category_id,
                   transaction_type,
                   transaction_status,
                   amount,
                   transaction_date
              FROM tb_transaction
             WHERE family_id = :family_id
               AND transaction_id = :transaction_id
               AND transaction_status = 'ACTIVE'
             FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'      => $familyId,
            'transaction_id' => $transactionId,
        ]);

        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    /**
     * 거래 정보 수정
     * Service에서 lockById 및 계좌/카테고리 검증 후 호출한다.
     */
    public function update(
        string $familyId,
        string $transactionId,
        array $data
    ): void {
        $sql = "
            UPDATE tb_transaction
               SET account_id        = :account_id,
                   target_account_id = :target_account_id,
                   category_id       = :category_id,
                   transaction_type  = :transaction_type,
                   amount            = :amount,
                   transaction_date  = :transaction_date,
                   description       = :description,
                   memo              = :memo,
                   updated_at        = NOW()
             WHERE family_id = :family_id
               AND transaction_id = :transaction_id
               AND transaction_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'         => $familyId,
            'transaction_id'    => $transactionId,
            'account_id'        => $data['accountId'],
            'target_account_id' => $data['targetAccountId'],
            'category_id'       => $data['categoryId'],
            'transaction_type'  => $data['transactionType'],
            'amount'            => $data['amount'],
            'transaction_date'  => $data['transactionDate'],
            'description'       => $data['description'],
            'memo'              => $data['memo'],
        ]);
    }

    /**
     * 거래 비활성화 (Soft Delete)
     * Service에서 거래 및 계좌를 잠근 후 호출한다.
     */
    public function deactivate(
        string $familyId,
        string $transactionId,
        string $userId
    ): bool {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException(
                'Transaction is required.'
            );
        }

        $sql = "
            UPDATE tb_transaction
               SET transaction_status = 'INACTIVE',
                   deleted_at         = NOW(),
                   deleted_by         = :deleted_by,
                   updated_at         = NOW()
             WHERE family_id = :family_id
               AND transaction_id = :transaction_id
               AND transaction_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'family_id'      => $familyId,
            'transaction_id' => $transactionId,
            'deleted_by'     => $userId,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * 거래 정보 공통 조회 SQL
     * 비활성 계좌/사용 중지 카테고리의 과거 거래도 조회한다.
     */
    private function getTransactionSelectSql(): string
    {
        return "
            SELECT t.transaction_id,
                   t.family_id,
                   t.account_id,
                   a.account_name,
                   a.account_status,
                   t.target_account_id,
                   ta.account_name AS target_account_name,
                   ta.account_status AS target_account_status,
                   t.category_id,
                   c.category_name,
                   t.transaction_type,
                   t.transaction_status,
                   t.amount,
                   t.transaction_date,
                   t.description,
                   t.memo,
                   t.created_by,
                   t.created_at,
                   t.updated_at
              FROM tb_transaction t
             INNER JOIN tb_account a
                ON t.account_id = a.account_id
               AND t.family_id = a.family_id
              LEFT JOIN tb_account ta
                ON t.target_account_id = ta.account_id
               AND t.family_id = ta.family_id
              LEFT JOIN tb_category c
                ON t.category_id = c.category_id
               AND (
                   c.family_id = t.family_id
                   OR c.family_id IS NULL
               )
             WHERE t.family_id = :family_id
               AND t.transaction_status = 'ACTIVE'
        ";
    }
}
