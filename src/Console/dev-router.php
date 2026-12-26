<?php

declare(strict_types=1);

$public = (string) realpath($_SERVER['DOCUMENT_ROOT']);
$file = realpath($public . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)));

if ($file !== false && is_file($file) && str_starts_with($file, $public . DIRECTORY_SEPARATOR) && !str_ends_with($file, '.php')) {
    return false;
}

require $public . '/index.php';
