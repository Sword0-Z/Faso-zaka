<?php
declare(strict_types=1);

/**
 * FasoZaka — Journal d'audit immuable (SEC-01)
 * app/Core/Journal.php
 *
 * Chaque action sensible est inscrite dans `journal_actions`.
 * Les triggers trg_journal_no_update / no_delete interdisent toute modification.
 */

/** Adresse IP du client (sans faire confiance aux en-têtes transmis). */
function adresse_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Inscrit une action dans le journal.
 * $idUtilisateur : par défaut l'utilisateur connecté (null = système).
 */
function journaliser(string $action, string $objet, ?int $objetId = null, ?string $details = null, ?int $idUtilisateur = null): void
{
    try {
        inserer('journal_actions', [
            'utilisateur_id' => $idUtilisateur ?? (utilisateur()['id'] ?? null),
            'action'         => mb_substr($action, 0, 100),
            'objet'          => mb_substr($objet, 0, 100),
            'objet_id'       => $objetId,
            'adresse_ip'     => adresse_ip(),
            'details'        => $details,
        ]);
    } catch (Throwable $e) {
        // Le journal ne doit jamais bloquer l'action principale, mais l'échec est tracé.
        error_log('[FasoZaka][journal] ' . $e->getMessage());
    }
}
