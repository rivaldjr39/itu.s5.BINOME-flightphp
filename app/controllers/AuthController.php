<?php

namespace app\controllers;

use app\models\AuthModel;
use Flight;
use PDOException;

class AuthController
{
    private $db;
    private $authModel;
    private $appUrl;
    private $mailFrom;

    public function __construct($db, string $appUrl, string $mailFrom)
    {
        $this->db = $db;
        $this->authModel = new AuthModel($db);
        $this->appUrl = $appUrl;
        $this->mailFrom = $mailFrom;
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
        } else {
            $loginResult = $this->authModel->login($email, $password);
            if ($loginResult === null) {
                $errors['general'] = 'Adresse e-mail ou mot de passe incorrect.';
            } elseif ($loginResult['status'] === 'email_unverified') {
                $errors['general'] = 'Vérifiez votre adresse e-mail avant de vous connecter. Vous pouvez renvoyer le lien ci-dessous.';
            }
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

        if (!$errors && !$this->hasMailConfiguration()) {
            $errors['general'] = 'Le service de vérification par e-mail n’est pas configuré.';
        }

        if (!$errors) {
            try {
                $this->db->beginTransaction();
                $account = $this->authModel->register($values['username'], $password, $values['email']);
                if (!$this->sendVerificationEmail($account['email'], $account['verification_token'])) {
                    $this->db->rollBack();
                    $errors['general'] = 'Le courriel de vérification n’a pas pu être envoyé. Aucun compte n’a été créé.';
                } else {
                    $this->db->commit();
                }
            } catch (PDOException $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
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

        Flight::redirect('/login?message=' . urlencode('Compte créé. Un lien de vérification vous a été envoyé par e-mail.'));
    }

    public function verifyEmail(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $message = $this->authModel->verifyEmail($token)
            ? 'Adresse e-mail vérifiée. Vous pouvez vous connecter.'
            : 'Ce lien de vérification est invalide ou a expiré.';

        Flight::redirect('/login?message=' . urlencode($message));
    }

    public function resendVerification(): void
    {
        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            Flight::halt(403, 'Requête non valide.');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && $this->hasMailConfiguration()) {
            try {
                $this->db->beginTransaction();
                $token = $this->authModel->renewVerificationToken($email);
                if ($token !== null && !$this->sendVerificationEmail($email, $token)) {
                    $this->db->rollBack();
                    error_log('Unable to send an email verification link.');
                } else {
                    $this->db->commit();
                }
            } catch (PDOException $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log('Unable to process an email verification resend.');
            }
        } elseif (!$this->hasMailConfiguration()) {
            error_log('Email verification is not configured; resend request was not processed.');
        }

        Flight::redirect('/login?message=' . urlencode(
            'Si cette adresse correspond à un compte non vérifié, un nouveau lien de vérification sera envoyé.'
        ));
    }

    public function logout(): void
    {
        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            Flight::halt(403, 'Requête non valide.');
        }

        $this->authModel->logout();
        Flight::redirect('/login?message=' . urlencode('Vous êtes déconnecté.'));
    }

    private function sendVerificationEmail(string $email, string $token): bool
    {
        if (!$this->hasMailConfiguration()) {
            return false;
        }

        $verificationUrl = rtrim($this->appUrl, '/')
            . '/verify-email?token=' . rawurlencode($token);
        $message = "Bonjour,\n\n"
            . "Pour vérifier votre adresse e-mail, ouvrez ce lien (valable 24 heures) :\n"
            . $verificationUrl . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette inscription, ignorez ce message.";
        $headers = "From: T411 <{$this->mailFrom}>\r\n"
            . "Content-Type: text/plain; charset=UTF-8";

        return mail($email, 'Vérifiez votre adresse e-mail', $message, $headers);
    }

    private function hasMailConfiguration(): bool
    {
        $urlParts = parse_url($this->appUrl);

        return filter_var($this->appUrl, FILTER_VALIDATE_URL) !== false
            && isset($urlParts['scheme'], $urlParts['host'])
            && in_array($urlParts['scheme'], ['http', 'https'], true)
            && !isset($urlParts['query'])
            && !isset($urlParts['fragment'])
            && filter_var($this->mailFrom, FILTER_VALIDATE_EMAIL) !== false;
    }
}
