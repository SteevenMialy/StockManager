<?php

use app\controllers\AdminController;
use app\controllers\api\v1\ProduitControllerV1;
use app\controllers\api\v2\ProduitControllerV2;
use app\controllers\AuthController;
use app\controllers\CategoryController;
use app\controllers\DashboardController;
use app\controllers\EmailVerificationController;
use app\controllers\EntreeController;
use app\controllers\FournisseurController;
use app\controllers\MovementController;
use app\controllers\OrderManagementController;
use app\controllers\PasswordResetController;
use app\controllers\ProduitController;
use app\controllers\ProfileController;
use app\controllers\SortieController;
use app\controllers\StoreController;
use app\controllers\StockController;
use app\middlewares\AdminMiddleware;
use app\middlewares\DeprecationMiddleware;
use app\middlewares\AuthMiddleware;
use app\middlewares\ManagerMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\VerifiedEmailMiddleware;
use app\utils\Reponse;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

$auth = new AuthController($app);
$passwordReset = new PasswordResetController($app);
$fournisseur = new FournisseurController($app);
$produit = new ProduitController($app);
$entree = new EntreeController($app);
$sortie = new SortieController($app);
$stock = new StockController($app);

// Routes publiques.
$router->get('/login', [$auth, 'showLogin']);
$router->post('/login', [$auth, 'login']);
$router->get('/inscription', [$auth, 'showRegistration']);
$router->post('/inscription', [$auth, 'register']);
$router->get('/mot-de-passe-oublie', [$passwordReset, 'showRequestForm']);
$router->post('/mot-de-passe-oublie', [$passwordReset, 'sendResetLink']);
$router->get('/reinitialiser/@token:[a-f0-9]{64}', [$passwordReset, 'showResetForm']);
$router->post('/reinitialiser/@token:[a-f0-9]{64}', [$passwordReset, 'resetPassword']);
$router->get('/verifier-email/@token:[a-f0-9]{64}', [EmailVerificationController::class, 'verify']);
$router->get('/boutique', [StoreController::class, 'index']);
$router->post('/boutique/panier', [StoreController::class, 'updateCart']);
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
        $router->post('/email', [ProfileController::class, 'changeEmail']);
        $router->post('/email/annuler', [ProfileController::class, 'cancelEmailChange']);
        $router->post('/preferences', [ProfileController::class, 'savePreferences']);
    });
    $router->post('/verifier-email/renvoyer', [EmailVerificationController::class, 'resend']);

    $router->get('/mouvements', [MovementController::class, 'index']);

    $router->get('/categories', [CategoryController::class, 'index']);
    $router->get('/categories/nouveau', [CategoryController::class, 'create'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories', [CategoryController::class, 'save'])->addMiddleware(AdminMiddleware::class);
    $router->get('/categories/@id:[0-9]+/modifier', [CategoryController::class, 'edit'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories/@id:[0-9]+', [CategoryController::class, 'save'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories/@id:[0-9]+/supprimer', [CategoryController::class, 'delete'])->addMiddleware(AdminMiddleware::class);
    $router->post('/categories/@id:[0-9]+/supprimer-definitivement', [CategoryController::class, 'permanentDelete'])->addMiddleware(AdminMiddleware::class);

    $router->get('/admin', [AdminController::class, 'index'])->addMiddleware(AdminMiddleware::class);
    $router->post('/admin/users/@id:[0-9]+/role', [AdminController::class, 'updateRole'])->addMiddleware(AdminMiddleware::class);
    $router->get('/admin/journal', [AdminController::class, 'journal'])->addMiddleware(AdminMiddleware::class);
    $router->get('/admin/corbeille', [AdminController::class, 'trash'])->addMiddleware(AdminMiddleware::class);
    $router->post('/admin/corbeille/@type/@id:[0-9]+/restaurer', [AdminController::class, 'restore'])->addMiddleware(AdminMiddleware::class);
    $router->post('/admin/corbeille/@type/@id:[0-9]+/supprimer-definitivement', [AdminController::class, 'permanentDelete'])->addMiddleware(AdminMiddleware::class);

    $router->get('/boutique/commander', [StoreController::class, 'checkout']);
    $router->post('/boutique/commander', [StoreController::class, 'placeOrder']);
    $router->get('/mes-commandes', [StoreController::class, 'myOrders']);
    $router->get('/mes-commandes/@id:[0-9]+', [StoreController::class, 'showOrder']);
    $router->post('/mes-commandes/@id:[0-9]+/annuler', [StoreController::class, 'cancelOrder']);

    $router->get('/commandes', [OrderManagementController::class, 'index'])->addMiddleware(ManagerMiddleware::class);
    $router->get('/commandes/@id:[0-9]+', [OrderManagementController::class, 'show'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/commandes/@id:[0-9]+/statut', [OrderManagementController::class, 'updateStatus'])->addMiddleware(ManagerMiddleware::class);

    // API REST v1 : même modèle que les pages web, sortie JSON.
    // Écritures réservées aux mêmes rôles que le web (gestionnaire+, suppression admin).
    $router->group('/api/v1', function (Router $router) use ($app): void {
        $produitsV1 = new ProduitControllerV1($app);

        $router->get('/produits', [$produitsV1, 'lister']);
        $router->post('/produits', [$produitsV1, 'creer'])->addMiddleware(ManagerMiddleware::class);
        $router->get('/produits/@id:[0-9]+', [$produitsV1, 'lire']);
        $router->put('/produits/@id:[0-9]+', [$produitsV1, 'modifier'])->addMiddleware(ManagerMiddleware::class);
        $router->delete('/produits/@id:[0-9]+', [$produitsV1, 'supprimer'])->addMiddleware(AdminMiddleware::class);
    });

    // API REST v2 : même modèle, format de sortie différent (voir ProduitPresenterV2).
    $router->group('/api/v2', function (Router $router) use ($app): void {
        $produitsV2 = new ProduitControllerV2($app);

        $router->get('/produits', [$produitsV2, 'lister']);
        $router->post('/produits', [$produitsV2, 'creer'])->addMiddleware(ManagerMiddleware::class);
        $router->get('/produits/@id:[0-9]+', [$produitsV2, 'lire']);
        $router->put('/produits/@id:[0-9]+', [$produitsV2, 'modifier'])->addMiddleware(ManagerMiddleware::class);
        $router->delete('/produits/@id:[0-9]+', [$produitsV2, 'supprimer'])->addMiddleware(AdminMiddleware::class);
    });

    // Gestion des fournisseurs, produits et mouvements de stock.
    $router->get('/fournisseurs', [$fournisseur, 'index']);
    $router->get('/fournisseurs/ajouter', [$fournisseur, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/fournisseurs/ajouter', [$fournisseur, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->get('/fournisseurs/@id:[0-9]+', [$fournisseur, 'detail']);
    $router->get('/fournisseurs/@id:[0-9]+/modifier', [$fournisseur, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/fournisseurs/@id:[0-9]+/modifier', [$fournisseur, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/fournisseurs/@id:[0-9]+/supprimer', [$fournisseur, 'delete'])->addMiddleware(AdminMiddleware::class);
    $router->post('/fournisseurs/@id:[0-9]+/supprimer-definitivement', [$fournisseur, 'permanentDelete'])->addMiddleware(AdminMiddleware::class);

    $router->get('/produits', [$produit, 'index']);
    $router->get('/produits/ajouter', [$produit, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/produits/ajouter', [$produit, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->get('/produits/@id:[0-9]+', [$produit, 'detail']);
    $router->get('/produits/@id:[0-9]+/modifier', [$produit, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/produits/@id:[0-9]+/modifier', [$produit, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/produits/@id:[0-9]+/supprimer', [$produit, 'delete'])->addMiddleware(AdminMiddleware::class);
    $router->post('/produits/@id:[0-9]+/supprimer-definitivement', [$produit, 'permanentDelete'])->addMiddleware(AdminMiddleware::class);

    $router->get('/entrees', [$entree, 'index'])->addMiddleware(ManagerMiddleware::class);
    $router->get('/entrees/ajouter', [$entree, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->post('/entrees/ajouter', [$entree, 'form'])->addMiddleware(ManagerMiddleware::class);
    $router->get('/sorties', [$sortie, 'form']);
    $router->post('/sorties', [$sortie, 'form']);
    $router->get('/sorties/ajouter', [$sortie, 'form']);
    $router->get('/stock', [$stock, 'index']);
}, [AuthMiddleware::class, VerifiedEmailMiddleware::class], [SecurityHeadersMiddleware::class]);

$app->map('notFound', function () use ($app): void {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($path === '/api/v2' || strpos($path, '/api/v2/') === 0) {
        Reponse::erreurStructuree('NOT_FOUND', 'Route introuvable', 404);
        return;
    }
    if ($path === '/api' || strpos($path, '/api/') === 0) {
        Reponse::erreur('Route introuvable', 404);
        return;
    }
    // Le rendu echo directement sa sortie : hors exécution de route, Flight
    // n'active pas sa temporisation, l'en-tête 404 doit donc être posé après
    // capture du HTML et écriture dans le corps de la réponse.
    ob_start();
    $app->render('errors/404', ['pageTitle' => 'Page introuvable']);
    $app->response()->clearBody()->status(404)->write((string) ob_get_clean());
});

$app->map('methodNotFound', function ($route) use ($app): void {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $app->response()->setHeader('Allow', implode(', ', $route->methods));
    if ($path === '/api/v2' || strpos($path, '/api/v2/') === 0) {
        Reponse::erreurStructuree('METHOD_NOT_ALLOWED', 'Méthode non autorisée', 405);
        return;
    }
    if ($path === '/api' || strpos($path, '/api/') === 0) {
        Reponse::erreur('Méthode non autorisée', 405);
        return;
    }
    $app->halt(405, 'Method Not Allowed. Allowed Methods are: ' . implode(', ', $route->methods));
});
