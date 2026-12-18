<?php

declare(strict_types=1);

// CLI 환경에서만 실행 허용
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

try {
    require_once dirname(__DIR__) . '/bootstrap.php';

    $service = new LoginAttemptService();

    $deletedCount = $service->cleanup();

    echo sprintf(
        "[%s] Login attempt cleanup completed. Deleted: %d%s",
        date('Y-m-d H:i:s'),
        $deletedCount,
        PHP_EOL
    );

    exit(0);

} catch (Throwable $e) {
    fwrite(
        STDERR,
        '[ERROR] ' . $e->getMessage() . PHP_EOL
    );

    exit(1);
}