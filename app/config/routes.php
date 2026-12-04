<?php

use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use \app\controllers\TorrentController;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {
	$torrentController = new TorrentController(Flight::db());
	$router->get('/', [$torrentController, 'index']);
	$router->get('/torrents/create', [$torrentController, 'create']);
	$router->post('/torrents', [$torrentController, 'store']);
	$router->get('/torrents/@id', [$torrentController, 'show']);
	$router->get('/torrents/@id/edit', [$torrentController, 'edit']);
	$router->post('/torrents/@id/update', [$torrentController, 'update']);
	$router->post('/torrents/@id/delete', [$torrentController, 'delete']);
}, [ SecurityHeadersMiddleware::class ]);