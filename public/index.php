<?php
// public/index.php
// Front controller - this is the file your web server / PHP built-in
// server points to. Sets up Slim, the DB connection, and error handling,
// then loads all routes from src/Routes/routes.php.

use Slim\Factory\AppFactory;
use App\Config\Database;

require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();

// Parses JSON request bodies into $request->getParsedBody() automatically
$app->addBodyParsingMiddleware();

// displayErrorDetails=true is handy while developing; set to false in production
$app->addErrorMiddleware(true, true, true);

// Single shared PDO connection to the EXISTING filipino_cookbook_api database
$db = (new Database())->getConnection();

// Register all routes (defined in src/Routes/routes.php)
$registerRoutes = require __DIR__ . '/../src/Routes/routes.php';
$registerRoutes($app, $db);

$app->run();
