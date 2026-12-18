<?php

declare(strict_types=1);

class FamilyRepository
{
    private $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    /**
     * 로그인 사용자가 소속된 가족 그룹 목록 조회
     */
    public function findByUserId(string $userId): array
    {
        $sql = "
            SELECT f.family_id,
                   f.family_name,
                   f.created_by,
                   f.created_at,
                   f.updated_at,
                   m.member_id,
                   m.member_name,
                   m.relationship,
                   m.member_status
              FROM tb_family f
             INNER JOIN tb_family_member m
                ON f.family_id = m.family_id
             WHERE m.user_id = :user_id
               AND m.member_status = 'ACTIVE'
             ORDER BY f.family_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'user_id' => $userId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 가족 그룹 접근 권한 확인용 조회
     */
    public function findByFamilyIdAndUserId(
        string $familyId,
        string $userId
    ): ?array {
        $sql = "
            SELECT f.family_id,
                   f.family_name,
                   f.created_by,
                   f.created_at,
                   f.updated_at,
                   m.member_id,
                   m.member_name,
                   m.relationship,
                   m.member_status
              FROM tb_family f
             INNER JOIN tb_family_member m
                ON f.family_id = m.family_id
             WHERE f.family_id = :family_id
               AND m.user_id = :user_id
               AND m.member_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id' => $familyId,
            'user_id'   => $userId,
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * 가족 그룹의 활성 구성원 목록 조회
     */
    public function findMembers(string $familyId): array
    {
        $sql = "
            SELECT member_id,
                   family_id,
                   user_id,
                   member_name,
                   relationship,
                   member_status,
                   created_at,
                   updated_at
              FROM tb_family_member
             WHERE family_id = :family_id
               AND member_status = 'ACTIVE'
             ORDER BY member_id
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id' => $familyId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * 가족 그룹 내 특정 활성 구성원 조회
     */
    public function findMemberById(
        string $familyId,
        string $memberId
    ): ?array {
        $sql = "
            SELECT member_id,
                   family_id,
                   user_id,
                   member_name,
                   relationship,
                   member_status,
                   created_at,
                   updated_at
              FROM tb_family_member
             WHERE family_id = :family_id
               AND member_id = :member_id
               AND member_status = 'ACTIVE'
        ";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            'family_id' => $familyId,
            'member_id' => $memberId,
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }
}