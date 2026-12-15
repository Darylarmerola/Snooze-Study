<?php

// Bootstrap the Lumen 10 application and register its route definitions.
require_once __DIR__.'/../vendor/autoload.php';

(new Laravel\Lumen\Bootstrap\LoadEnvironmentVariables(dirname(__DIR__)))->bootstrap();

$app = new Laravel\Lumen\Application(dirname(__DIR__));
$app->withFacades();
$app->withEloquent();

$app->configure('app');
$app->configure('database');

$app->router->group([
    'namespace' => 'App\\Http\\Controllers',
], function ($router) {
    require __DIR__.'/../routes/web.php';
});

return $app;
