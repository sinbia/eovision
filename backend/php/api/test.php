<?php

header('Content-Type: application/json; charset=utf-8');

echo json_encode([
    'success' => true,
    'application' => 'EOVISION Chronicle',
    'message' => 'PHP Backend is running!',
    'phpVersion' => PHP_VERSION,
    'serverTime' => date('Y-m-d H:i:s')
], JSON_UNESCAPED_UNICODE);