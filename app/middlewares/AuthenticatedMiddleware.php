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
        if (AuthModel::user() === null) {
            $this->app->redirect('/login?message=' . urlencode('Connectez-vous pour continuer.'));
            $this->app->stop();
        }
    }
}
