<?php

declare(strict_types=1);

use App\Controllers\Api\AuthController;
use App\Controllers\Api\ConfirmController;
use App\Controllers\Web\AccountController;
use App\Controllers\Web\ConfirmPageController;
use App\Controllers\Web\PasskeyController;
use App\ErrorHandler;
use App\Middleware\AccountSessionAuth;
use App\Middleware\BearerAuth;
use App\Request;
use App\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

ErrorHandler::register();

$router = new Router();
$bearerAuth = new BearerAuth();
$accountAuth = new AccountSessionAuth();

// API routes
$router->add('POST', '/api/confirm', [ConfirmController::class, 'create'], [$bearerAuth]);
$router->add('GET', '/api/confirm/{token}', [ConfirmController::class, 'status'], [$bearerAuth]);
$router->add('POST', '/api/auth', [AuthController::class, 'create'], [$bearerAuth]);

// Web routes — confirmation
$router->add('GET', '/confirm/{token}', [ConfirmPageController::class, 'show']);

// Web routes — account (protected by session token in URL)
$router->add('GET', '/account/{token}', [AccountController::class, 'show']);
$router->add('POST', '/account/{token}/passkey/delete', [AccountController::class, 'deletePasskey']);
$router->add('POST', '/account/{token}/passkey/rename', [AccountController::class, 'renamePasskey']);

// Passkey routes
$router->add('POST', '/passkey/register/options', [PasskeyController::class, 'registerOptions']);
$router->add('POST', '/passkey/register/verify', [PasskeyController::class, 'registerVerify']);
$router->add('POST', '/passkey/auth/options', [PasskeyController::class, 'authOptions']);
$router->add('POST', '/passkey/auth/verify', [PasskeyController::class, 'authVerify']);

$request = Request::fromGlobals();
$router->dispatch($request)->send();
