<?php
declare(strict_types=1);

use MoyoCare\Controllers\AccountController;
use MoyoCare\Controllers\Admin\AuditController;
use MoyoCare\Controllers\Admin\RoleController;
use MoyoCare\Controllers\Admin\UserController;
use MoyoCare\Controllers\AuthController;
use MoyoCare\Controllers\DashboardController;
use MoyoCare\Core\Router;

/** @var Router $router */

// Public (signed-out only)
$router->get('/', [DashboardController::class, 'index'], ['auth']);
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->get('/forgot-password', [AuthController::class, 'showForgot'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgot'], ['guest']);
$router->get('/reset-password/{token}', [AuthController::class, 'showReset'], ['guest']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset'], ['guest']);

// Any signed-in user
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/account/password', [AccountController::class, 'show'], ['auth']);
$router->post('/account/password', [AccountController::class, 'updatePassword'], ['auth']);

// Administration
$router->get('/admin/users', [UserController::class, 'index'], ['auth', 'perm:users.view']);
$router->get('/admin/users/create', [UserController::class, 'create'], ['auth', 'perm:users.create']);
$router->post('/admin/users', [UserController::class, 'store'], ['auth', 'perm:users.create']);
$router->get('/admin/users/{id}', [UserController::class, 'show'], ['auth', 'perm:users.view']);
$router->get('/admin/users/{id}/edit', [UserController::class, 'edit'], ['auth', 'perm:users.edit']);
$router->post('/admin/users/{id}', [UserController::class, 'update'], ['auth', 'perm:users.edit']);
$router->post('/admin/users/{id}/status', [UserController::class, 'status'], ['auth', 'perm:users.suspend']);
$router->post('/admin/users/{id}/reset-password', [UserController::class, 'resetPassword'], ['auth', 'perm:users.suspend']);

$router->get('/admin/roles', [RoleController::class, 'index'], ['auth', 'perm:roles.view']);
$router->get('/admin/roles/{id}', [RoleController::class, 'edit'], ['auth', 'perm:roles.view']);
$router->post('/admin/roles/{id}', [RoleController::class, 'update'], ['auth', 'perm:roles.manage']);

$router->get('/admin/audit', [AuditController::class, 'index'], ['auth', 'perm:audit.view']);
