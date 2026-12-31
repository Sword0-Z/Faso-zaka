<?php
declare(strict_types=1);

/**
 * FasoZaka — Lecture et validation des entrées
 * app/Core/Validation.php
 */

/** Chaîne nettoyée depuis $_POST (ou $_GET si $source = 'get'). */
function entree(string $cle, string $source = 'post'): string
{
    $tableau = $source === 'get' ? $_GET : $_POST;
    $v = $tableau[$cle] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Entier depuis $_POST/$_GET (null si absent ou invalide). */
function entree_entier(string $cle, string $source = 'post'): ?int
{
    $v = filter_var(entree($cle, $source), FILTER_VALIDATE_INT);
    return $v === false ? null : $v;
}

/** Nombre décimal (coordonnées GPS). */
function entree_decimal(string $cle): ?float
{
    $v = filter_var(str_replace(',', '.', entree($cle)), FILTER_VALIDATE_FLOAT);
    return $v === false ? null : $v;
}

/** Valeur appartenant à une liste autorisée, sinon null. */
function entree_choix(string $cle, array $autorises, string $source = 'post'): ?string
{
    $v = entree($cle, $source);
    return in_array($v, $autorises, true) ? $v : null;
}

/** Normalise un numéro burkinabè en +226XXXXXXXX (null si invalide). */
function normaliser_telephone(string $numero): ?string
{
    $chiffres = preg_replace('/\D+/', '', $numero) ?? '';
    if (str_starts_with($chiffres, '00226')) {
        $chiffres = substr($chiffres, 5);
    } elseif (str_starts_with($chiffres, '226') && strlen($chiffres) === 11) {
        $chiffres = substr($chiffres, 3);
    }
    return preg_match('/^[0-7]\d{7}$/', $chiffres) ? '+226' . $chiffres : null;
}

/** Règle de robustesse du mot de passe : 8 caractères, une lettre et un chiffre. */
function mot_de_passe_valide(string $mdp): bool
{
    return mb_strlen($mdp) >= 8 && preg_match('/[A-Za-z]/', $mdp) && preg_match('/\d/', $mdp);
}

/**
 * Règle SEC-01 « Zéro Soupçon » : interdit les coordonnées de contact dans
 * les textes publics (contournement de la plateforme par des démarcheurs).
 */
function contient_coordonnees(string $texte): bool
{
    $compact = preg_replace('/[\s.\-\/]+/', '', $texte) ?? '';
    return (bool) preg_match('/(\+?226)?[0-7]\d{7}/', $compact)
        || (bool) preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $texte)
        || (bool) preg_match('/wh?ats?\s*app/i', $texte);
}

/** Distance en mètres entre deux points GPS (formule de Haversine). */
function distance_metres(float $lat1, float $lng1, float $lat2, float $lng2): int
{
    $r = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return (int) round(2 * $r * asin(min(1, sqrt($a))));
}

/** Coordonnées plausibles pour le Burkina Faso. */
function coordonnees_burkina(?float $lat, ?float $lng): bool
{
    return $lat !== null && $lng !== null && $lat >= 9.3 && $lat <= 15.1 && $lng >= -5.6 && $lng <= 2.5;
}
