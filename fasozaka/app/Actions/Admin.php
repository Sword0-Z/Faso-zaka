<?php
declare(strict_types=1);

/**
 * FasoZaka — Actions de la console d'administration (accès caché)
 * app/Actions/Admin.php
 *
 * Toutes ces actions exigent le rôle admin ; toute autre personne reçoit une 404.
 */

function retour_admin(string $vue, array $params = []): never
{
    rediriger(lien_admin($vue, $params));
}

/* ------------------------------ Modération ------------------------------ */

function action_bien_moderer(): never
{
    exiger_role('admin');
    $id = entree_entier('bien_id') ?? 0;
    $decision = entree_choix('decision', ['publier', 'rejeter']);
    $bien = bien_par_id($id);
    if (!$bien || $bien['statut'] !== 'en_attente' || $decision === null) {
        flash('danger', 'Ce bien n’est plus en attente de modération.');
        retour_admin('tableau');
    }
    if ($decision === 'publier') {
        if ($bien['score_confiance'] <= 0) {
            flash('danger', 'Publication impossible : aucun audit terrain n’a encore été validé pour ce bien.');
            retour_admin('tableau');
        }
        requete("UPDATE biens SET statut = 'publie', publie_le = COALESCE(publie_le, UTC_TIMESTAMP()) WHERE id = ?", [$id]);
        journaliser('bien_publie', 'biens', $id, $bien['code_zaka'] . ' — score ' . $bien['score_confiance'] . '/100');
        flash('succes', 'Annonce ' . $bien['code_zaka'] . ' publiée.');
    } else {
        $motif = mb_substr(entree('motif'), 0, 255);
        if ($motif === '') {
            flash('danger', 'Indiquez le motif du rejet.');
            retour_admin('tableau');
        }
        requete("UPDATE biens SET statut = 'brouillon' WHERE id = ?", [$id]);
        journaliser('bien_rejete', 'biens', $id, $bien['code_zaka'] . ' — ' . $motif . (entree('message') !== '' ? ' — ' . mb_substr(entree('message'), 0, 500) : ''));
        flash('succes', 'Annonce renvoyée en brouillon au propriétaire.');
    }
    retour_admin('tableau');
}

/* ---------------------------- Visites vidéo ---------------------------- */

function action_visite_assigner(): never
{
    exiger_role('admin');
    $id = entree_entier('visite_id') ?? 0;
    $agent = entree_entier('agent_id') ?? 0;
    if (!valeur("SELECT 1 FROM utilisateurs WHERE id = ? AND role = 'agent' AND est_actif = 1", [$agent])) {
        flash('danger', 'Agent invalide.');
        retour_admin('operations');
    }
    $n = requete("UPDATE visites_video SET agent_id = ?, statut = 'acceptee', acceptee_le = UTC_TIMESTAMP() WHERE id = ? AND statut IN ('demandee','acceptee')", [$agent, $id])->rowCount();
    if ($n) {
        journaliser('visite_assignee', 'visites_video', $id, 'Agent #' . $agent);
        flash('succes', 'Agent assigné.');
    }
    retour_admin('operations');
}

function action_visite_decider(): never
{
    exiger_role('admin');
    $id = entree_entier('visite_id') ?? 0;
    $decision = entree_choix('decision', ['validee', 'refusee']);
    if ($decision === null) {
        retour_admin('operations');
    }
    $n = requete("UPDATE visites_video SET statut = ?, decision_le = UTC_TIMESTAMP() WHERE id = ? AND statut = 'realisee'", [$decision, $id])->rowCount();
    if ($n) {
        journaliser('visite_' . $decision, 'visites_video', $id);
        flash('succes', $decision === 'validee' ? 'Vidéo validée : le client peut la visionner et réserver.' : 'Vidéo refusée.');
    }
    retour_admin('operations');
}

/* ------------------------------ Séquestre ------------------------------ */

/** Remboursement intégral (litige) : les fonds bloqués sont restitués au client. */
function action_reservation_rembourser(): never
{
    exiger_role('admin');
    $id = entree_entier('reservation_id') ?? 0;
    $motif = mb_substr(entree('motif'), 0, 255);
    $r = reservation_par_id($id);
    if (!$r || $r['statut'] !== 'sequestre' || $motif === '') {
        flash('danger', 'Remboursement impossible (réservation hors séquestre ou motif manquant).');
        retour_admin('operations', ['onglet' => 'sequestre']);
    }
    transaction(static function () use ($r): void {
        requete("UPDATE reservations SET statut = 'remboursee', finalisee_le = UTC_TIMESTAMP() WHERE id = ?", [$r['id']]);
        requete("UPDATE paiements SET statut = 'rembourse' WHERE reservation_id = ? AND statut = 'reussi'", [$r['id']]);
        requete("UPDATE biens SET statut = 'publie' WHERE id = ? AND statut = 'reserve'", [$r['bien_id']]);
    });
    journaliser('sequestre_rembourse', 'reservations', $id, fcfa($r['montant_xof']) . ' FCFA restitués — ' . $motif);
    flash('succes', 'Fonds restitués au client ; le bien est remis au catalogue.');
    retour_admin('operations', ['onglet' => 'sequestre']);
}

/* ---------------------------- Utilisateurs ---------------------------- */

function action_utilisateur_creer(): never
{
    exiger_role('admin');
    $retour = lien_admin('gestion');
    $role = entree_choix('role', ['agent', 'admin', 'client', 'proprietaire']);
    $nom = entree('nom');
    $prenom = entree('prenom');
    $email = mb_strtolower(entree('email'));
    $telephone = normaliser_telephone(entree('telephone'));
    $ville = entree_choix('ville', ['Ouagadougou', 'Bobo-Dioulasso']) ?? 'Ouagadougou';
    $mdp = $_POST['mot_de_passe'] ?? '';

    $erreurs = [];
    if ($role === null) {
        $erreurs['role'] = 'Rôle invalide.';
    }
    if (mb_strlen($nom) < 2 || mb_strlen($prenom) < 2) {
        $erreurs['nom'] = 'Nom et prénom requis.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || valeur('SELECT 1 FROM utilisateurs WHERE email = ?', [$email])) {
        $erreurs['email'] = 'E-mail invalide ou déjà utilisé.';
    }
    if ($telephone === null || valeur('SELECT 1 FROM utilisateurs WHERE telephone = ?', [$telephone])) {
        $erreurs['telephone'] = 'Téléphone invalide ou déjà utilisé.';
    }
    if (!mot_de_passe_valide($mdp) || ($role === 'admin' && mb_strlen($mdp) < 12)) {
        $erreurs['mot_de_passe'] = $role === 'admin' ? '12 caractères minimum pour un administrateur.' : '8 caractères minimum, lettres et chiffres.';
    }
    if ($erreurs) {
        retour_avec_erreurs($erreurs, $retour);
    }
    $id = inserer('utilisateurs', [
        'nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone, 'email' => $email,
        'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT), 'role' => $role, 'ville' => $ville,
    ]);
    journaliser('utilisateur_cree', 'utilisateurs', $id, 'Compte ' . $role . ' créé par l’administration');
    flash('succes', 'Compte ' . libelle_role($role) . ' créé pour ' . $prenom . ' ' . $nom . '. Transmettez-lui son mot de passe par un canal sûr.');
    rediriger($retour);
}

function action_utilisateur_basculer(): never
{
    $admin = exiger_role('admin');
    $id = entree_entier('utilisateur_id') ?? 0;
    if ($id === (int) $admin['id']) {
        flash('danger', 'Vous ne pouvez pas désactiver votre propre compte.');
        retour_admin('gestion');
    }
    $u = ligne('SELECT id, est_actif, prenom, nom FROM utilisateurs WHERE id = ?', [$id]);
    if ($u) {
        $actif = (int) $u['est_actif'] ? 0 : 1;
        requete('UPDATE utilisateurs SET est_actif = ?, tentatives_echouees = 0, verrouille_jusqu_a = NULL WHERE id = ?', [$actif, $id]);
        journaliser($actif ? 'utilisateur_reactive' : 'utilisateur_suspendu', 'utilisateurs', $id);
        flash('succes', $u['prenom'] . ' ' . $u['nom'] . ($actif ? ' est réactivé.' : ' est suspendu.'));
    }
    retour_admin('gestion');
}

/* ------------------------------ Quartiers ------------------------------ */

function action_quartier_ajouter(): never
{
    exiger_role('admin');
    $nom = entree('nom');
    $ville = entree('ville');
    $lat = entree_decimal('latitude');
    $lng = entree_decimal('longitude');
    if (mb_strlen($nom) < 2 || mb_strlen($ville) < 2 || !coordonnees_burkina($lat, $lng)) {
        retour_avec_erreurs(['quartier' => 'Nom, ville et coordonnées valides requis.'], lien_admin('gestion', ['onglet' => 'quartiers']));
    }
    if (valeur('SELECT 1 FROM quartiers WHERE nom = ? AND ville = ?', [$nom, $ville])) {
        flash('danger', 'Ce quartier existe déjà.');
    } else {
        $id = inserer('quartiers', ['nom' => $nom, 'ville' => $ville, 'latitude' => $lat, 'longitude' => $lng]);
        journaliser('quartier_ajoute', 'quartiers', $id, $nom . ', ' . $ville);
        flash('succes', 'Quartier ajouté.');
    }
    retour_admin('gestion', ['onglet' => 'quartiers']);
}

/* ------------------------------ Actualités ------------------------------ */

function action_actualite_creer(): never
{
    $admin = exiger_role('admin');
    $type = entree_choix('type_actualite', ['communique', 'alerte']);
    $titre = entree('titre');
    $contenu = entree('contenu');
    if ($type === null || mb_strlen($titre) < 5 || mb_strlen($titre) > 255 || mb_strlen($contenu) < 20) {
        retour_avec_erreurs(['actualite' => 'Type, titre (5 caractères min.) et contenu (20 min.) requis.'], lien_admin('gestion', ['onglet' => 'actualites']));
    }
    $epingle = !empty($_POST['est_epingle']);
    transaction(static function () use ($epingle, $admin, $type, $titre, $contenu): void {
        if ($epingle) {
            requete('UPDATE actualites SET est_epingle = 0');
        }
        $id = inserer('actualites', ['auteur_id' => $admin['id'], 'type_actualite' => $type, 'titre' => $titre, 'contenu' => $contenu, 'est_epingle' => $epingle ? 1 : 0]);
        journaliser('actualite_publiee', 'actualites', $id, $titre);
    });
    flash('succes', 'Actualité publiée.');
    retour_admin('gestion', ['onglet' => 'actualites']);
}

function action_actualite_basculer(): never
{
    exiger_role('admin');
    $id = entree_entier('actualite_id') ?? 0;
    requete('UPDATE actualites SET est_publie = 1 - est_publie WHERE id = ?', [$id]);
    journaliser('actualite_visibilite', 'actualites', $id);
    flash('succes', 'Visibilité de l’actualité mise à jour.');
    retour_admin('gestion', ['onglet' => 'actualites']);
}

/* -------------------------------- Équipe -------------------------------- */

function action_membre_ajouter(): never
{
    exiger_role('admin');
    $retour = lien_admin('gestion', ['onglet' => 'equipe']);
    $prenom = entree('prenom');
    $nom = entree('nom');
    $roleProjet = entree('role_projet');
    $bio = mb_substr(entree('bio'), 0, 1000);
    $portfolio = entree('lien_portfolio');
    $github = entree('lien_github');
    foreach (['portfolio' => $portfolio, 'github' => $github] as $cle => $url) {
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#', $url))) {
            retour_avec_erreurs(['equipe' => "Lien $cle invalide (http:// ou https://)."], $retour);
        }
    }
    if (mb_strlen($prenom) < 2 || mb_strlen($nom) < 2 || mb_strlen($roleProjet) < 2) {
        retour_avec_erreurs(['equipe' => 'Prénom, nom et rôle requis.'], $retour);
    }
    $photo = null;
    if ($f = fichiers_recus('photo')[0] ?? null) {
        try {
            $photo = enregistrer_image($f, 'equipe');
        } catch (RuntimeException $e) {
            retour_avec_erreurs(['equipe' => $e->getMessage()], $retour, $e->getMessage());
        }
    }
    $id = inserer('membres_equipe', [
        'prenom' => $prenom, 'nom' => $nom, 'role_projet' => $roleProjet, 'bio' => $bio !== '' ? $bio : null, 'photo' => $photo,
        'lien_portfolio' => $portfolio !== '' ? $portfolio : null, 'lien_github' => $github !== '' ? $github : null,
        'ordre' => (int) valeur('SELECT COALESCE(MAX(ordre), 0) + 1 FROM membres_equipe'),
    ]);
    journaliser('membre_ajoute', 'membres_equipe', $id, $prenom . ' ' . $nom);
    flash('succes', 'Membre ajouté à la page Équipe.');
    rediriger($retour);
}

function action_membre_basculer(): never
{
    exiger_role('admin');
    $id = entree_entier('membre_id') ?? 0;
    requete('UPDATE membres_equipe SET est_visible = 1 - est_visible WHERE id = ?', [$id]);
    flash('succes', 'Visibilité du membre mise à jour.');
    retour_admin('gestion', ['onglet' => 'equipe']);
}

function action_membre_supprimer(): never
{
    exiger_role('admin');
    $id = entree_entier('membre_id') ?? 0;
    $m = ligne('SELECT * FROM membres_equipe WHERE id = ?', [$id]);
    if ($m) {
        requete('DELETE FROM membres_equipe WHERE id = ?', [$id]);
        supprimer_media('equipe', $m['photo']);
        journaliser('membre_supprime', 'membres_equipe', $id, $m['prenom'] . ' ' . $m['nom']);
        flash('succes', 'Membre retiré.');
    }
    retour_admin('gestion', ['onglet' => 'equipe']);
}

/* ------------------------- Leads et signalements ------------------------- */

function action_lead_relancer(): never
{
    exiger_role('admin');
    $id = entree_entier('lead_id') ?? 0;
    $lead = ligne("SELECT * FROM leads WHERE id = ? AND statut IN ('nouveau','relance','interesse')", [$id]);
    if ($lead) {
        $objet = 'Nouvelles annonces certifiées FasoZaka';
        $corps = "Bonjour,\n\nDe nouveaux biens vérifiés sur le terrain sont disponibles sur FasoZaka.\n"
            . "Consultez le catalogue : " . config('APP_URL') . "/index.php?page=catalogue\n\n"
            . "Pour ne plus recevoir nos messages, répondez STOP.\nL’équipe FasoZaka";
        envoyer_courrier($lead['email'], $objet, $corps);
        transaction(static function () use ($id, $objet, $corps): void {
            inserer('relances', ['lead_id' => $id, 'objet' => $objet, 'corps' => $corps, 'canal' => canal_courrier()]);
            requete("UPDATE leads SET statut = IF(statut = 'interesse', statut, 'relance'), derniere_relance_le = UTC_TIMESTAMP() WHERE id = ?", [$id]);
        });
        journaliser('lead_relance', 'leads', $id, 'Canal : ' . canal_courrier());
        flash('succes', 'Relance envoyée à ' . $lead['email'] . (canal_courrier() === 'simule' ? ' (consignée dans storage/logs/mailer.log).' : '.'));
    }
    retour_admin('journal', ['onglet' => 'leads']);
}

function action_lead_statut(): never
{
    exiger_role('admin');
    $id = entree_entier('lead_id') ?? 0;
    $statut = entree_choix('statut', ['interesse', 'non_interesse', 'desabonne']);
    if ($statut) {
        requete('UPDATE leads SET statut = ? WHERE id = ?', [$statut, $id]);
        journaliser('lead_' . $statut, 'leads', $id);
        flash('succes', 'Statut du lead mis à jour.');
    }
    retour_admin('journal', ['onglet' => 'leads']);
}

function action_signalement_traiter(): never
{
    exiger_role('admin');
    $id = entree_entier('signalement_id') ?? 0;
    $decision = entree_choix('decision', ['traite', 'rejete', 'suspendre']);
    $s = ligne('SELECT s.*, b.code_zaka FROM signalements s JOIN biens b ON b.id = s.bien_id WHERE s.id = ?', [$id]);
    if (!$s || $decision === null) {
        retour_admin('tableau');
    }
    transaction(static function () use ($s, $decision, $id): void {
        requete('UPDATE signalements SET statut = ? WHERE id = ?', [$decision === 'rejete' ? 'rejete' : 'traite', $id]);
        if ($decision === 'suspendre') {
            requete("UPDATE biens SET statut = 'archive' WHERE id = ? AND statut IN ('publie','en_attente')", [$s['bien_id']]);
        }
    });
    journaliser('signalement_' . $decision, 'signalements', $id, $s['code_zaka'] . ($decision === 'suspendre' ? ' — annonce retirée du catalogue' : ''));
    flash('succes', $decision === 'suspendre' ? 'Annonce retirée du catalogue à titre conservatoire.' : 'Signalement clôturé.');
    retour_admin('tableau');
}
