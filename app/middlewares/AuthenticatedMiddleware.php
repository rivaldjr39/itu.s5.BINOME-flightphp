<?php

namespace app\middlewares;

use app\models\AuthModel;
use Flight;
use flight\Engine;

class AuthenticatedMiddleware
{
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $user = AuthModel::user();
        if ($user === null) {
            $this->app->redirect('/login?message=' . urlencode('Connectez-vous pour continuer.'));
            $this->app->stop();
        }

        $statement = Flight::db()->prepare(
            'SELECT email_verified_at FROM users WHERE id = ?'
        );
        $statement->execute([(int) $user['id']]);
        $emailVerifiedAt = $statement->fetchColumn();
        if ($emailVerifiedAt === false || $emailVerifiedAt === null) {
            $this->app->redirect('/login?message=' . urlencode(
                'Vérifiez votre adresse e-mail avant d’accéder à votre compte.'
            ));
            $this->app->stop();
        }
    }
}
