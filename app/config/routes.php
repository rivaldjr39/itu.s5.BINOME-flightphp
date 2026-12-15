<?php

use app\controllers\AuthController;
use app\controllers\AuditLogController;
use app\controllers\AdminDashboardController;
use app\controllers\ProfileController;
use app\controllers\TorrentController;
use app\middlewares\AuthenticatedMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\models\AuthModel;
use app\utils\EmailVerificationMailer;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$auditLogController = new AuditLogController(Flight::db());
$emailMailer = new EmailVerificationMailer(
	(string) ($config['app_url'] ?? ''),
	(string) ($config['mail_from'] ?? ''),
	(bool) ($config['email_verification_preview_link'] ?? false)
);
$authController = new AuthController(
	Flight::db(),
	$emailMailer
);
$adminDashboardController = new AdminDashboardController(Flight::db());
$profileController = new ProfileController(Flight::db(), $emailMailer);
$torrentController = new TorrentController(Flight::db());

$router->group('', function(Router $router) use ($authController, $torrentController) {
	$router->get('/login', [$authController, 'showLogin']);
	$router->post('/login', [$authController, 'login']);
	$router->get('/forgot-password', [$authController, 'showForgotPassword']);
	$router->post('/forgot-password', [$authController, 'requestPasswordReset']);
	$router->get('/reset-password', [$authController, 'showResetPassword']);
	$router->post('/reset-password', [$authController, 'resetPassword']);
	$router->get('/register', [$authController, 'showRegister']);
	$router->post('/register', [$authController, 'register']);
	$router->get('/verify-email', [$authController, 'verifyEmail']);
	$router->post('/resend-verification', [$authController, 'resendVerification']);
	$router->post('/logout', [$authController, 'logout']);
}, [ SecurityHeadersMiddleware::class ]);

$router->group('', function(Router $router) use ($torrentController, $profileController, $adminDashboardController, $auditLogController) {
	$router->get('/', [$torrentController, 'index']);
	$router->get('/profile', [$profileController, 'show']);
	$router->post('/profile/update', [$profileController, 'update']);
	$router->get('/admin/dashboard', [$adminDashboardController, 'show']);
	$router->get('/admin/journal', [$auditLogController, 'index']);
	$router->get('/admin/torrents/deleted', [$torrentController, 'deleted']);
	$router->post('/admin/torrents/@id/restore', [$torrentController, 'restore']);
	$router->post('/admin/torrents/@id/permanently-delete', [$torrentController, 'permanentlyDelete']);
	$router->get('/admin/torrents/pending', [$torrentController, 'pending']);
	$router->post('/admin/torrents/@id/moderate', [$torrentController, 'moderate']);
	$router->get('/torrents/@id/download', [$torrentController, 'download']);
	$router->get('/torrents/create', [$torrentController, 'create']);
	$router->post('/torrents', [$torrentController, 'store']);
	$router->get('/torrents/@id/edit', [$torrentController, 'edit']);
	$router->post('/torrents/@id/update', [$torrentController, 'update']);
	$router->post('/torrents/@id/delete', [$torrentController, 'delete']);
	$router->get('/torrents/@id', [$torrentController, 'show']);
}, [SecurityHeadersMiddleware::class, AuthenticatedMiddleware::class]);

$app->map('notFound', function() {
	if (strpos(Flight::request()->url, '/api') === 0) {
		\Reponse::erreur('Route introuvable', 404);
		return;
	}

	Flight::response()->status(404);
	Flight::render('errors/404', [
		'user' => AuthModel::user(),
		'csrf' => AuthModel::csrfToken(),
	]);
});