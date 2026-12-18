<?php

declare(strict_types=1);

require_once __DIR__ . '/../common/Request.php';
require_once __DIR__ . '/../common/Response.php';
require_once __DIR__ . '/../common/ExceptionHandler.php';

ExceptionHandler::register();

$type = Request::query('type', 'success');

switch ($type) {

    case 'business':

        throw new ApiException(
            'BUSINESS_ERROR',
            '출금 가능 잔액이 부족합니다.',
            422
        );

    case 'validation':

        throw new ApiException(
            'VALIDATION_ERROR',
            '필수 입력값을 확인해주세요.',
            400,
            [
                'field' => 'amount',
                'reason' => 'REQUIRED'
            ]
        );

    case 'database':

        throw new PDOException(
            'Database test error'
        );

    case 'system':

        throw new RuntimeException(
            'System test error'
        );

    default:

        Response::success([
            'message' => 'ExceptionHandler 정상 동작'
        ]);
}