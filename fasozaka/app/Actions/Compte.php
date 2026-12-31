<?php
declare(strict_types=1);

/**
 * FasoZaka — Actions : connexion, inscription, déconnexion, installation
 * app/Actions/Compte.php
 */

const FICHIER_VERROU_INSTALLATION = DOSSIER_STOCKAGE . '/installation.verrou';

function installation_terminee(): bool
{
    return is_file(FICHIER_VERROU_INSTALLATION);
}

/** Connexion publique (clients, propriétaires, agents). Les administrateurs sont refusés ici. */
function action_connexion(): never
{
    $resultat = tenter_connexion(entree('identifiant'), $_POST['mot_de_passe'] ?? '', false);
    if (is_string($resultat)) {
        retour_avec_erreurs(['identifiant' => $resultat], lien('auth'), $resultat);
    }
    $cible = $_SESSION['apres_connexion'] ?? null;
    unset($_SESSION['apres_connexion']);
    flash('succes', 'Bienvenue, ' . $resultat['prenom'] . ' !');
    rediriger(is_string($cible) && str_starts_with($cible, '/') && !str_contains($cible, '//') ? $cible : lien(page_accueil_role($resultat['role'])));
}

/** Connexion à la console cachée (administrateurs uniquement). */
function action_admin_connexion(): never
{
    $resultat = tenter_connexion(entree('identifiant'), $_POST['mot_de_passe'] ?? '', true);
    if (is_string($resultat)) {
        retour_avec_erreurs(['identifiant' => $resultat], lien_admin('connexion'), $resultat);
    }
    rediriger(lien_admin('tableau'));
}

/** Création d'un compte client ou propriétaire. */
function action_inscription(): never
{
    $retour = lien('auth') . '#inscription';
    $role = entree_choix('role', ['client', 'proprietaire']);
    $nom = entree('nom');
    $prenom = entree('prenom');
    $email = mb_strtolower(entree('email'));
    $telephone = normaliser_telephone(entree('telephone'));
    $ville = entree('ville') ?: 'Ouagadougou';
    $mdp = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['mot_de_passe_confirmation'] ?? '';

    $erreurs = [];
    if ($role === null) {
        $erreurs['role'] = 'Choisissez un type de compte.';
    }
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
        $erreurs['nom'] = 'Nom invalide (2 à 100 caractères).';
    }
    if (mb_strlen($prenom) < 2 || mb_strlen($prenom) > 100) {
        $erreurs['prenom'] = 'Prénom invalide (2 à 100 caractères).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    } elseif (valeur('SELECT 1 FROM utilisateurs WHERE email = ?', [$email])) {
        $erreurs['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
    }
    if ($telephone === null) {
        $erreurs['telephone'] = 'Numéro burkinabè à 8 chiffres attendu.';
    } elseif (valeur('SELECT 1 FROM utilisateurs WHERE telephone = ?', [$telephone])) {
        $erreurs['telephone'] = 'Ce numéro est déjà associé à un compte.';
    }
    if (!in_array($ville, ['Ouagadougou', 'Bobo-Dioulasso', 'Autre'], true)) {
        $ville = 'Autre';
    }
    if (!mot_de_passe_valide($mdp)) {
        $erreurs['mot_de_passe'] = '8 caractères minimum, dont au moins une lettre et un chiffre.';
    } elseif (!hash_equals($mdp, $confirmation)) {
        $erreurs['mot_de_passe_confirmation'] = 'Les deux mots de passe ne correspondent pas.';
    }
    if (empty($_POST['cgu'])) {
        $erreurs['cgu'] = 'Vous devez accepter les conditions générales.';
    }
    if ($erreurs) {
        retour_avec_erreurs($erreurs, $retour);
    }

    $id = inserer('utilisateurs', [
        'nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone, 'email' => $email,
        'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT), 'role' => $role, 'ville' => $ville,
    ]);
    journaliser('inscription', 'utilisateurs', $id, 'Nouveau compte ' . $role, $id);
    ouvrir_session($id);
    flash('succes', 'Votre compte est créé. Bienvenue sur FasoZaka, ' . $prenom . ' !');
    rediriger(lien(page_accueil_role($role)));
}

function action_deconnexion(): never
{
    $u = utilisateur();
    if ($u) {
        journaliser('deconnexion', 'utilisateurs', (int) $u['id']);
    }
    $admin = ($u['role'] ?? '') === 'admin';
    fermer_session();
    flash('info', 'Vous êtes déconnecté.');
    rediriger($admin ? lien_admin('connexion') : lien('accueil'));
}

/**
 * Installation initiale : création du premier compte administrateur.
 * Disponible une seule fois (fichier storage/installation.verrou).
 */
function action_installation(): never
{
    if (installation_terminee()) {
        page_introuvable();
    }
    $nom = entree('nom');
    $prenom = entree('prenom');
    $email = mb_strtolower(entree('email'));
    $telephone = normaliser_telephone(entree('telephone'));
    $mdp = $_POST['mot_de_passe'] ?? '';

    $erreurs = [];
    if (mb_strlen($nom) < 2) {
        $erreurs['nom'] = 'Nom requis.';
    }
    if (mb_strlen($prenom) < 2) {
        $erreurs['prenom'] = 'Prénom requis.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    }
    if ($telephone === null) {
        $erreurs['telephone'] = 'Numéro burkinabè à 8 chiffres attendu.';
    }
    if (mb_strlen($mdp) < 12 || !preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
        $erreurs['mot_de_passe'] = 'Pour l’administrateur : 12 caractères minimum, lettres et chiffres.';
    } elseif (!hash_equals($mdp, $_POST['mot_de_passe_confirmation'] ?? '')) {
        $erreurs['mot_de_passe_confirmation'] = 'Les deux mots de passe ne correspondent pas.';
    }
    if ($erreurs) {
        retour_avec_erreurs($erreurs, lien('installation'));
    }

    $id = transaction(static function () use ($nom, $prenom, $email, $telephone, $mdp): int {
        // Le schéma livré contient un administrateur de démonstration sans mot de passe connu : on le retire.
        requete("DELETE FROM utilisateurs WHERE role = 'admin' AND id NOT IN (SELECT utilisateur_id FROM journal_actions WHERE utilisateur_id IS NOT NULL)");
        requete('DELETE FROM utilisateurs WHERE email = ? OR telephone = ?', [$email, $telephone]);
        return inserer('utilisateurs', [
            'nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone, 'email' => $email,
            'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT), 'role' => 'admin',
        ]);
    });

    if (!is_dir(DOSSIER_STOCKAGE)) {
        mkdir(DOSSIER_STOCKAGE, 0775, true);
    }
    file_put_contents(FICHIER_VERROU_INSTALLATION, 'Installation terminée le ' . date('c') . PHP_EOL);
    journaliser('installation', 'utilisateurs', $id, 'Création du premier administrateur', $id);
    ouvrir_session($id);
    flash('succes', 'Installation terminée. Notez bien l’adresse de cette console : elle n’apparaît nulle part sur le site.');
    rediriger(lien_admin('tableau'));
}
