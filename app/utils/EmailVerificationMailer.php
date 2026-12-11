<?php

namespace app\utils;

class EmailVerificationMailer
{
    private $appUrl;
    private $mailFrom;
    private $showPreviewLink;

    public function __construct(string $appUrl, string $mailFrom, bool $showPreviewLink = false)
    {
        $this->appUrl = $appUrl;
        $this->mailFrom = $mailFrom;
        $this->showPreviewLink = $showPreviewLink;
    }

    public function isConfigured(): bool
    {
        $urlParts = parse_url($this->appUrl);

        return filter_var($this->appUrl, FILTER_VALIDATE_URL) !== false
            && isset($urlParts['scheme'], $urlParts['host'])
            && in_array($urlParts['scheme'], ['http', 'https'], true)
            && !isset($urlParts['query'])
            && !isset($urlParts['fragment'])
            && filter_var($this->mailFrom, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function send(string $email, string $token): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }

        $verificationUrl = $this->verificationUrl($token);
        $message = "Bonjour,\n\n"
            . "Pour vérifier votre adresse e-mail, ouvrez ce lien (valable 24 heures) :\n"
            . $verificationUrl . "\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.";
        $headers = "From: T411 <{$this->mailFrom}>\r\n"
            . "Content-Type: text/plain; charset=UTF-8";

        return mail($email, 'Vérifiez votre adresse e-mail', $message, $headers);
    }

    public function previewLinkEnabled(): bool
    {
        $urlParts = parse_url($this->appUrl);

        return $this->showPreviewLink
            && isset($urlParts['host'])
            && in_array(strtolower($urlParts['host']), ['localhost', '127.0.0.1', '::1'], true)
            && $this->isConfigured();
    }

    public function verificationUrl(string $token): string
    {
        return rtrim($this->appUrl, '/')
            . '/verify-email?token=' . rawurlencode($token);
    }
}
