<?php
declare(strict_types=1);

/**
 * FasoZaka — Actions du client : visites vidéo, réservation, paiement séquestre
 * app/Actions/Client.php
 */

function action_visite_demander(): never
{
    $client = exiger_role('client');
    $idBien = entree_entier('bien_id') ?? 0;
    $bien = bien_public($idBien);
    if (!$bien || $bien['statut'] !== 'publie') {
        flash('danger', 'Ce bien n’est plus disponible.');
        rediriger(lien('catalogue'));
    }
    $retour = lien('fiche_bien', ['id' => $idBien]);
    $date = entree('date_souhaitee');
    $instructions = mb_substr(entree('instructions'), 0, 1000);

    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$d || $d < new DateTimeImmutable('tomorrow') || $d > new DateTimeImmutable('+60 days')) {
        retour_avec_erreurs(['date_souhaitee' => 'Choisissez une date entre demain et dans 60 jours.'], $retour);
    }
    if (valeur("SELECT 1 FROM visites_video WHERE client_id = ? AND bien_id = ? AND statut IN ('demandee','acceptee','realisee')", [$client['id'], $idBien])) {
        flash('info', 'Une visite vidéo est déjà en cours pour ce bien. Suivez-la depuis votre espace.');
        rediriger(lien('client_dashboard'));
    }

    $id = inserer('visites_video', [
        'client_id' => $client['id'], 'bien_id' => $idBien,
        'date_souhaitee' => $d->format('Y-m-d'), 'instructions' => $instructions !== '' ? $instructions : null,
    ]);
    journaliser('visite_demandee', 'visites_video', $id, $bien['code_zaka']);
    flash('succes', 'Demande enregistrée. Un agent sera assigné et filmera le bien ; la vidéo est validée sous 72 h.');
    rediriger(lien('client_dashboard'));
}

function action_visite_annuler(): never
{
    $client = exiger_role('client');
    $id = entree_entier('visite_id') ?? 0;
    $n = requete("UPDATE visites_video SET statut = 'annulee' WHERE id = ? AND client_id = ? AND statut IN ('demandee','acceptee')", [$id, $client['id']])->rowCount();
    if ($n) {
        journaliser('visite_annulee', 'visites_video', $id);
        flash('succes', 'Visite annulée.');
    } else {
        flash('danger', 'Cette visite ne peut plus être annulée.');
    }
    rediriger(lien('client_dashboard'));
}

/**
 * Étape 1 : création de la réservation + demande de paiement à l'opérateur.
 * Condition (chk_reservation_condition_visite) : visite vidéo validée OU visite physique déclarée.
 */
function action_reservation_creer(): never
{
    $client = exiger_role('client');
    $idBien = entree_entier('bien_id') ?? 0;
    $bien = bien_public($idBien);
    if (!$bien || $bien['statut'] !== 'publie') {
        flash('danger', 'Ce bien n’est plus disponible à la réservation.');
        rediriger(lien('catalogue'));
    }
    $retour = lien('client_reservation', ['id' => $idBien]);

    $operateur = entree_choix('operateur', array_keys(OPERATEURS));
    $numero = normaliser_telephone(entree('numero_payeur'));
    $dateEntree = DateTimeImmutable::createFromFormat('!Y-m-d', entree('date_entree_souhaitee'));
    $visite = visite_validee_disponible((int) $client['id'], $idBien);
    $visitePhysique = !empty($_POST['visite_physique']);

    $erreurs = [];
    if ($operateur === null) {
        $erreurs['operateur'] = 'Choisissez Orange Money ou Moov Money.';
    }
    if ($numero === null) {
        $erreurs['numero_payeur'] = 'Numéro de téléphone invalide (8 chiffres).';
    }
    if (!$dateEntree || $dateEntree < new DateTimeImmutable('today')) {
        $erreurs['date_entree_souhaitee'] = 'Date d’entrée invalide.';
    }
    if ($visite === null && !$visitePhysique) {
        $erreurs['visite_physique'] = 'Une visite vidéo validée ou une visite physique déclarée est obligatoire avant de réserver.';
    }
    if (empty($_POST['consentement'])) {
        $erreurs['consentement'] = 'Vous devez accepter les règles du séquestre.';
    }
    if ($erreurs) {
        retour_avec_erreurs($erreurs, $retour);
    }

    $montants = montants_reservation($bien);
    $reference = passerelle_reference();

    $idReservation = transaction(static function () use ($client, $bien, $visite, $visitePhysique, $dateEntree, $montants, $operateur, $numero, $reference): int {
        // Annule une éventuelle réservation précédente restée impayée sur ce bien
        requete("UPDATE reservations SET statut = 'annulee' WHERE client_id = ? AND bien_id = ? AND statut = 'en_attente_paiement'", [$client['id'], $bien['id']]);
        $id = inserer('reservations', [
            'client_id' => $client['id'], 'bien_id' => $bien['id'], 'visite_id' => $visite['id'] ?? null,
            'type_reservation' => $bien['operation'], 'montant_xof' => $montants['total'],
            'visite_physique' => $visite === null && $visitePhysique ? 1 : 0,
            'date_entree_souhaitee' => $dateEntree->format('Y-m-d'),
        ]);
        inserer('paiements', [
            'reservation_id' => $id, 'operateur' => $operateur, 'numero_payeur' => $numero,
            'reference' => $reference, 'cle_idempotence' => hash('sha256', $id . '|' . $reference),
            'montant_xof' => $montants['total'],
        ]);
        return $id;
    });

    if (!passerelle_initier($operateur, $numero, $montants['total'], $reference)) {
        requete("UPDATE paiements SET statut = 'echoue' WHERE reference = ?", [$reference]);
        flash('danger', 'L’opérateur a refusé la demande de paiement. Réessayez.');
        rediriger($retour);
    }
    journaliser('paiement_initie', 'reservations', $idReservation, fcfa($montants['total']) . ' FCFA via ' . OPERATEURS[$operateur] . ' — ' . $reference);
    flash('info', 'Une demande de validation a été envoyée au ' . $numero . '. Saisissez le code reçu pour bloquer les fonds.');
    rediriger(lien('client_reservation', ['id' => $idBien, 'reservation' => $idReservation]));
}

/** Étape 2 : confirmation du paiement par le code reçu → fonds bloqués sous séquestre. */
function action_paiement_confirmer(): never
{
    $client = exiger_role('client');
    $idReservation = entree_entier('reservation_id') ?? 0;
    $r = reservation_par_id($idReservation);
    if (!$r || (int) $r['client_id'] !== (int) $client['id']) {
        page_introuvable();
    }
    $retour = lien('client_reservation', ['id' => $r['bien_id'], 'reservation' => $idReservation]);
    if ($r['statut'] !== 'en_attente_paiement') {
        rediriger(lien('client_recu', ['id' => $idReservation]));
    }
    $paiement = ligne("SELECT * FROM paiements WHERE reservation_id = ? AND statut = 'initie' ORDER BY id DESC LIMIT 1", [$idReservation]);
    if (!$paiement) {
        flash('danger', 'Aucun paiement en attente pour cette réservation.');
        rediriger(lien('client_dashboard'));
    }

    if (!passerelle_confirmer($paiement['reference'], entree('code'))) {
        journaliser('paiement_code_invalide', 'paiements', (int) $paiement['id'], 'Code de validation incorrect');
        retour_avec_erreurs(['code' => 'Code incorrect.'], $retour, 'Code de validation incorrect.');
    }

    $ok = transaction(static function () use ($r, $paiement): bool {
        // Verrou : le bien ne doit pas avoir été réservé entre-temps par un autre client
        $statutBien = valeur('SELECT statut FROM biens WHERE id = ? FOR UPDATE', [$r['bien_id']]);
        if ($statutBien !== 'publie') {
            requete("UPDATE paiements SET statut = 'echoue' WHERE id = ?", [$paiement['id']]);
            requete("UPDATE reservations SET statut = 'annulee' WHERE id = ?", [$r['id']]);
            return false;
        }
        requete("UPDATE paiements SET statut = 'reussi' WHERE id = ?", [$paiement['id']]);
        requete("UPDATE reservations SET statut = 'sequestre' WHERE id = ?", [$r['id']]);
        requete("UPDATE biens SET statut = 'reserve' WHERE id = ?", [$r['bien_id']]);
        return true;
    });

    if (!$ok) {
        flash('danger', 'Ce bien vient d’être réservé par un autre client. Aucun montant n’a été prélevé.');
        rediriger(lien('catalogue'));
    }
    journaliser('paiement_reussi', 'paiements', (int) $paiement['id'], fcfa($paiement['montant_xof']) . ' FCFA bloqués sous séquestre — ' . reference_sequestre($r));
    flash('succes', 'Paiement confirmé : les fonds sont bloqués sous séquestre.');
    rediriger(lien('client_recu', ['id' => $idReservation]));
}

function action_reservation_annuler(): never
{
    $client = exiger_role('client');
    $id = entree_entier('reservation_id') ?? 0;
    $n = transaction(static function () use ($id, $client): int {
        $n = requete("UPDATE reservations SET statut = 'annulee' WHERE id = ? AND client_id = ? AND statut = 'en_attente_paiement'", [$id, $client['id']])->rowCount();
        if ($n) {
            requete("UPDATE paiements SET statut = 'echoue' WHERE reservation_id = ? AND statut = 'initie'", [$id]);
        }
        return $n;
    });
    if ($n) {
        journaliser('reservation_annulee', 'reservations', $id);
        flash('succes', 'Réservation annulée. Aucun montant n’a été prélevé.');
    }
    rediriger(lien('client_dashboard'));
}

/** Le client confirme la remise des clés : le loyer est libéré, la réservation finalisée. */
function action_cles_confirmer(): never
{
    $client = exiger_role('client');
    $id = entree_entier('reservation_id') ?? 0;
    $r = reservation_par_id($id);
    if (!$r || (int) $r['client_id'] !== (int) $client['id'] || $r['statut'] !== 'sequestre') {
        flash('danger', 'Action impossible pour cette réservation.');
        rediriger(lien('client_dashboard'));
    }
    transaction(static function () use ($r): void {
        requete("UPDATE reservations SET statut = 'finalisee', finalisee_le = UTC_TIMESTAMP() WHERE id = ?", [$r['id']]);
        requete("UPDATE biens SET statut = 'conclu' WHERE id = ?", [$r['bien_id']]);
    });
    $m = montants_reservation(['operation' => $r['operation'], 'prix_xof' => (int) $r['prix_xof'], 'caution_xof' => (int) $r['caution_xof']]);
    journaliser('remise_cles', 'reservations', $id, $r['operation'] === 'location'
        ? 'Premier loyer de ' . fcfa($m['transfere']) . ' FCFA libéré au propriétaire ; caution de ' . fcfa($m['bloque']) . ' FCFA conservée sous séquestre'
        : 'Remise des clés confirmée (vente)');
    flash('succes', 'Remise des clés confirmée. Le propriétaire est payé ; votre caution reste protégée.');
    rediriger(lien('client_dashboard'));
}
