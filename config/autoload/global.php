
<?php

/**
 * Global Configuration Override
 *
 * You can use this file for overriding configuration values from modules, etc.
 * You would place values in here that are agnostic to the environment and not
 * sensitive to security.
 *
 * NOTE: In practice, this file will typically be INCLUDED in your source
 * control, so do not include passwords or other sensitive information in this
 * Use database for session storage instead of file system. This is more secure and also allows for better performance in a distributed environment.
 */
use Laminas\Db\Adapter\AdapterAbstractServiceFactory;
use Laminas\Session\SaveHandler\DbTableGateway;
use Laminas\Session\Validator\RemoteAddr;
use Laminas\Session\Validator\HttpUserAgent;
    
return [
    'session_validators' => [
        RemoteAddr::class,
        HttpUserAgent::class,
    ],
    'session_config' => [
        'name' => 'ZhungDratshangSession',
        'remember_me_seconds' => 1800, // 30 minutes
        'use_cookies' => true,
        'use_only_cookies' => true,
        'cookie_lifetime' => 1800, // 30 minutes
        'cookie_secure' => filter_var(
            getenv('SESSION_COOKIE_SECURE')
                ?: ((
                    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443)
                    || (isset($_SERVER['REQUEST_SCHEME']) && strtolower((string) $_SERVER['REQUEST_SCHEME']) === 'https')
                    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                ) ? 'true' : 'false'),
            FILTER_VALIDATE_BOOLEAN
        ),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_path' => '/',
    ],
    'session_save_handler' => [
        'name'           => 'session', // your table name
        'primary_key'    => 'id',
        'modified_column'=> 'modified',
        'lifetime_column'=> 'lifetime',
        'data_column'    => 'data',
        'db_adapter'     => 'Laminas\\Db\\Adapter\\Adapter',
    ],
    'session_manager' => [
        'save_handler' => DbTableGateway::class,
    ],
    'session_storage' => [
        'type' => Laminas\Session\Storage\SessionArrayStorage::class,
    ],
    'static_salt' => 'Zhung-Dratshang-ENC*BTN@2026#',
    'ditt_api_census'    => "http://localhost/",  // Docker/K8s: Apache serves public/ at root

    // File upload manager config (used by Welfare, HR, etc.)
    'file_manager' => [
        'dir' => 'data/uploads', // relative to project root or use absolute path
        'maxSize' => 5242880, // 5MB in bytes
        'file_types' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
    ],
];