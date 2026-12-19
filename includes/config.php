<?php
// Environment variables override the untracked local configuration.
function appConfig(string $key, mixed $default = null): mixed
{
    static $local;
    if ($local === null) {
        $path = dirname(__DIR__) . '/config/local.php';
        $local = is_file($path) ? require $path : [];
    }
    $value = getenv($key);
    return $value !== false ? $value : ($local[$key] ?? $default);
}

function databaseConfig(): array
{
    $environment = appConfig('APP_ENV', 'production');
    if(!in_array($environment,['development','test','production'],true))throw new RuntimeException('Invalid environment');
    $name = appConfig('DB_NAME');
    $user = appConfig('DB_USER');
    $password = appConfig('DB_PASSWORD');
    if (!is_string($name) || !preg_match('/^[a-zA-Z0-9_]+$/D', $name) || !is_string($user) || !is_string($password)) {
        throw new RuntimeException('Configure DB_NAME, DB_USER and DB_PASSWORD before starting.');
    }
    if ($environment === 'production' && ($user === 'root' || $password === '')) {
        throw new RuntimeException('Production requires a dedicated database user and password.');
    }
    if (($environment === 'test') !== ($name === 'balsiu_kebabai_test')) {
        throw new RuntimeException('Tests may only use balsiu_kebabai_test.');
    }
    return ['host' => appConfig('DB_HOST', '127.0.0.1'), 'name' => $name, 'user' => $user, 'password' => $password];
}
