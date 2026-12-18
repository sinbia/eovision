<?php

declare(strict_types=1);

require_once __DIR__ . '/../common/Request.php';
require_once __DIR__ . '/../common/Response.php';

try {

    Response::success([
        'method' => Request::method(),
        'path' => Request::path(),
        'query' => [
            'name' => Request::query('name'),
            'page' => Request::query('page', 1)
        ],
        'body' => Request::json(),
        'contentType' => Request::header('Content-Type')
    ]);

} catch (InvalidArgumentException $e) {

    Response::error(
        'INVALID_REQUEST',
        '잘못된 요청 데이터입니다.',
        400
    );

} catch (Throwable $e) {

    error_log($e->getMessage());

    Response::error(
        'INTERNAL_ERROR',
        '요청 처리 중 오류가 발생했습니다.',
        500
    );
}