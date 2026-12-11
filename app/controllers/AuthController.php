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
            $this->authModel->recordFailedLogin();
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

    public function showForgotPassword(): void
    {
        Flight::render('auth/forgot-password', [
            'email' => '',
            'csrf' => AuthModel::csrfToken(),
            'cspNonce' => Flight::get('csp_nonce'),
            'message' => '',
            'error' => '',
        ]);
    }

    public function requestPasswordReset(): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $message = '';
        $error = '';

        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            $error = 'Votre formulaire a expiré. Veuillez réessayer.';
        } else {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $token = $this->authModel->createPasswordResetToken($email);
                if ($token !== null) {
                    $this->writePasswordResetLog($token);
                }
            }

            $email = '';
            $message = 'Si cette adresse correspond à un compte, un lien de réinitialisation va être envoyé.';
        }

        Flight::render('auth/forgot-password', [
            'email' => $email,
            'csrf' => AuthModel::csrfToken(),
            'cspNonce' => Flight::get('csp_nonce'),
            'message' => $message,
            'error' => $error,
        ]);
    }

    public function showResetPassword(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $valid = $this->authModel->isPasswordResetTokenValid($token);

        Flight::render('auth/reset-password', [
            'token' => $token,
            'valid' => $valid,
            'error' => $valid ? '' : 'Ce lien est invalide ou a expiré. Demandez un nouveau lien.',
            'csrf' => AuthModel::csrfToken(),
            'cspNonce' => Flight::get('csp_nonce'),
        ]);
    }

    public function resetPassword(): void
    {
        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            $errors[] = 'Votre formulaire a expiré. Veuillez réessayer.';
        } elseif (!$this->authModel->isPasswordResetTokenValid($token)) {
            $errors[] = 'Ce lien est invalide ou a expiré. Demandez un nouveau lien.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($password !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        if (!$errors && !$this->authModel->resetPassword($token, $password)) {
            $errors[] = 'Ce lien est invalide ou a expiré. Demandez un nouveau lien.';
        }

        if ($errors) {
            Flight::render('auth/reset-password', [
                'token' => $token,
                'valid' => $this->authModel->isPasswordResetTokenValid($token),
                'error' => implode(' ', $errors),
                'csrf' => AuthModel::csrfToken(),
                'cspNonce' => Flight::get('csp_nonce'),
            ]);
            return;
        }

        Flight::redirect('/login?message=' . urlencode('Mot de passe modifié. Vous pouvez maintenant vous connecter.'));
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

    private function writePasswordResetLog(string $token): void
    {
        $directory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage';
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the password reset log directory.');
        }

        $entry = sprintf(
            "[%s] /reset-password?token=%s\n",
            gmdate('Y-m-d H:i:s'),
            rawurlencode($token)
        );
        if (file_put_contents($directory . DIRECTORY_SEPARATOR . 'password-reset.log', $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new \RuntimeException('Unable to write the password reset log.');
        }
    }
}
