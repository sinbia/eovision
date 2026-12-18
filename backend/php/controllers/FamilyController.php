<?php

declare(strict_types=1);

class FamilyController
{
    /**
     * 내 가족 그룹 목록 조회
     */
    public static function index(array $params = []): void
    {
        $service = new FamilyService();

        Response::success(
            $service->getFamilies()
        );
    }

    /**
     * 가족 그룹 상세 조회
     */
    public static function show(array $params = []): void
    {
        $familyId = Validator::id(
            $params['id'] ?? null,
            '가족 그룹'
        );

        $service = new FamilyService();

        Response::success(
            $service->getFamily($familyId)
        );
    }

    /**
     * 가족 구성원 목록 조회
     */
    public static function members(array $params = []): void
    {
        $familyId = Validator::id(
            $params['id'] ?? null,
            '가족 그룹'
        );

        $service = new FamilyService();

        Response::success(
            $service->getMembers($familyId)
        );
    }
}