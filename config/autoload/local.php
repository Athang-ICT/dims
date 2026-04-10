<?php
/**
 * NOTE: This file is ignored from Git by default with the .gitignore included
 * in laminas-mvc-skeleton. This is a good practice, as it prevents sensitive
 * credentials from accidentally being committed into version control.
 * replicate this file as local.php and fill in the values for your local environment.
 */
use Laminas\DB\Adapter;

use Laminas\ServiceManager\Factory\InvokableFactory;
use Doctirine\DBAL\Driver\PDOMysqlDriver as PDOMysqlDriver;
return [
	// Local XAMPP override: public dir is under /dims/public/
	'ditt_api_census' => 'http://localhost/dims/public/',
	'db' => [
		'driver' => 'Pdo',
		'dsn' => getenv('DB_DSN') ?: 'mysql:host=mysql-service;port=3306;dbname=dims_db',
		'driver-options' => [
			PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES\'utf8mb4\'',
		],
		'username' => getenv('DB_USERNAME') ?: 'dims_app',
		'password' => getenv('DB_PASSWORD') ?: 'dims_stagging2026!',
	],
];