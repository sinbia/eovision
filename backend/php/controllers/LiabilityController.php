<?php

declare(strict_types=1);

class LiabilityController
{
    /**
     * 가족 그룹 활성 부채 목록 조회
     */
    public static function index(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $service = new LiabilityService();

        Response::success(
            $service->getLiabilities($familyId)
        );
    }

    /**
     * 부채 상세 조회
     */
    public static function show(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $liabilityId = self::liabilityId($params);
        $service = new LiabilityService();

        Response::success(
            $service->getLiability($familyId, $liabilityId)
        );
    }

    /**
     * 부채 및 책임자 등록
     */
    public static function create(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $input = Request::json();
        $service = new LiabilityService();

        Response::success(
            $service->createLiability($familyId, $input),
            '부채가 등록되었습니다.',
            'SUCCESS',
            201
        );
    }

    /**
     * 부채 및 책임자 정보 수정
     */
    public static function update(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $liabilityId = self::liabilityId($params);
        $input = Request::json();
        $service = new LiabilityService();

        Response::success(
            $service->updateLiability($familyId, $liabilityId, $input),
            '부채 정보가 수정되었습니다.'
        );
    }

    /**
     * 부채 비활성화 (Soft Delete)
     */
    public static function delete(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $liabilityId = self::liabilityId($params);
        $service = new LiabilityService();

        Response::success(
            $service->deactivateLiability($familyId, $liabilityId),
            '부채가 비활성화되었습니다.'
        );
    }

    /**
     * 부채 잔액 이력 목록 조회
     */
    public static function historyIndex(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $liabilityId = self::liabilityId($params);
        $service = new LiabilityService();

        Response::success(
            $service->getLiabilityHistory($familyId, $liabilityId)
        );
    }

    /**
     * 부채 잔액 이력 상세 조회
     */
    public static function historyShow(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $liabilityId = self::liabilityId($params);
        $historyId = Validator::id(
            $params['historyId'] ?? null,
            '잔액 이력'
        );

        $service = new LiabilityService();

        Response::success(
            $service->getLiabilityHistoryDetail($familyId, $liabilityId, $historyId)
        );
    }

    /**
     * 부채 잔액 이력 등록
     */
    public static function historyCreate(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $liabilityId = self::liabilityId($params);
        $input = Request::json();
        $service = new LiabilityService();

        Response::success(
            $service->createLiabilityHistory($familyId, $liabilityId, $input),
            '부채 잔액 이력이 등록되었습니다.',
            'SUCCESS',
            201
        );
    }

    /**
     * 가족 그룹 경로 파라미터 검증
     */
    private static function familyId(array $params): string
    {
        return Validator::id(
            $params['familyId'] ?? null,
            '가족 그룹'
        );
    }

    /**
     * 부채 경로 파라미터 검증
     */
    private static function liabilityId(array $params): string
    {
        return Validator::id(
            $params['id'] ?? null,
            '부채'
        );
    }
}
