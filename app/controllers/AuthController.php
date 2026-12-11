<?php

namespace app\controllers;

use app\models\AuthModel;
use app\utils\EmailVerificationMailer;
use Flight;
use PDOException;

class AuthController
{
    private $db;
    private $authModel;
    private $emailMailer;

    public function __construct($db, EmailVerificationMailer $emailMailer)
    {
        $this->db = $db;
        $this->authModel = new AuthModel($db);
        $this->emailMailer = $emailMailer;
    }

    public function showLogin(): void
    {
        AuthModel::startSession();
        $verificationLink = $_SESSION['_email_verification_preview_link'] ?? null;
        unset($_SESSION['_email_verification_preview_link']);

        Flight::render('auth/login', [
            'errors' => [],
            'email' => '',
            'verificationLink' => $verificationLink,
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

        if (!$errors && !$this->emailMailer->isConfigured()) {
            $errors['general'] = 'Le service de vérification par e-mail n’est pas configuré.';
        }

        if (!$errors) {
            try {
                $this->db->beginTransaction();
                $account = $this->authModel->register($values['username'], $password, $values['email']);
                $previewLinkEnabled = $this->emailMailer->previewLinkEnabled();
                $emailSent = $previewLinkEnabled
                    || $this->emailMailer->send($account['email'], $account['verification_token']);
                if (!$emailSent) {
                    $this->db->rollBack();
                    $errors['general'] = 'Le courriel de vérification n’a pas pu être envoyé. Aucun compte n’a été créé.';
                } else {
                    $this->db->commit();
                    if ($previewLinkEnabled) {
                        $this->storePreviewLink($account['verification_token']);
                    }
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

        $message = $this->emailMailer->previewLinkEnabled()
            ? 'Compte créé. Utilisez le lien de vérification affiché ci-dessous.'
            : 'Compte créé. Un lien de vérification vous a été envoyé par e-mail.';
        Flight::redirect('/login?message=' . urlencode($message));
    }

    public function verifyEmail(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $verification = $this->authModel->verifyEmail($token);
        if ($verification['status'] === 'verified') {
            AuthModel::syncProfile(
                $verification['id'],
                $verification['username'],
                $verification['email']
            );
            $message = 'Adresse e-mail vérifiée. Vous pouvez vous connecter.';
        } elseif ($verification['status'] === 'email_conflict') {
            $message = 'Cette adresse est déjà utilisée par un autre compte. Choisissez une autre adresse dans votre profil.';
        } else {
            $message = 'Ce lien de vérification est invalide ou a expiré.';
        }

        Flight::redirect('/login?message=' . urlencode($message));
    }

    public function resendVerification(): void
    {
        if (!AuthModel::validCsrfToken($_POST['_csrf'] ?? null)) {
            Flight::halt(403, 'Requête non valide.');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && $this->emailMailer->isConfigured()) {
            try {
                $this->db->beginTransaction();
                $token = $this->authModel->renewVerificationToken($email);
                $previewLinkEnabled = $this->emailMailer->previewLinkEnabled();
                $emailSent = $token !== null && (
                    $previewLinkEnabled || $this->emailMailer->send($email, $token)
                );
                if ($token !== null && !$emailSent) {
                    $this->db->rollBack();
                    error_log('Unable to send an email verification link.');
                } else {
                    $this->db->commit();
                    if ($token !== null && $previewLinkEnabled) {
                        $this->storePreviewLink($token);
                    }
                }
            } catch (PDOException $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log('Unable to process an email verification resend.');
            }
        } elseif (!$this->emailMailer->isConfigured()) {
            error_log('Email verification is not configured; resend request was not processed.');
        }

        Flight::redirect('/login?message=' . urlencode(
            'Si cette adresse correspond à un compte non vérifié, un nouveau lien de vérification sera envoyé.'
        ));
    }

    private function storePreviewLink(string $token): void
    {
        AuthModel::startSession();
        $_SESSION['_email_verification_preview_link'] = $this->emailMailer->verificationUrl($token);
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
