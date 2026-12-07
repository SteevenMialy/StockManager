<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\controllers\EntreeController;
use app\controllers\FournisseurController;
use app\controllers\ProduitController;
use app\controllers\SortieController;
use app\controllers\StockController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

$auth = new AuthController($app, $router);
$fournisseur = new FournisseurController($app, $router);
$produit = new ProduitController($app, $router);
$entree = new EntreeController($app, $router);
$sortie = new SortieController($app, $router);
$stock = new StockController($app, $router);

// --- Routes publiques (auth) ---
$router->get('/login', [$auth, 'login']);
$router->post('/login', [$auth, 'login']);
$router->get('/logout', [$auth, 'logout']);

// --- Tableau de bord (protégé) ---
$router->get('/', function() use ($app) {
	$session = $app->session();
	if (!$session->has('user')) {
		$app->redirect('/login', 302, true);
	}
	stock_render($app, 'dashboard', [
		'title' => 'Tableau de bord',
		'active' => '/',
		'user' => $session->get('user'),
	]);
});

// --- Groupe protégé (session requise) ---
$router->group('', function(Router $router) use ($app) {

	// Exemple API existant
	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});

	// --- Houssena : Fournisseurs ---
	$router->get('/fournisseurs', [$fournisseur, 'index']);
	$router->get('/fournisseurs/ajouter', [$fournisseur, 'form']);
	$router->post('/fournisseurs/ajouter', [$fournisseur, 'form']);
	$router->get('/fournisseurs/@id:[0-9]+', [$fournisseur, 'detail']);
	$router->get('/fournisseurs/@id:[0-9]+/modifier', [$fournisseur, 'form']);
	$router->post('/fournisseurs/@id:[0-9]+/modifier', [$fournisseur, 'form']);
	$router->post('/fournisseurs/@id:[0-9]+/supprimer', [$fournisseur, 'delete']);

	// --- Houssena : Produits ---
	$router->get('/produits', [$produit, 'index']);
	$router->get('/produits/ajouter', [$produit, 'form']);
	$router->post('/produits/ajouter', [$produit, 'form']);
	$router->get('/produits/@id:[0-9]+', [$produit, 'detail']);
	$router->get('/produits/@id:[0-9]+/modifier', [$produit, 'form']);
	$router->post('/produits/@id:[0-9]+/modifier', [$produit, 'form']);
	$router->post('/produits/@id:[0-9]+/supprimer', [$produit, 'delete']);

	// --- Houssena : Entrées de stock ---
	$router->get('/entrees', [$entree, 'index']);
	$router->get('/entrees/ajouter', [$entree, 'form']);
	$router->post('/entrees/ajouter', [$entree, 'form']);

	// --- Houssena : Sorties de stock ---
	$router->get('/sorties', [$sortie, 'form']);
	$router->post('/sorties', [$sortie, 'form']);
	$router->get('/sorties/ajouter', [$sortie, 'form']);

	// --- Houssena : État du stock ---
	$router->get('/stock', [$stock, 'index']);

	// --- Houssena : Entrées de stock ---
	$router->get('/entrees', function() use ($app) {
		stock_render($app, 'entrees/index', [
			'title' => 'Entrées de stock',
			'active' => '/entrees',
		]);
	});

	// --- Houssena : Sorties de stock ---
	$router->get('/sorties', function() use ($app) {
		stock_render($app, 'sorties/index', [
			'title' => 'Sorties de stock',
			'active' => '/sorties',
		]);
	});

	// --- Houssena : État du stock ---
	$router->get('/stock', function() use ($app) {
		stock_render($app, 'stock/index', [
			'title' => 'État du stock',
			'active' => '/stock',
		]);
	});

}, [ AuthMiddleware::class ], [ SecurityHeadersMiddleware::class ]);

// --- Groupe public avec en-têtes de sécurité uniquement ---
$router->group('', function(Router $router) {
	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});
}, [ SecurityHeadersMiddleware::class ]);

// --- Page 404 : gérée par le gestionnaire flight.notFoundHandler ci-dessous ---
$app->map('flight.notFoundHandler', function() use ($app) {
	stock_render($app, '404', [
		'title' => 'Page introuvable',
		'active' => '',
	]);
});
