<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\controllers\CategoryController;
use app\controllers\DashboardController;
use app\controllers\EntreeController;
use app\controllers\FournisseurController;
use app\controllers\MovementController;
use app\controllers\ProduitController;
use app\controllers\ProfileController;
use app\controllers\SortieController;
use app\controllers\StockController;
use app\middlewares\AdminMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

$auth = new AuthController($app);
$fournisseur = new FournisseurController($app, $router);
$produit = new ProduitController($app, $router);
$entree = new EntreeController($app, $router);
$sortie = new SortieController($app, $router);
$stock = new StockController($app, $router);

// Routes publiques.
$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/hello-world/@name', function (string $name): void {
    echo '<h1>Hello world! Oh hey ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '!</h1>';
});

// Routes protégées de l'application.
$router->group('', function (Router $router) use ($app, $auth, $fournisseur, $produit, $entree, $sortie, $stock): void {
    $router->get('/', [DashboardController::class, 'index']);
    $router->get('/dashboard', [DashboardController::class, 'index']);

    $router->post('/logout', [$auth, 'logout']);

    $router->group('/profil', function (Router $router): void {
        $router->get('', [ProfileController::class, 'index']);
        $router->post('', [ProfileController::class, 'update']);
    });

    $router->get('/mouvements', [MovementController::class, 'index']);

    $router->get('/categories', [CategoryController::class, 'index']);
    $router->get('/categories/nouveau', [CategoryController::class, 'create'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories', [CategoryController::class, 'save'])->addMiddleware(AdminMiddleware::class);
    $router->get('/categories/@id:[0-9]+/modifier', [CategoryController::class, 'edit'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories/@id:[0-9]+', [CategoryController::class, 'save'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories/@id:[0-9]+/supprimer', [CategoryController::class, 'delete'])->addMiddleware(AdminMiddleware::class);

    $router->get('/admin', function () use ($app): void {
        $app->render('welcome', [
            'pageTitle' => 'Administration',
            'breadcrumb' => 'Administration',
            'message' => 'Zone administrateur.',
        ]);
    })->addMiddleware(AdminMiddleware::class);

    $router->group('/api', function (Router $router): void {
        $router->get('/users', [ApiExampleController::class, 'getUsers']);
        $router->get('/users/@id:[0-9]+', [ApiExampleController::class, 'getUser']);
        $router->post('/users/@id:[0-9]+', [ApiExampleController::class, 'updateUser']);
    });

    // Gestion des fournisseurs, produits et mouvements de stock.
    $router->get('/fournisseurs', [$fournisseur, 'index']);
    $router->get('/fournisseurs/ajouter', [$fournisseur, 'form']);
    $router->post('/fournisseurs/ajouter', [$fournisseur, 'form']);
    $router->get('/fournisseurs/@id:[0-9]+', [$fournisseur, 'detail']);
    $router->get('/fournisseurs/@id:[0-9]+/modifier', [$fournisseur, 'form']);
    $router->post('/fournisseurs/@id:[0-9]+/modifier', [$fournisseur, 'form']);
    $router->post('/fournisseurs/@id:[0-9]+/supprimer', [$fournisseur, 'delete']);

    $router->get('/produits', [$produit, 'index']);
    $router->get('/produits/ajouter', [$produit, 'form']);
    $router->post('/produits/ajouter', [$produit, 'form']);
    $router->get('/produits/@id:[0-9]+', [$produit, 'detail']);
    $router->get('/produits/@id:[0-9]+/modifier', [$produit, 'form']);
    $router->post('/produits/@id:[0-9]+/modifier', [$produit, 'form']);
    $router->post('/produits/@id:[0-9]+/supprimer', [$produit, 'delete']);

    $router->get('/entrees', [$entree, 'index']);
    $router->get('/entrees/ajouter', [$entree, 'form']);
    $router->post('/entrees/ajouter', [$entree, 'form']);
    $router->get('/sorties', [$sortie, 'form']);
    $router->post('/sorties', [$sortie, 'form']);
    $router->get('/sorties/ajouter', [$sortie, 'form']);
    $router->get('/stock', [$stock, 'index']);
}, [AuthMiddleware::class], [SecurityHeadersMiddleware::class]);

$app->map('flight.notFoundHandler', function () use ($app): void {
    $app->response()->status(404);
    $app->render('errors/404', ['pageTitle' => 'Page introuvable']);
});
