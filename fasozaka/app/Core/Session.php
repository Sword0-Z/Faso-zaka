<?php
declare(strict_types=1);

/**
 * FasoZaka — Session, authentification, CSRF et messages flash
 * app/Core/Session.php
 */

const TENTATIVES_MAX = 5;          // échecs de connexion avant verrouillage
const DUREE_VERROU_MINUTES = 15;   // durée du verrouillage du compte
const DUREE_INACTIVITE = 7200;     // déconnexion après 2 h d'inactivité

function demarrer_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('FASOZAKA');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    // Expiration après inactivité
    $maintenant = time();
    if (isset($_SESSION['derniere_activite']) && $maintenant - $_SESSION['derniere_activite'] > DUREE_INACTIVITE) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['derniere_activite'] = $maintenant;
}

/* -----------------------------------------------------------------------------
   Utilisateur connecté
   ----------------------------------------------------------------------------- */

/** Retourne l'utilisateur connecté (rechargé depuis la base, une fois par requête). */
function utilisateur(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $id = $_SESSION['utilisateur_id'] ?? null;
    if (!$id) {
        return $cache = null;
    }
    $u = ligne('SELECT id, nom, prenom, telephone, email, role, ville, est_actif, cree_le FROM utilisateurs WHERE id = ?', [$id]);
    if ($u === null || !(int) $u['est_actif']) {
        unset($_SESSION['utilisateur_id']);
        return $cache = null;
    }
    return $cache = $u;
}

function role_actuel(): string
{
    return utilisateur()['role'] ?? 'visiteur';
}

function est_connecte(): bool
{
    return utilisateur() !== null;
}

/** Ouvre la session pour un utilisateur (régénère l'identifiant de session). */
function ouvrir_session(int $idUtilisateur): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur_id'] = $idUtilisateur;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function fermer_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/**
 * Tente une connexion. Gère le verrouillage après échecs répétés.
 * Retourne l'utilisateur ou un message d'erreur.
 * $roleAdmin : true pour la console cachée (seuls les admins), false pour le site public (admins refusés).
 */
function tenter_connexion(string $identifiant, string $motDePasse, bool $roleAdmin): array|string
{
    $identifiant = trim($identifiant);
    $telephone = normaliser_telephone($identifiant);
    $u = ligne(
        'SELECT * FROM utilisateurs WHERE email = ? OR telephone = ? LIMIT 1',
        [mb_strtolower($identifiant), $telephone ?? '__']
    );
    $erreurGenerique = 'Identifiant ou mot de passe incorrect.';

    if ($u === null) {
        password_verify($motDePasse, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // temps constant
        return $erreurGenerique;
    }

    // L'administration n'est accessible que par l'adresse cachée, et inversement.
    if (($u['role'] === 'admin') !== $roleAdmin) {
        journaliser('connexion_refusee', 'utilisateurs', (int) $u['id'], 'Tentative de connexion par la mauvaise interface', (int) $u['id']);
        return $erreurGenerique;
    }

    if (!(int) $u['est_actif']) {
        return 'Ce compte est désactivé. Contactez l’assistance FasoZaka.';
    }

    if ($u['verrouille_jusqu_a'] !== null && strtotime($u['verrouille_jusqu_a'] . ' UTC') > time()) {
        $minutes = (int) ceil((strtotime($u['verrouille_jusqu_a'] . ' UTC') - time()) / 60);
        return "Compte temporairement verrouillé après plusieurs échecs. Réessayez dans {$minutes} min.";
    }

    if (!password_verify($motDePasse, $u['mot_de_passe'])) {
        $echecs = (int) $u['tentatives_echouees'] + 1;
        if ($echecs >= TENTATIVES_MAX) {
            requete('UPDATE utilisateurs SET tentatives_echouees = 0, verrouille_jusqu_a = UTC_TIMESTAMP() + INTERVAL ? MINUTE WHERE id = ?', [DUREE_VERROU_MINUTES, $u['id']]);
            journaliser('compte_verrouille', 'utilisateurs', (int) $u['id'], TENTATIVES_MAX . ' échecs de connexion consécutifs', (int) $u['id']);
            return 'Trop de tentatives : compte verrouillé ' . DUREE_VERROU_MINUTES . ' minutes.';
        }
        requete('UPDATE utilisateurs SET tentatives_echouees = ? WHERE id = ?', [$echecs, $u['id']]);
        return $erreurGenerique;
    }

    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
        requete('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?', [password_hash($motDePasse, PASSWORD_DEFAULT), $u['id']]);
    }
    requete('UPDATE utilisateurs SET tentatives_echouees = 0, verrouille_jusqu_a = NULL WHERE id = ?', [$u['id']]);
    ouvrir_session((int) $u['id']);
    journaliser('connexion', 'utilisateurs', (int) $u['id'], 'Connexion réussie (' . $u['role'] . ')');
    return $u;
}

/* -----------------------------------------------------------------------------
   Contrôle d'accès
   ----------------------------------------------------------------------------- */

/** Exige un des rôles donnés ; sinon redirige vers la connexion (ou 404 pour l'admin). */
function exiger_role(string ...$roles): array
{
    $u = utilisateur();
    if ($u !== null && in_array($u['role'], $roles, true)) {
        return $u;
    }
    if (in_array('admin', $roles, true) && count($roles) === 1) {
        page_introuvable();
    }
    if ($u === null) {
        $_SESSION['apres_connexion'] = $_SERVER['REQUEST_URI'] ?? null;
        flash('info', 'Connectez-vous pour accéder à cette page.');
        rediriger(lien('auth'));
    }
    flash('danger', 'Cette page est réservée à un autre profil.');
    rediriger(lien(page_accueil_role($u['role'])));
}

function page_accueil_role(string $role): string
{
    return match ($role) {
        'client'       => 'client_dashboard',
        'proprietaire' => 'proprietaire_biens',
        'agent'        => 'agent_missions',
        'admin'        => config('ADMIN_CHEMIN'),
        default        => 'accueil',
    };
}

/** Réponse 404 neutre (utilisée aussi pour masquer l'administration). */
function page_introuvable(): never
{
    http_response_code(404);
    $GLOBALS['page_404'] = true;
    throw new PageIntrouvable();
}

final class PageIntrouvable extends RuntimeException
{
}

/* -----------------------------------------------------------------------------
   Protection CSRF
   ----------------------------------------------------------------------------- */
function csrf_jeton(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_jeton(), ENT_QUOTES) . '">';
}

function verifier_csrf(): void
{
    $jeton = $_POST['_csrf'] ?? '';
    if (!is_string($jeton) || !hash_equals(csrf_jeton(), $jeton)) {
        http_response_code(419);
        flash('danger', 'Votre session a expiré. Merci de renvoyer le formulaire.');
        rediriger($_SERVER['HTTP_REFERER'] ?? lien('accueil'));
    }
}

/* -----------------------------------------------------------------------------
   Messages flash, anciennes valeurs et redirections
   ----------------------------------------------------------------------------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashs(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Mémorise les valeurs saisies et les erreurs pour réafficher un formulaire. */
function memoriser_saisie(array $erreurs): void
{
    $saisie = $_POST;
    unset($saisie['_csrf'], $saisie['mot_de_passe'], $saisie['mot_de_passe_confirmation'], $saisie['code']);
    $_SESSION['ancien'] = $saisie;
    $_SESSION['erreurs'] = $erreurs;
}

/** Valeur précédemment saisie (après une erreur de validation). */
function ancien(string $cle, string $defaut = ''): string
{
    $v = $GLOBALS['ANCIEN'][$cle] ?? $defaut;
    return is_scalar($v) ? (string) $v : $defaut;
}

function erreur_champ(string $cle): string
{
    $message = $GLOBALS['ERREURS'][$cle] ?? null;
    return $message ? '<p class="form-erreur" style="display:block">' . htmlspecialchars($message) . '</p>' : '';
}

function classe_erreur(string $cle): string
{
    return isset($GLOBALS['ERREURS'][$cle]) ? ' invalide' : '';
}

/** Récupère (une seule fois) la saisie mémorisée pour la requête GET suivante. */
function restaurer_saisie(): void
{
    $GLOBALS['ANCIEN'] = $_SESSION['ancien'] ?? [];
    $GLOBALS['ERREURS'] = $_SESSION['erreurs'] ?? [];
    unset($_SESSION['ancien'], $_SESSION['erreurs']);
}

function rediriger(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Retour au formulaire avec erreurs et saisie conservée. */
function retour_avec_erreurs(array $erreurs, string $url, ?string $message = null): never
{
    memoriser_saisie($erreurs);
    flash('danger', $message ?? 'Le formulaire contient des erreurs. Merci de les corriger.');
    rediriger($url);
}
