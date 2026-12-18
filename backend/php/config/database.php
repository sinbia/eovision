<?php

$configFile = __DIR__ . '/database.local.php';

if (!is_file($configFile)) {
    throw new RuntimeException(
        'Database configuration file not found.'
    );
}

return require $configFile;