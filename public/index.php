<?php

declare(strict_types=1);

use App\{Clinic, Db, Env};

require __DIR__ . '/../vendor/autoload.php';

Env::load(__DIR__ . '/../.env');

$clinic = new Clinic(Db::open(getenv('CLINIC_DB') ?: __DIR__ . '/../data/clinic.sqlite'), Env::client());
[$status, $type, $body] = $clinic->handle(
    $_SERVER['REQUEST_METHOD'],
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH),
    $_GET,
    (string) file_get_contents('php://input'),
);

http_response_code($status);
header('Content-Type: ' . $type);
echo $body;
