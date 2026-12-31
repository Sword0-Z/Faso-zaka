<?php
declare(strict_types=1);

/**
 * FasoZaka — Passerelle de paiement Mobile Money
 * app/Core/Passerelle.php
 *
 * Point d'intégration unique avec les opérateurs (Orange Money, Moov Money).
 * Un vrai encaissement exige un contrat marchand et des clés d'API fournies
 * par l'opérateur : tant qu'elles ne sont pas renseignées, la passerelle
 * fonctionne en mode « test » (code de validation PASSERELLE_CODE_TEST du .env).
 * Toutes les écritures en base (reservations, paiements, journal) sont réelles.
 */

const OPERATEURS = [
    'orange_money' => 'Orange Money',
    'moov_money'   => 'Moov Money',
];

function passerelle_mode(): string
{
    return config('PASSERELLE_MODE', 'test') === 'production' ? 'production' : 'test';
}

/** Génère une référence de transaction unique. */
function passerelle_reference(): string
{
    $prefixe = passerelle_mode() === 'test' ? config('PASSERELLE_PREFIXE_REF', 'SIM-') : 'ZK-';
    return $prefixe . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
}

/**
 * Demande à l'opérateur d'envoyer une demande de validation au payeur.
 * Retourne true si la demande est acceptée.
 */
function passerelle_initier(string $operateur, string $numero, int $montant, string $reference): bool
{
    if (!isset(OPERATEURS[$operateur]) || $montant <= 0) {
        return false;
    }
    if (passerelle_mode() === 'production') {
        // Branchement de l'API opérateur (Orange Money Web Payment / Moov Flooz).
        throw new RuntimeException('Passerelle opérateur non configurée : renseignez les clés marchandes avant de passer en production.');
    }
    return true; // Mode test : la demande est toujours acceptée.
}

/** Vérifie le code de validation saisi par le payeur. */
function passerelle_confirmer(string $reference, string $code): bool
{
    if (passerelle_mode() === 'production') {
        throw new RuntimeException('Passerelle opérateur non configurée.');
    }
    return hash_equals(config('PASSERELLE_CODE_TEST', '1234'), trim($code));
}
