<?php

declare(strict_types=1);

use Rocket\Foundation\Application;
use Rocket\Foundation\Env;
use TodoApp\Http\SecurityHeaders;

require_once __DIR__ . '/../../../vendor/autoload.php';

Env::load(__DIR__ . '/../.env');

$app = new Application([
    'app' => ['debug' => Env::bool('APP_DEBUG')],
    'todos' => [
        'file' => Env::get('TODO_FILE', __DIR__ . '/../storage/todos.json'),
        'token' => Env::get('TODO_TOKEN', 'secret'),
    ],
]);

$app->discover(__DIR__ . '/../src', __DIR__ . '/../storage/discovery.php');
$app->middleware(SecurityHeaders::class);
$app->get('/health', static fn(): array => ['status' => 'ok']);

return $app;
