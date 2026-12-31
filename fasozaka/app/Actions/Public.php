<?php
declare(strict_types=1);

/**
 * FasoZaka — Actions publiques : inscription aux alertes (leads), signalements
 * app/Actions/Public.php
 */

function action_lead(): never
{
    $retour = $_SERVER['HTTP_REFERER'] ?? lien('accueil');
    $email = mb_strtolower(entree('email'));
    $source = entree_choix('source', array_keys(SOURCES_LEAD)) ?? 'footer';
    $idBien = entree_entier('bien_id');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        retour_avec_erreurs(['email' => 'Adresse e-mail invalide.'], $retour, 'Adresse e-mail invalide.');
    }
    if (empty($_POST['consentement'])) {
        retour_avec_erreurs(['consentement' => 'Le consentement est requis.'], $retour, 'Merci de cocher la case de consentement.');
    }
    if ($idBien !== null && !bien_public($idBien)) {
        $idBien = null;
    }
    enregistrer_lead($email, $source, $idBien);
    flash('succes', 'C’est noté : vous recevrez nos prochaines alertes à ' . $email . '.');
    rediriger($retour);
}

function action_signalement(): never
{
    $idBien = entree_entier('bien_id') ?? 0;
    $bien = bien_public($idBien);
    if (!$bien) {
        page_introuvable();
    }
    $retour = lien('fiche_bien', ['id' => $idBien]);
    $motif = entree_choix('motif', array_keys(MOTIFS_SIGNALEMENT));
    $commentaire = mb_substr(entree('commentaire'), 0, 2000);
    if ($motif === null) {
        retour_avec_erreurs(['motif' => 'Choisissez un motif.'], $retour);
    }

    $id = inserer('signalements', [
        'bien_id' => $idBien, 'auteur_id' => utilisateur()['id'] ?? null,
        'motif' => $motif, 'commentaire' => $commentaire !== '' ? $commentaire : null,
    ]);
    journaliser('signalement', 'signalements', $id, MOTIFS_SIGNALEMENT[$motif] . ' — ' . $bien['code_zaka']);
    flash('succes', 'Signalement transmis à la cellule SEC-01. Merci de votre vigilance.');
    rediriger($retour);
}
