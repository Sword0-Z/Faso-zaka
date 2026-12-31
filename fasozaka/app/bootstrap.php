<?php
declare(strict_types=1);

/**
 * FasoZaka — Amorçage de l'application
 * app/bootstrap.php
 *
 * Charge la configuration (.env), les composants du noyau, démarre la session
 * et installe la gestion des erreurs. Inclus par public/index.php.
 */

define('RACINE', dirname(__DIR__));
define('DOSSIER_APP', __DIR__);
define('DOSSIER_STOCKAGE', RACINE . '/storage');

/* -----------------------------------------------------------------------------
   1. Lecture du fichier .env (format CLE=valeur, commentaires #)
   ----------------------------------------------------------------------------- */
function charger_env(string $fichier): array
{
    $valeurs = [];
    if (!is_file($fichier)) {
        return $valeurs;
    }
    foreach (file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '' || str_starts_with($ligne, '#') || !str_contains($ligne, '=')) {
            continue;
        }
        [$cle, $valeur] = array_map('trim', explode('=', $ligne, 2));
        $valeurs[$cle] = trim($valeur, "\"'");
    }
    return $valeurs;
}

$GLOBALS['ENV'] = charger_env(RACINE . '/.env');

/** Lecture d'une valeur de configuration. */
function config(string $cle, string $defaut = ''): string
{
    return $GLOBALS['ENV'][$cle] ?? $defaut;
}

function mode_debug(): bool
{
    return config('APP_DEBUG') === 'true';
}

/* -----------------------------------------------------------------------------
   2. Paramètres PHP
   ----------------------------------------------------------------------------- */
date_default_timezone_set('Africa/Ouagadougou');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', mode_debug() ? '1' : '0');

/* -----------------------------------------------------------------------------
   3. Composants du noyau et modèles
   ----------------------------------------------------------------------------- */
require DOSSIER_APP . '/Core/Base.php';
require DOSSIER_APP . '/Core/Session.php';
require DOSSIER_APP . '/Core/Journal.php';
require DOSSIER_APP . '/Core/Validation.php';
require DOSSIER_APP . '/Core/Televersement.php';
require DOSSIER_APP . '/Core/Passerelle.php';
require DOSSIER_APP . '/Core/Courrier.php';
require DOSSIER_APP . '/Core/Aides.php';

foreach (glob(DOSSIER_APP . '/Modeles/*.php') ?: [] as $modele) {
    require $modele;
}

/* -----------------------------------------------------------------------------
   4. Gestion des erreurs non interceptées
   ----------------------------------------------------------------------------- */
set_exception_handler(static function (Throwable $erreur): void {
    error_log('[FasoZaka] ' . $erreur->getMessage() . ' @ ' . $erreur->getFile() . ':' . $erreur->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (mode_debug()) {
        echo '<pre style="padding:1rem;white-space:pre-wrap">' . htmlspecialchars((string) $erreur) . '</pre>';
        return;
    }
    echo '<!doctype html><meta charset="utf-8"><title>Erreur</title>'
        . '<div style="font-family:system-ui;max-width:520px;margin:4rem auto;padding:1rem">'
        . '<h1>Une erreur est survenue</h1><p>Le service est momentanément indisponible. Merci de réessayer plus tard.</p></div>';
});

demarrer_session();
