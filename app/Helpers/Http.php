<?php
declare(strict_types=1);

namespace App\Helpers;

/** Petites fonctions liées à la requête et à la réponse HTTP. */
final class Http
{
    private static ?string $nonce = null;

    /** Dossier public vu du navigateur : '' (hôte virtuel) ou '/resultats-scolaires/public'. */
    public static function basePath(): string
    {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        return ($dir === '/' || $dir === '.' || $dir === '') ? '' : rtrim($dir, '/');
    }

    public static function isHttps(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        return ($https !== '' && strtolower((string) $https) !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    /**
     * Adresse IP du client. On utilise uniquement REMOTE_ADDR : les en-têtes
     * X-Forwarded-For peuvent être falsifiés par n'importe quel visiteur.
     */
    public static function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    /** IP au format binaire (colonnes VARBINARY(16) des tables). */
    public static function ipBinary(): string
    {
        $bin = @inet_pton(self::ip());
        return $bin === false ? "\0\0\0\0" : $bin;
    }

    /** Chemin relatif d'une route : 'login' -> 'login.php', sinon 'index.php?r=...'. */
    public static function routePath(string $route, array $params = []): string
    {
        $query = $params ? http_build_query($params) : '';
        if ($route === 'login' || $route === 'logout') {
            return $route . '.php' . ($query !== '' ? '?' . $query : '');
        }
        return 'index.php?r=' . $route . ($query !== '' ? '&' . $query : '');
    }

    /** URL absolue (pour les e-mails) : APP_URL du .env, sinon l'hôte de la requête. */
    public static function absoluteUrl(string $route, array $params = []): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');
        if ($configured !== '') {
            return $configured . '/' . self::routePath($route, $params);
        }
        $scheme = self::isHttps() ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $scheme . '://' . $host . self::basePath() . '/' . self::routePath($route, $params);
    }

    public static function redirect(string $location): never
    {
        header('Location: ' . $location, true, 302);
        exit;
    }

    /** Arrête la requête avec une page d'erreur générique (403, 404, 405, 419...). */
    public static function abort(int $code): never
    {
        self::renderError($code);
        exit;
    }

    public static function renderError(int $code, ?string $detail = null): void
    {
        $messages = [
            403 => ['Accès refusé', "Vous n'avez pas l'autorisation d'effectuer cette action."],
            404 => ['Page introuvable', "La page demandée n'existe pas."],
            405 => ['Méthode non autorisée', "Cette requête n'est pas acceptée par cette page."],
            419 => ['Session expirée', 'Le formulaire a expiré ou est invalide. Rechargez la page puis réessayez.'],
            500 => ['Erreur interne', "Une erreur est survenue. Elle a été enregistrée. Veuillez réessayer plus tard."],
            503 => ['Service indisponible', 'Le service est momentanément indisponible. Veuillez réessayer plus tard.'],
        ];
        [$title, $message] = $messages[$code] ?? $messages[500];
        if (!headers_sent()) {
            http_response_code($code);
        }
        try {
            \App\Helpers\View::render('errors/error', [
                'code' => $code, 'title' => $title, 'message' => $message, 'detail' => $detail,
            ], 'layouts/auth');
        } catch (\Throwable $e) {
            // Dernier recours : page minimale, sans dépendance
            echo '<!DOCTYPE html><meta charset="utf-8"><title>' . htmlspecialchars($title) . '</title>'
                . '<h1>' . htmlspecialchars($title) . '</h1><p>' . htmlspecialchars($message) . '</p>';
        }
    }

    /** Valeur aléatoire propre à chaque requête, utilisée par la politique CSP. */
    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(16));
    }

    /** En-têtes de sécurité envoyés avec chaque page. */
    public static function securityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        $nonce = self::nonce();
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'nonce-{$nonce}'; "
            . "img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'; object-src 'none'");
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000');
        }
    }
}
