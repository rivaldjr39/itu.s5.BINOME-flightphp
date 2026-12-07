<?php

namespace app\controllers;

use app\models\AuthModel;
use Flight;
use PDOException;

class AuthController
{
    private $authModel;

    public function __construct($db)
    {
        $this->authModel = new AuthModel($db);
    }

    public function showLogin(): void
    {
        Flight::render('auth/login', [
            'errors' => [],
            'email' => '',
            'csrf' => AuthModel::csrfToken(),
            'cspNonce' => Flight::get('csp_nonce'),
        ]);
    }

    public function login(): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            $errors['general'] = 'Votre formulaire a expiré. Veuillez réessayer.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $errors['general'] = 'Adresse e-mail ou mot de passe incorrect.';
        } elseif ($this->authModel->login($email, $password) === null) {
            $errors['general'] = 'Adresse e-mail ou mot de passe incorrect.';
        }

        if ($errors) {
            Flight::render('auth/login', [
                'errors' => $errors,
                'email' => $email,
                'csrf' => AuthModel::csrfToken(),
                'cspNonce' => Flight::get('csp_nonce'),
            ]);
            return;
        }

        Flight::redirect('/');
    }

    public function showRegister(): void
    {
        Flight::render('auth/register', [
            'errors' => [],
            'values' => ['username' => '', 'email' => ''],
            'csrf' => AuthModel::csrfToken(),
            'cspNonce' => Flight::get('csp_nonce'),
        ]);
    }

    public function register(): void
    {
        $values = [
            'username' => trim((string) ($_POST['username'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            $errors['general'] = 'Votre formulaire a expiré. Veuillez réessayer.';
        }
        if (strlen($values['username']) < 3 || strlen($values['username']) > 50) {
            $errors['username'] = 'Le nom d’utilisateur doit contenir entre 3 et 50 caractères.';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if (!$errors) {
            try {
                $this->authModel->register($values['username'], $password, $values['email']);
            } catch (PDOException $exception) {
                $errors['general'] = 'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé(e).';
            }
        }

        if ($errors) {
            Flight::render('auth/register', [
                'errors' => $errors,
                'values' => $values,
                'csrf' => AuthModel::csrfToken(),
                'cspNonce' => Flight::get('csp_nonce'),
            ]);
            return;
        }

        Flight::redirect('/login?message=' . urlencode('Compte créé. Vous pouvez maintenant vous connecter.'));
    }

    public function logout(): void
    {
        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            Flight::halt(403, 'Requête non valide.');
        }

        $this->authModel->logout();
        Flight::redirect('/login?message=' . urlencode('Vous êtes déconnecté.'));
    }
}
