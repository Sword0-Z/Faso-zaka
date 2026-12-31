<?php
declare(strict_types=1);

/**
 * FasoZaka — Actions de l'agent terrain : audit des biens et visites vidéo
 * app/Actions/Agent.php
 *
 * La position GPS est captée par le navigateur (API de géolocalisation) puis
 * contrôlée côté serveur : au-delà de GEO_RAYON_MAX_AGENT_M, le rapport est refusé.
 */

function rayon_gps(): int
{
    return (int) config('GEO_RAYON_MAX_AGENT_M', '300');
}

/** Contrôle la position de l'agent ; retourne la distance ou redirige avec erreur. */
function controler_position(array $bien, string $retour): int
{
    $lat = entree_decimal('latitude_agent');
    $lng = entree_decimal('longitude_agent');
    if (!coordonnees_burkina($lat, $lng)) {
        retour_avec_erreurs(['gps' => 'Position GPS non captée.'], $retour, 'Activez la géolocalisation de votre appareil et captez votre position sur place.');
    }
    $distance = distance_metres($lat, $lng, (float) $bien['latitude'], (float) $bien['longitude']);
    if ($distance > rayon_gps()) {
        journaliser('gps_hors_zone', 'biens', (int) $bien['id'], "Position captée à {$distance} m du bien — rapport refusé");
        retour_avec_erreurs(['gps' => "Vous êtes à {$distance} m du bien."], $retour, "Rapport refusé : vous êtes à {$distance} m du bien (maximum " . rayon_gps() . ' m).');
    }
    return $distance;
}

/** Audit d'un bien en attente : chaque contrôle validé ajoute des points (trigger de score). */
function action_verification_soumettre(): never
{
    $agent = exiger_role('agent');
    $idBien = entree_entier('bien_id') ?? 0;
    $bien = bien_par_id($idBien);
    if (!$bien || $bien['statut'] !== 'en_attente') {
        flash('danger', 'Ce bien n’est plus en attente de vérification.');
        rediriger(lien('agent_missions'));
    }
    $retour = lien('agent_rapport', ['type' => 'bien', 'id' => $idBien]);

    $conforme = entree('conforme') === '1';
    $commentaire = entree('commentaire');
    if (mb_strlen($commentaire) < 20) {
        retour_avec_erreurs(['commentaire' => 'Décrivez vos constats (20 caractères minimum).'], $retour);
    }
    $distance = controler_position($bien, $retour);

    $types = array_values(array_intersect((array) ($_POST['verifications'] ?? []), array_keys(POINTS_VERIFICATION)));
    if ($conforme && !$types) {
        retour_avec_erreurs(['verifications' => 'Cochez au moins un point de contrôle.'], $retour);
    }

    transaction(static function () use ($types, $conforme, $bien, $agent): void {
        if (!$conforme) {
            return;
        }
        foreach ($types as $type) {
            requete('INSERT IGNORE INTO verifications (bien_id, type_verification, points, verifie_par) VALUES (?, ?, ?, ?)',
                [$bien['id'], $type, POINTS_VERIFICATION[$type][1], $agent['id']]);
        }
    });

    journaliser($conforme ? 'audit_conforme' : 'audit_non_conforme', 'biens', $idBien,
        sprintf('Position captée à %d m — %s — %s', $distance, $conforme ? count($types) . ' contrôle(s) validé(s)' : 'Bien non conforme', mb_substr($commentaire, 0, 500)));
    flash('succes', 'Rapport transmis et horodaté. La modération va statuer sur la publication.');
    rediriger(lien('agent_missions'));
}

/** L'agent prend en charge une visite vidéo demandée. */
function action_visite_prendre(): never
{
    $agent = exiger_role('agent');
    $id = entree_entier('visite_id') ?? 0;
    $n = requete("UPDATE visites_video SET agent_id = ?, statut = 'acceptee', acceptee_le = UTC_TIMESTAMP() WHERE id = ? AND statut = 'demandee'", [$agent['id'], $id])->rowCount();
    if ($n) {
        journaliser('visite_acceptee', 'visites_video', $id, 'Prise en charge par l’agent');
        flash('succes', 'Mission ajoutée à votre planning.');
    } else {
        flash('danger', 'Cette visite a déjà été prise en charge.');
    }
    rediriger(lien('agent_missions'));
}

/** Dépôt de la vidéo de visite filmée sur place. */
function action_visite_rapport(): never
{
    $agent = exiger_role('agent');
    $id = entree_entier('visite_id') ?? 0;
    $visite = ligne(sql_visites() . ' WHERE v.id = ?', [$id]);
    if (!$visite || (int) $visite['agent_id'] !== (int) $agent['id'] || $visite['statut'] !== 'acceptee') {
        flash('danger', 'Cette visite ne vous est pas assignée ou a déjà été réalisée.');
        rediriger(lien('agent_missions'));
    }
    $retour = lien('agent_rapport', ['type' => 'visite', 'id' => $id]);
    $commentaire = mb_substr(entree('commentaire'), 0, 2000);
    $distance = controler_position(['id' => $visite['bien_id'], 'latitude' => $visite['latitude'], 'longitude' => $visite['longitude']], $retour);

    $fichier = fichiers_recus('video')[0] ?? null;
    if ($fichier === null) {
        retour_avec_erreurs(['video' => 'La vidéo de visite est obligatoire.'], $retour);
    }
    try {
        $nom = enregistrer_video($fichier);
    } catch (RuntimeException $e) {
        retour_avec_erreurs(['video' => $e->getMessage()], $retour, $e->getMessage());
    }

    requete("UPDATE visites_video SET statut = 'realisee', video_chemin = ?, commentaire_agent = ?, latitude_agent = ?, longitude_agent = ?, realisee_le = UTC_TIMESTAMP() WHERE id = ?",
        [$nom, $commentaire !== '' ? $commentaire : null, entree_decimal('latitude_agent'), entree_decimal('longitude_agent'), $id]);
    journaliser('visite_realisee', 'visites_video', $id, "Vidéo déposée — position à {$distance} m du bien");
    flash('succes', 'Vidéo déposée. Elle sera validée sous 72 h maximum avant envoi au client.');
    rediriger(lien('agent_missions'));
}
