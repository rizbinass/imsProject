<?php
declare(strict_types=1);

$frontend = __DIR__ . '/index.html';

if (!is_file($frontend)) {
    http_response_code(404);
    exit('File index.html tidak ditemukan.');
}

readfile($frontend);