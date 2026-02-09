<?php

declare(strict_types=1);

use Phalcon\Db\Adapter\Pdo\Mysql as MysqlAdapter;
use Phalcon\Di\FactoryDefault;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\View;
use Phalcon\Mvc\View\Engine\Volt;
use Phalcon\Mvc\Router;
use Phalcon\Autoload\Loader;
use Phalcon\Mvc\Url;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$config = include dirname(__DIR__) . '/app/config/config.php';

$loader = new Loader();
$loader->setNamespaces([
    'App\\Controllers' => dirname(__DIR__) . '/app/controllers',
    'App\\Models' => dirname(__DIR__) . '/app/models',
]);
$loader->register();

$di = new FactoryDefault();

$di->setShared('config', $config);

$di->setShared('db', function () use ($config): MysqlAdapter {
    $dbConfig = is_object($config->database) && method_exists($config->database, 'toArray') 
        ? $config->database->toArray() 
        : (array) $config->database;
    return new MysqlAdapter($dbConfig);
});

$di->setShared('url', function () {
    $url = new Url();
    $url->setBaseUri('/');
    return $url;
});

$di->setShared('router', function () {
    $router = new Router(false);
    $router->removeExtraSlashes(true);
    $router->addGet('/', [
        'namespace'  => 'App\\Controllers',
        'controller' => 'index',
        'action'     => 'index',
    ]);
    $router->addGet('/api/products', [
        'namespace'  => 'App\\Controllers',
        'controller' => 'products',
        'action'     => 'list',
    ]);
    $router->addPost('/api/products', [
        'namespace'  => 'App\\Controllers',
        'controller' => 'products',
        'action'     => 'create',
    ]);
    $router->addGet('/api/products/{id:[0-9]+}', [
        'namespace'  => 'App\\Controllers',
        'controller' => 'products',
        'action'     => 'show',
    ]);
    $router->addPut('/api/products/{id:[0-9]+}', [
        'namespace'  => 'App\\Controllers',
        'controller' => 'products',
        'action'     => 'update',
    ]);
    $router->addDelete('/api/products/{id:[0-9]+}', [
        'namespace'  => 'App\\Controllers',
        'controller' => 'products',
        'action'     => 'delete',
    ]);
    return $router;
});

$di->setShared('view', function () use ($config) {
    $view = new View();
    $view->setViewsDir(dirname(__DIR__) . '/app/views/');
    $voltCacheDir = dirname(__DIR__) . '/app/cache/volt';
    if (!is_dir($voltCacheDir)) {
        @mkdir($voltCacheDir, 0755, true);
    }
    $volt = new Volt($view, $this);
    $volt->setOptions([
        'path' => $voltCacheDir . '/',
        'always' => true,
    ]);
    $view->registerEngines([
        '.volt' => $volt,
    ]);
    return $view;
});

$application = new Application($di);

try {
    $response = $application->handle($_SERVER['REQUEST_URI'] ?? '/');
    $response->send();
} catch (Throwable $throwable) {
    $error = ['error' => 'Server error'];

    if (getenv('APP_DEBUG') === 'true') {
        $error['details'] = $throwable->getMessage();
        $error['file'] = $throwable->getFile();
        $error['line'] = $throwable->getLine();
    }

    $response = new \Phalcon\Http\Response();
    $response->setStatusCode(500, 'Server Error');
    $response->setJsonContent($error);
    $response->send();
}
