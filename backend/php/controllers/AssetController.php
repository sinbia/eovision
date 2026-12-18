<?php

declare(strict_types=1);

class AssetController
{
    /**
     * 가족 그룹 보유 자산 목록 조회
     */
    public static function index(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $service = new AssetService();

        Response::success(
            $service->getAssets($familyId)
        );
    }

    /**
     * 자산 상세 조회
     */
    public static function show(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $assetId = self::assetId($params);
        $service = new AssetService();

        Response::success(
            $service->getAsset($familyId, $assetId)
        );
    }

    /**
     * 자산 및 소유자 등록
     */
    public static function create(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $input = Request::json();
        $service = new AssetService();

        Response::success(
            $service->createAsset($familyId, $input),
            '자산이 등록되었습니다.',
            'SUCCESS',
            201
        );
    }

    /**
     * 자산 및 소유자 정보 수정
     */
    public static function update(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $assetId = self::assetId($params);
        $input = Request::json();
        $service = new AssetService();

        Response::success(
            $service->updateAsset($familyId, $assetId, $input),
            '자산 정보가 수정되었습니다.'
        );
    }

    /**
     * 자산 비활성화 (Soft Delete)
     */
    public static function delete(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $assetId = self::assetId($params);
        $service = new AssetService();

        Response::success(
            $service->deactivateAsset($familyId, $assetId),
            '자산이 비활성화되었습니다.'
        );
    }

    /**
     * 자산 평가 이력 목록 조회
     */
    public static function historyIndex(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $assetId = self::assetId($params);
        $service = new AssetService();

        Response::success(
            $service->getAssetHistory($familyId, $assetId)
        );
    }

    /**
     * 자산 평가 이력 상세 조회
     */
    public static function historyShow(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $assetId = self::assetId($params);
        $historyId = Validator::id(
            $params['historyId'] ?? null,
            '평가 이력'
        );

        $service = new AssetService();

        Response::success(
            $service->getAssetHistoryDetail($familyId, $assetId, $historyId)
        );
    }

    /**
     * 자산 평가 이력 등록
     */
    public static function historyCreate(array $params = []): void
    {
        Auth::requireLogin();

        $familyId = self::familyId($params);
        $assetId = self::assetId($params);
        $input = Request::json();
        $service = new AssetService();

        Response::success(
            $service->createAssetHistory($familyId, $assetId, $input),
            '자산 평가 이력이 등록되었습니다.',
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
     * 자산 경로 파라미터 검증
     */
    private static function assetId(array $params): string
    {
        return Validator::id(
            $params['id'] ?? null,
            '자산'
        );
    }
}
