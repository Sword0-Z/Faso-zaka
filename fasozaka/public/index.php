<?php
declare(strict_types=1);

/**
 * FasoZaka — Contrôleur frontal
 * public/index.php
 *
 * - GET  index.php?page=XXXX      → affiche une vue (contrôle du rôle)
 * - POST index.php (champ action) → exécute une action (CSRF + rôle) puis redirige
 * - La console d'administration n'existe qu'à l'adresse index.php?page=<ADMIN_CHEMIN>
 */

require dirname(__DIR__) . '/app/bootstrap.php';

foreach (glob(DOSSIER_APP . '/Actions/*.php') ?: [] as $fichierAction) {
    require $fichierAction;
}

/* =============================================================================
   1. TABLES DE ROUTAGE
   ============================================================================= */

// Pages : vue, titre, carte Leaflet, rôles autorisés (vide = public)
$routes = [
    'accueil'                 => ['public/accueil.php',          'Accueil',                       false, []],
    'catalogue'               => ['public/catalogue.php',        'Catalogue des biens certifiés', true,  []],
    'fiche_bien'              => ['public/fiche-bien.php',       'Fiche du bien',                 true,  []],
    'actualites'              => ['public/actualites.php',       'Actualités foncières',          false, []],
    'equipe'                  => ['public/equipe.php',           'Équipe fondatrice',             false, []],
    'auth'                    => ['public/auth.php',             'Connexion et inscription',      false, []],
    'client_dashboard'        => ['client/dashboard.php',        'Mon espace client',             false, ['client']],
    'client_reservation'      => ['client/reservation.php',      'Consignation sous séquestre',   false, ['client']],
    'client_recu'             => ['client/recu.php',             'Attestation de séquestre',      false, ['client']],
    'agent_missions'          => ['agent/missions.php',          'Missions terrain',              true,  ['agent']],
    'agent_rapport'           => ['agent/rapport.php',           "Rapport d'audit terrain",       false, ['agent']],
    'proprietaire_biens'      => ['proprietaire/mes-biens.php',  'Mes biens',                     false, ['proprietaire']],
    'proprietaire_formulaire' => ['proprietaire/formulaire.php', 'Déposer une annonce',           true,  ['proprietaire']],
];

// Vues de la console cachée
$vuesAdmin = [
    'connexion'  => ['admin/connexion.php',   'Accès restreint'],
    'tableau'    => ['admin/dashboard.php',   'Console'],
    'operations' => ['admin/operations.php',  'Visites & séquestre'],
    'gestion'    => ['admin/gestion.php',     'Utilisateurs & contenus'],
    'journal'    => ['admin/audit-leads.php', "Journal d'audit & leads"],
];

// Actions POST : nom => fonction (le contrôle de rôle est fait dans chaque fonction)
$actions = [
    'connexion' => 'action_connexion', 'inscription' => 'action_inscription', 'deconnexion' => 'action_deconnexion',
    'admin_connexion' => 'action_admin_connexion', 'installation' => 'action_installation',
    'lead' => 'action_lead', 'signalement' => 'action_signalement',
    'visite_demander' => 'action_visite_demander', 'visite_annuler' => 'action_visite_annuler',
    'reservation_creer' => 'action_reservation_creer', 'paiement_confirmer' => 'action_paiement_confirmer',
    'reservation_annuler' => 'action_reservation_annuler', 'cles_confirmer' => 'action_cles_confirmer',
    'bien_enregistrer' => 'action_bien_enregistrer', 'bien_archiver' => 'action_bien_archiver',
    'bien_republier' => 'action_bien_republier', 'bien_supprimer' => 'action_bien_supprimer',
    'photo_supprimer' => 'action_photo_supprimer', 'photo_couverture' => 'action_photo_couverture',
    'verification_soumettre' => 'action_verification_soumettre', 'visite_prendre' => 'action_visite_prendre',
    'visite_rapport' => 'action_visite_rapport',
    'bien_moderer' => 'action_bien_moderer', 'visite_assigner' => 'action_visite_assigner',
    'visite_decider' => 'action_visite_decider', 'reservation_rembourser' => 'action_reservation_rembourser',
    'utilisateur_creer' => 'action_utilisateur_creer', 'utilisateur_basculer' => 'action_utilisateur_basculer',
    'quartier_ajouter' => 'action_quartier_ajouter', 'actualite_creer' => 'action_actualite_creer',
    'actualite_basculer' => 'action_actualite_basculer', 'membre_ajouter' => 'action_membre_ajouter',
    'membre_basculer' => 'action_membre_basculer', 'membre_supprimer' => 'action_membre_supprimer',
    'lead_relancer' => 'action_lead_relancer', 'lead_statut' => 'action_lead_statut',
    'signalement_traiter' => 'action_signalement_traiter',
];

/* =============================================================================
   2. RENDU D'UNE VUE DANS LE LAYOUT
   ============================================================================= */
function afficher(string $vue, string $titrePage, bool $carte, string $page): never
{
    $titre = $titrePage . ' — FasoZaka';
    $avecCarte = $carte;
    $espace = null;
    $estAdmin = str_starts_with($vue, 'admin/');

    ob_start();
    try {
        require DOSSIER_APP . '/Views/' . $vue;
    } catch (PageIntrouvable) {
        ob_end_clean();
        afficher('public/404.php', 'Page introuvable', false, '404');
    }
    $contenu = (string) ob_get_clean();
    require DOSSIER_APP . '/Views/layouts/base.php';
    exit;
}

/* =============================================================================
   3. TRAITEMENT DE LA REQUÊTE
   ============================================================================= */
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

try {
    $page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'accueil';
    $cheminAdmin = config('ADMIN_CHEMIN');

    // Plateforme vierge : tant que le premier administrateur n'existe pas, seule l'installation est accessible
    if (!installation_terminee() && !in_array($page, ['installation', 'fichier'], true) && ($_POST['action'] ?? '') !== 'installation') {
        rediriger(lien('installation'));
    }

    /* ----- Actions POST ----- */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Fichier trop volumineux : PHP vide $_POST
        if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            flash('danger', 'Envoi trop volumineux pour le serveur (limite post_max_size de PHP).');
            rediriger($_SERVER['HTTP_REFERER'] ?? lien('accueil'));
        }
        verifier_csrf();
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if (!isset($actions[$action])) {
            page_introuvable();
        }
        $actions[$action]();
    }

    restaurer_saisie();

    /* ----- Routes spéciales ----- */
    if ($page === 'fichier') {
        servir_media(entree('type', 'get'), entree('nom', 'get'));
    }
    if ($page === 'installation') {
        if (installation_terminee()) {
            page_introuvable();
        }
        afficher('public/installation.php', 'Installation', false, 'installation');
    }

    /* ----- Console d'administration cachée ----- */
    if ($cheminAdmin !== '' && hash_equals($cheminAdmin, $page)) {
        $vue = is_string($_GET['vue'] ?? null) && isset($vuesAdmin[$_GET['vue']]) ? $_GET['vue'] : 'tableau';
        if (role_actuel() !== 'admin') {
            $vue = 'connexion';
        }
        [$fichier, $titreAdmin] = $vuesAdmin[$vue];
        header('X-Robots-Tag: noindex, nofollow');
        afficher($fichier, $titreAdmin, false, 'admin_' . $vue);
    }

    /* ----- Pages publiques et espaces ----- */
    if (!isset($routes[$page])) {
        page_introuvable();
    }
    [$fichier, $titrePage, $carte, $roles] = $routes[$page];
    if ($roles) {
        exiger_role(...$roles);
    }
    if ($page === 'auth' && est_connecte()) {
        rediriger(lien(page_accueil_role(role_actuel())));
    }
    afficher($fichier, $titrePage, $carte, $page);
} catch (PageIntrouvable) {
    restaurer_saisie();
    afficher('public/404.php', 'Page introuvable', false, '404');
}
