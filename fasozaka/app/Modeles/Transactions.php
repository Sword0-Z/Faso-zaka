<?php
declare(strict_types=1);

/**
 * FasoZaka — Modèle : visites vidéo, réservations et paiements
 * app/Modeles/Transactions.php
 */

const DELAI_VALIDATION_VIDEO_H = 72;

const STATUTS_VISITE = [
    'demandee' => ['Demandée', 'badge-neutre'],
    'acceptee' => ['Agent assigné', 'badge-info'],
    'realisee' => ['Sous validation (72 h max)', 'badge-alerte'],
    'validee'  => ['Vidéo validée', 'badge-succes'],
    'refusee'  => ['Refusée', 'badge-danger'],
    'annulee'  => ['Annulée', 'badge-neutre'],
];

const STATUTS_RESERVATION = [
    'en_attente_paiement' => ['En attente de paiement', 'badge-alerte', 'hourglass_top'],
    'sequestre'           => ['Fonds en séquestre', 'badge-info', 'lock'],
    'finalisee'           => ['Finalisée', 'badge-succes', 'task_alt'],
    'remboursee'          => ['Remboursée', 'badge-neutre', 'undo'],
    'annulee'             => ['Annulée', 'badge-danger', 'block'],
];

const STATUTS_PAIEMENT = [
    'initie'    => ['Initié', 'badge-alerte'],
    'reussi'    => ['Réussi', 'badge-succes'],
    'echoue'    => ['Échoué', 'badge-danger'],
    'rembourse' => ['Remboursé', 'badge-neutre'],
];

/** Requête de base des visites avec bien, client et agent. */
function sql_visites(): string
{
    return 'SELECT v.*, b.titre, b.code_zaka, b.latitude, b.longitude, b.proprietaire_id, q.nom AS quartier, q.ville,
              c.prenom AS client_prenom, c.nom AS client_nom, c.telephone AS client_telephone,
              a.prenom AS agent_prenom, a.nom AS agent_nom,
              (SELECT p.chemin FROM photos_biens p WHERE p.bien_id = b.id ORDER BY p.est_couverture DESC, p.ordre LIMIT 1) AS photo_chemin
            FROM visites_video v
            JOIN biens b ON b.id = v.bien_id
            JOIN quartiers q ON q.id = b.quartier_id
            JOIN utilisateurs c ON c.id = v.client_id
            LEFT JOIN utilisateurs a ON a.id = v.agent_id';
}

/**
 * Montants d'une réservation.
 * Location : caution (bloquée, remboursable) + premier loyer (versé à la remise des clés).
 * Vente : acompte de 10 % bloqué jusqu'à l'acte notarié.
 */
function montants_reservation(array $bien): array
{
    if ($bien['operation'] === 'vente') {
        $acompte = (int) round($bien['prix_xof'] * 0.10);
        return ['bloque' => $acompte, 'transfere' => 0, 'total' => $acompte];
    }
    return ['bloque' => $bien['caution_xof'], 'transfere' => $bien['prix_xof'], 'total' => $bien['caution_xof'] + $bien['prix_xof']];
}

function reservation_par_id(int $id): ?array
{
    return ligne('SELECT r.*, b.titre, b.code_zaka, b.operation, b.prix_xof, b.caution_xof, b.proprietaire_id, q.nom AS quartier, q.ville,
                    u.prenom AS client_prenom, u.nom AS client_nom, u.telephone AS client_telephone,
                    (SELECT p.chemin FROM photos_biens p WHERE p.bien_id = b.id ORDER BY p.est_couverture DESC, p.ordre LIMIT 1) AS photo_chemin
                  FROM reservations r JOIN biens b ON b.id = r.bien_id JOIN quartiers q ON q.id = b.quartier_id
                  JOIN utilisateurs u ON u.id = r.client_id WHERE r.id = ?', [$id]);
}

function paiements_reservation(int $idReservation): array
{
    return lignes('SELECT * FROM paiements WHERE reservation_id = ? ORDER BY id DESC', [$idReservation]);
}

/** Référence d'attestation affichée au client. */
function reference_sequestre(array $reservation): string
{
    return sprintf('SEQ-%s-BF-%05d', date('Y', strtotime($reservation['creee_le'])), $reservation['id']);
}

/** Visite validée et non utilisée permettant de réserver ce bien. */
function visite_validee_disponible(int $idClient, int $idBien): ?array
{
    return ligne("SELECT v.* FROM visites_video v WHERE v.client_id = ? AND v.bien_id = ? AND v.statut = 'validee'
                  AND NOT EXISTS (SELECT 1 FROM reservations r WHERE r.visite_id = v.id AND r.statut <> 'annulee')
                  ORDER BY v.decision_le DESC LIMIT 1", [$idClient, $idBien]);
}

/** Heures restantes avant la fin du délai de validation (72 h après réalisation). */
function heures_restantes_validation(?string $realiseeLe): ?int
{
    if (!$realiseeLe) {
        return null;
    }
    $fin = strtotime($realiseeLe . ' UTC') + DELAI_VALIDATION_VIDEO_H * 3600;
    return (int) max(0, ceil(($fin - time()) / 3600));
}
