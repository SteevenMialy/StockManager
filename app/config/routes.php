<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\controllers\CategoryController;
use app\controllers\DashboardController;
use app\controllers\ProfileController;
use app\controllers\MovementController;
use app\middlewares\AdminMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', [ DashboardController::class, 'index' ])->addMiddleware(AuthMiddleware::class);

	$router->get('/login', [ AuthController::class, 'showLogin' ]);
	$router->post('/login', [ AuthController::class, 'login' ]);
	$router->post('/logout', [ AuthController::class, 'logout' ]);

	$router->get('/dashboard', [ DashboardController::class, 'index' ])->addMiddleware(AuthMiddleware::class);
	$router->group('/profil', function(Router $router) {
		$router->get('', [ ProfileController::class, 'index' ]);
		$router->post('', [ ProfileController::class, 'update' ]);
	}, [ AuthMiddleware::class ]);
	$router->get('/mouvements', [ MovementController::class, 'index' ])->addMiddleware(AuthMiddleware::class);

	$router->group('/categories', function(Router $router) {
		$router->get('', [ CategoryController::class, 'index' ]);
	}, [ AuthMiddleware::class ]);

	$router->group('/categories', function(Router $router) {
		$router->get('/nouveau', [ CategoryController::class, 'create' ]);
		$router->post('', [ CategoryController::class, 'save' ]);
		$router->get('/@id:[0-9]/modifier', [ CategoryController::class, 'edit' ]);
		$router->post('/@id:[0-9]', [ CategoryController::class, 'save' ]);
		$router->post('/@id:[0-9]/supprimer', [ CategoryController::class, 'delete' ]);
	}, [ AdminMiddleware::class ]);

	$router->group('/admin', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			$app->render('welcome', [
				'pageTitle' => 'Administration',
				'breadcrumb' => 'Administration',
				'message' => 'Zone administrateur.',
			]);
		});
	}, [ AdminMiddleware::class ]);

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	}, [ AuthMiddleware::class ]);

	$router->map('*', function() use ($app) {
		$app->response()->status(404);
		$app->render('errors/404', [ 'pageTitle' => 'Page introuvable' ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);
