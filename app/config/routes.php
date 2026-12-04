<?php

use app\controllers\ApiExampleController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use Flight;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$LivraisonController = new \app\controllers\LivraisonController(Flight::db());
	$router->get('/', [$LivraisonController , 'LivraisonDetail']);
	$router->get('/Livraison', [$LivraisonController , 'createLivraison']);
	$router->get('/ChiffreAffaire', [$LivraisonController , 'chiffreAffaire']);

	Flight::route('GET /livraisons/create', function () {
    	$controller = new  \app\controllers\LivraisonController(Flight::db());
    	$controller->create();
	});

	/* Enregistrement de la livraison */
	Flight::route('POST /livraisons/store', function () {
	    $controller = new  \app\controllers\LivraisonController(Flight::db());
	    $controller->store();
	});

	$beneficeController = new \app\controllers\BeneficeController();
	$router->get('/benefice', [$beneficeController, 'getBeneficeJournalier']);
	
}, [ SecurityHeadersMiddleware::class ]);