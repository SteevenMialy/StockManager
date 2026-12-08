<?php

namespace app\controllers;

use flight\Engine;
use flight\net\Router;

class AuthController
{
	public function __construct(protected Engine $app, protected Router $router) {}

	public function login()
	{
		$session = $this->app->session();
		if ($session->has('user')) {
			$this->router->redirect('/');
		}
		$error = null;
		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$email    = trim($_POST['email'] ?? '');
			$password = $_POST['password'] ?? '';
			$stmt = $this->app->db()->prepare('SELECT * FROM utilisateur WHERE email = ?');
			$stmt->execute([$email]);
			$user = $stmt->fetch();
			if ($user && password_verify($password, $user['password_hash'])) {
				$session->regenerateId(true);
				$session->set('user', [
					'id_utilisateur' => (int) $user['id_utilisateur'],
					'nom' => $user['nom'],
					'email' => $user['email'],
					'role' => $user['role'],
				]);
				$this->router->redirect('/');
			} else {
				$error = 'Identifiants incorrects.';
			}
		}
		stock_render($this->app, 'auth/login', [
			'title' => 'Connexion',
			'active' => '/login',
			'error' => $error,
			'user' => null,
		]);
	}

	public function logout()
	{
		$session = $this->app->session();
		$session->destroy();
		$this->app->session()->set('flash_success', 'Vous avez été déconnecté.');
		$this->router->redirect('/login');
	}
}
