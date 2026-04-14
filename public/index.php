<?php
/**
 * APL-DIMS(enhancement)-2025
 */
use Laminas\Mvc\Application;
use Laminas\Stdlib\ArrayUtils;

/**
 * This makes our life easier when dealing with paths. Everything is relative
 * to the application root now.
 */
    error_reporting(E_ALL);
    ini_set('display_errors', getenv('APP_ENV') === 'development' ? 1 : 0);
    ini_set('expose_php', '0');
    ini_set('html_errors', '1');  #html error
    date_default_timezone_set('Asia/Dhaka');
	chdir(dirname(__DIR__));

/**
 * Decline static file requests back to the PHP built-in webserver
 * Hardened: Only allow serving files from the public directory and restrict file types
 */
if (php_sapi_name() === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $fullPath = realpath(__DIR__ . $requestPath);
    $allowedExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico', 'pdf', 'woff', 'woff2', 'ttf', 'eot'];
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    // Only serve files within the public directory and with allowed extensions
    if (
        is_string($fullPath) &&
        strpos($fullPath, realpath(__DIR__)) === 0 &&
        is_file($fullPath) &&
        in_array($ext, $allowedExtensions)
    ) {
        return false;
    }
    unset($fullPath, $requestPath, $ext);
}

/**
 * Composer autoloading
 */
include __DIR__ . '/../vendor/autoload.php';

if (! class_exists(Application::class)) {
    throw new RuntimeException(
        "Unable to load application.\n"
        . "- Type `composer install` if you are developing locally.\n"
        . "- Type `vagrant ssh -c 'composer install'` if you are using Vagrant.\n"
        . "- Type `docker-compose run laminas composer install` if you are using Docker.\n"
    );
}

/**
 * Retrieve configuration
 */
$appConfig = require __DIR__ . '/../config/application.config.php';
if (file_exists(__DIR__ . '/../config/development.config.php')) {
    $appConfig = ArrayUtils::merge($appConfig, require __DIR__ . '/../config/development.config.php');
}

/** 
 * Run the application!
 */
Application::init($appConfig)->run();
