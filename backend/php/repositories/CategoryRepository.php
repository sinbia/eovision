<?php

declare(strict_types=1);

class CategoryRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 거래에 사용할 카테고리 잠금 및 조회
     * 시스템 공통 또는 해당 가족의 사용 가능한 카테고리만 허용한다.
     */
    public function lockForTransaction(
        string $familyId,
        string $categoryId,
        string $transactionType
    ): bool {
        if (!$this->pdo->inTransaction()) {
            throw new RuntimeException(
                'Transaction is required.'
            );
        }

        $sql = "
            SELECT category_id
              FROM tb_category
             WHERE category_id = :category_id
               AND (
                   family_id = :family_id
                   OR family_id IS NULL
               )
               AND category_type = :category_type
               AND use_yn = 'Y'
             FOR UPDATE
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'category_id'   => $categoryId,
            'family_id'     => $familyId,
            'category_type' => $transactionType,
        ]);

        return $stmt->fetchColumn() !== false;
    }
}
