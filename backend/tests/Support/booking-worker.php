<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;

$basePath = dirname(__DIR__, 2);
chdir($basePath);

require $basePath.'/vendor/autoload.php';

$app = require $basePath.'/bootstrap/app.php';

$app->make(Kernel::class)->bootstrap();

$payloadJson = $argv[1] ?? '{}';
$data = json_decode($payloadJson, true, 512, JSON_THROW_ON_ERROR);

$http = $app->make(HttpKernel::class);
$request = Request::create(
    route('api.bookings.store', [], false),
    'POST',
    [],
    [],
    [],
    [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ],
    json_encode($data, JSON_THROW_ON_ERROR)
);

$response = $http->handle($request);
$http->terminate($request, $response);

fwrite(STDOUT, (string) $response->getStatusCode());
