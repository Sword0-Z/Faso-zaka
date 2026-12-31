<?php
declare(strict_types=1);

/**
 * FasoZaka — Modèle : indicateurs et statistiques (accueil et console admin)
 * app/Modeles/Statistiques.php
 */

/** Chiffres clés publics (valeurs réelles de la base). */
function chiffres_publics(): array
{
    return ligne("SELECT
        (SELECT COUNT(*) FROM biens WHERE statut IN ('publie','reserve','conclu') AND score_confiance > 0) AS biens_verifies,
        (SELECT COUNT(*) FROM utilisateurs WHERE role = 'agent' AND est_actif = 1) AS agents,
        (SELECT COUNT(DISTINCT quartier_id) FROM biens WHERE statut IN ('publie','reserve','conclu')) AS quartiers,
        (SELECT COUNT(*) FROM quartiers) AS quartiers_couverts,
        (SELECT COUNT(*) FROM reservations WHERE statut IN ('sequestre','finalisee')) AS transactions") ?? [];
}

/** Indicateurs de la console d'administration. */
function indicateurs_admin(): array
{
    return ligne("SELECT
        (SELECT COUNT(*) FROM biens) AS biens_total,
        (SELECT COUNT(*) FROM biens WHERE statut = 'publie') AS biens_publies,
        (SELECT COUNT(*) FROM biens WHERE statut = 'en_attente') AS biens_attente,
        (SELECT COUNT(*) FROM biens WHERE statut = 'en_attente' AND modifie_le < UTC_TIMESTAMP() - INTERVAL 48 HOUR) AS biens_attente_48h,
        (SELECT COUNT(*) FROM utilisateurs WHERE role <> 'admin') AS utilisateurs,
        (SELECT COUNT(*) FROM utilisateurs WHERE role <> 'admin' AND cree_le >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')) AS utilisateurs_mois,
        (SELECT COUNT(*) FROM utilisateurs WHERE role = 'agent' AND est_actif = 1) AS agents,
        (SELECT COUNT(*) FROM visites_video WHERE statut IN ('demandee','realisee')) AS visites_a_traiter,
        (SELECT COALESCE(SUM(montant_xof), 0) FROM reservations WHERE statut = 'sequestre') AS montant_sequestre,
        (SELECT COUNT(*) FROM paiements WHERE statut = 'reussi' AND cree_le >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')) AS transactions_mois,
        (SELECT COUNT(*) FROM signalements WHERE statut IN ('nouveau','en_cours')) AS signalements_ouverts") ?? [];
}

/** Activité des 6 derniers mois : publications et transactions par mois. */
function activite_mensuelle(): array
{
    $mois = [];
    for ($i = 5; $i >= 0; $i--) {
        $cle = date('Y-m', strtotime("first day of -$i month"));
        $mois[$cle] = ['libelle' => ucfirst(mb_substr(['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int) substr($cle, 5) - 1], 0, 5)), 'publications' => 0, 'transactions' => 0];
    }
    $debut = array_key_first($mois) . '-01';
    foreach (lignes("SELECT DATE_FORMAT(publie_le, '%Y-%m') AS m, COUNT(*) AS n FROM biens WHERE publie_le >= ? GROUP BY m", [$debut]) as $l) {
        if (isset($mois[$l['m']])) {
            $mois[$l['m']]['publications'] = (int) $l['n'];
        }
    }
    foreach (lignes("SELECT DATE_FORMAT(cree_le, '%Y-%m') AS m, COUNT(*) AS n FROM paiements WHERE statut = 'reussi' AND cree_le >= ? GROUP BY m", [$debut]) as $l) {
        if (isset($mois[$l['m']])) {
            $mois[$l['m']]['transactions'] = (int) $l['n'];
        }
    }
    return array_values($mois);
}

/** Répartition des biens actifs par quartier (5 premiers + « Autres »). */
function repartition_quartiers(): array
{
    $lignes = lignes("SELECT q.nom, COUNT(*) AS n FROM biens b JOIN quartiers q ON q.id = b.quartier_id
                      WHERE b.statut IN ('publie','reserve','conclu') GROUP BY q.id ORDER BY n DESC");
    $total = array_sum(array_column($lignes, 'n'));
    if ($total === 0) {
        return [];
    }
    $couleurs = ['#062B28', '#0F4F48', '#2E7D5B', '#8FC1B0', '#D9822B', '#C8D3CF'];
    $resultat = [];
    $autres = 0;
    foreach ($lignes as $i => $l) {
        if ($i < 5) {
            $resultat[] = [$l['nom'], (int) round($l['n'] / $total * 100), $couleurs[$i], (int) $l['n']];
        } else {
            $autres += (int) $l['n'];
        }
    }
    if ($autres > 0) {
        $resultat[] = ['Autres', (int) round($autres / $total * 100), $couleurs[5], $autres];
    }
    return $resultat;
}
