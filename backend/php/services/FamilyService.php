<?php

declare(strict_types=1);

class FamilyService
{
    private $repository;

    public function __construct(
        ?FamilyRepository $repository = null
    ) {
        $this->repository = $repository
            ?? new FamilyRepository();
    }

    /**
     * 로그인 사용자의 가족 그룹 목록 조회
     */
    public function getFamilies(): array
    {
        Auth::requireLogin();

        $rows = $this->repository->findByUserId(
            Auth::id()
        );

        return array_map(
            [$this, 'formatFamily'],
            $rows
        );
    }

    /**
     * 가족 그룹 상세 조회
     */
    public function getFamily(string $familyId): array
    {
        $family = $this->requireAccess($familyId);

        return $this->formatFamily($family);
    }

    /**
     * 가족 구성원 목록 조회
     */
    public function getMembers(string $familyId): array
    {
        $this->requireAccess($familyId);

        $rows = $this->repository->findMembers($familyId);

        return array_map(
            [$this, 'formatMember'],
            $rows
        );
    }

    /**
     * 가족 그룹 접근 권한 검증
     */
    public function requireAccess(string $familyId): array
    {
        Auth::requireLogin();

        $family = $this->repository->findByFamilyIdAndUserId(
            $familyId,
            Auth::id()
        );

        if ($family === null) {
            throw new ApiException(
                'FAMILY_ACCESS_DENIED',
                '해당 가족 그룹에 접근할 권한이 없습니다.',
                403
            );
        }

        return $family;
    }

    /**
     * 가족 그룹 관리자 권한 검증
     */
    public function requireAdmin(string $familyId): array
    {
        $family = $this->requireAccess($familyId);

        if ((string) $family['created_by'] !== Auth::id()) {
            throw new ApiException(
                'FAMILY_ADMIN_REQUIRED',
                '가족 그룹 관리자 권한이 필요합니다.',
                403
            );
        }

        return $family;
    }

    /**
     * 가족 그룹 응답 데이터 변환
     */
    private function formatFamily(array $row): array
    {
        $isAdmin = (string) $row['created_by'] === Auth::id();

        return [
            'familyId'     => (string) $row['family_id'],
            'familyName'   => $row['family_name'],
            'createdBy'    => (string) $row['created_by'],
            'memberId'     => (string) $row['member_id'],
            'memberName'   => $row['member_name'],
            'relationship' => $row['relationship'],
            'memberStatus' => $row['member_status'],
            'role'         => $isAdmin ? 'ADMIN' : 'MEMBER',
            'isAdmin'      => $isAdmin,
            'createdAt'    => $row['created_at'],
            'updatedAt'    => $row['updated_at'],
        ];
    }

    /**
     * 가족 구성원 응답 데이터 변환
     */
    private function formatMember(array $row): array
    {
        return [
            'memberId'     => (string) $row['member_id'],
            'familyId'     => (string) $row['family_id'],
            'userId'       => $row['user_id'] === null
                ? null
                : (string) $row['user_id'],
            'memberName'   => $row['member_name'],
            'relationship' => $row['relationship'],
            'memberStatus' => $row['member_status'],
            'hasLogin'     => $row['user_id'] !== null,
            'createdAt'    => $row['created_at'],
            'updatedAt'    => $row['updated_at'],
        ];
    }
}