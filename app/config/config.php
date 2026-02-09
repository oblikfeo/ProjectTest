<?php

$config = [
    'database' => [
        'adapter'  => 'Mysql',
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'dbname'   => getenv('DB_NAME') ?: 'products_db',
        'charset'  => 'utf8mb4',
    ],
    'apiToken' => getenv('API_TOKEN') ?: 'demo-bearer-token',
    'pagination' => [
        'default_limit' => 10,
        'max_limit'     => 100,
    ],
];

if (class_exists('Phalcon\Config\Config')) {
    return new \Phalcon\Config\Config($config);
} elseif (class_exists('Phalcon\Config')) {
    return new \Phalcon\Config($config);
} else {
    return (object) json_decode(json_encode($config), false);
}
