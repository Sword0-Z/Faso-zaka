<?php
declare(strict_types=1);

/**
 * FasoZaka — Layout commun (en-tête, tiroir mobile, messages, pied de page)
 * app/Views/layouts/base.php
 *
 * Variables : $page, $titre, $avecCarte, $contenu, $espace (optionnel), $estAdmin.
 * L'administration n'est jamais mentionnée dans l'interface publique.
 */

$u = utilisateur();
$role = $u['role'] ?? 'visiteur';

// Sous-navigation des espaces connectés
$menusEspaces = [
    'client' => [
        [lien('client_dashboard'), 'client_dashboard', 'dashboard', 'Tableau de bord'],
        [lien('catalogue'), 'catalogue', 'travel_explore', 'Trouver un bien'],
    ],
    'proprietaire' => [
        [lien('proprietaire_biens'), 'proprietaire_biens', 'home_work', 'Mes biens'],
        [lien('proprietaire_formulaire'), 'proprietaire_formulaire', 'add_home', 'Déposer une annonce'],
    ],
    'agent' => [
        [lien('agent_missions'), 'agent_missions', 'pin_drop', 'Missions terrain'],
    ],
    'admin' => [
        [lien_admin('tableau'), 'admin_tableau', 'monitoring', 'Console'],
        [lien_admin('operations'), 'admin_operations', 'videocam', 'Visites & séquestre'],
        [lien_admin('gestion'), 'admin_gestion', 'manage_accounts', 'Utilisateurs & contenus'],
        [lien_admin('journal'), 'admin_journal', 'policy', 'Journal & leads'],
    ],
];

$navPublique = [
    ['accueil', 'Accueil', ['accueil']],
    ['catalogue', 'Catalogue des biens', ['catalogue', 'fiche_bien']],
    ['actualites', 'Actualités', ['actualites']],
    ['equipe', 'Équipe', ['equipe']],
];
$vueCarte = ($_GET['vue'] ?? '') === 'carte' && $page === 'catalogue';
$lienEspace = $u ? ($role === 'admin' ? lien_admin('tableau') : lien(page_accueil_role($role))) : null;
$messages = flashs();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="FasoZaka — Plateforme immobilière et cadastrale certifiée du Burkina Faso : biens vérifiés sur le terrain, visites vidéo et paiement sous séquestre.">
  <meta name="theme-color" content="#062B28">
  <?php if (!empty($estAdmin)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
  <title><?= e($titre) ?></title>
  <!-- Active les animations d'apparition seulement si JavaScript fonctionne -->
  <script>document.documentElement.classList.add('anim');</script>
  <?php if (in_array($page, ['accueil', 'equipe'], true)): ?>
  <link rel="preload" as="image" href="assets/img/banniere-fasozaka.jpg" media="(min-width: 768px)">
  <link rel="preload" as="image" href="assets/img/banniere-fasozaka-mobile.jpg" media="(max-width: 767px)">
  <?php endif; ?>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0&display=block">
  <?php if ($avecCarte): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <?php endif; ?>
  <link rel="stylesheet" href="assets/css/tokens.css">
  <link rel="stylesheet" href="assets/css/composants.css">
  <link rel="stylesheet" href="assets/css/layout.css">
</head>
<body class="page-<?= e($page) ?> role-<?= e($role) ?>">

  <!-- ===========================================================================
       EN-TÊTE
       =========================================================================== -->
  <header class="zk-header">
    <div class="container">
      <a href="<?= e(lien('accueil')) ?>" class="zk-marque" aria-label="FasoZaka — Accueil">
        <span class="zk-logo"><span class="material-symbols-outlined">roofing</span></span>
        <span class="zk-marque-texte">
          <span class="zk-marque-nom">FasoZaka</span>
          <span class="zk-marque-sous">Cadastre &amp; Habitat BF</span>
        </span>
      </a>

      <nav class="zk-nav" aria-label="Navigation principale">
        <?php foreach ($navPublique as [$cible, $libelle, $actives]): ?>
          <a href="<?= e(lien($cible)) ?>" class="zk-nav-lien <?= in_array($page, $actives, true) && !($cible === 'catalogue' && $vueCarte) ? 'active' : '' ?>"><?= e($libelle) ?></a>
          <?php if ($cible === 'catalogue'): ?>
            <a href="<?= e(lien('catalogue', ['vue' => 'carte'])) ?>" class="zk-nav-lien <?= $vueCarte ? 'active' : '' ?>">Carte interactive</a>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>

      <div class="zk-actions">
        <button type="button" id="btn-donnees" class="btn-donnees" aria-pressed="false" title="Mode Données réduites : masque les images et les animations">
          <span class="material-symbols-outlined">data_saver_on</span>
          <span class="btn-donnees-libelle">Données réduites</span>
        </button>

        <?php if ($u === null): ?>
          <a href="<?= e(lien('auth')) ?>#inscription" class="btn btn-outline btn-sm masquer-nav">Déposer une annonce</a>
          <a href="<?= e(lien('auth')) ?>" class="btn btn-vert btn-sm masquer-nav">
            <span class="material-symbols-outlined">shield_person</span>Connexion / S'inscrire
          </a>
        <?php else: ?>
          <a href="<?= e($lienEspace) ?>" class="zk-utilisateur" title="Mon espace">
            <?= avatar($u, 'avatar-sm') ?>
            <span class="zk-utilisateur-texte">
              <span class="zk-utilisateur-nom"><?= e($u['prenom'] . ' ' . $u['nom']) ?></span><br>
              <span class="zk-utilisateur-role"><?= e(libelle_role($role)) ?></span>
            </span>
          </a>
          <form method="post" action="index.php" class="masquer-nav">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="deconnexion">
            <button type="submit" class="btn-icone" title="Se déconnecter" aria-label="Se déconnecter"><span class="material-symbols-outlined">logout</span></button>
          </form>
        <?php endif; ?>

        <button type="button" class="zk-burger" data-tiroir-ouvrir aria-label="Ouvrir le menu" aria-expanded="false" aria-controls="tiroir">
          <span class="material-symbols-outlined">menu</span>
        </button>
      </div>
    </div>
  </header>

  <!-- ===========================================================================
       TIROIR MOBILE
       =========================================================================== -->
  <div class="tiroir-voile" data-tiroir-fermer></div>
  <aside class="tiroir" id="tiroir" aria-label="Menu mobile" aria-hidden="true">
    <div class="tiroir-entete">
      <span class="zk-marque">
        <span class="zk-logo"><span class="material-symbols-outlined">roofing</span></span>
        <span class="zk-marque-nom">FasoZaka</span>
      </span>
      <button type="button" class="btn-icone" data-tiroir-fermer aria-label="Fermer le menu"><span class="material-symbols-outlined">close</span></button>
    </div>

    <p class="tiroir-titre">Navigation</p>
    <ul class="tiroir-liens">
      <li><a href="<?= e(lien('accueil')) ?>" class="<?= $page === 'accueil' ? 'active' : '' ?>"><span class="material-symbols-outlined">home</span>Accueil</a></li>
      <li><a href="<?= e(lien('catalogue')) ?>" class="<?= in_array($page, ['catalogue', 'fiche_bien'], true) && !$vueCarte ? 'active' : '' ?>"><span class="material-symbols-outlined">apartment</span>Catalogue des biens</a></li>
      <li><a href="<?= e(lien('catalogue', ['vue' => 'carte'])) ?>" class="<?= $vueCarte ? 'active' : '' ?>"><span class="material-symbols-outlined">map</span>Carte interactive</a></li>
      <li><a href="<?= e(lien('actualites')) ?>" class="<?= $page === 'actualites' ? 'active' : '' ?>"><span class="material-symbols-outlined">newspaper</span>Actualités</a></li>
      <li><a href="<?= e(lien('equipe')) ?>" class="<?= $page === 'equipe' ? 'active' : '' ?>"><span class="material-symbols-outlined">groups</span>Équipe</a></li>
    </ul>

    <?php if ($u !== null && isset($menusEspaces[$role])): ?>
      <p class="tiroir-titre">Mon espace</p>
      <ul class="tiroir-liens">
        <?php foreach ($menusEspaces[$role] as [$url, $cle, $icone, $libelle]): ?>
          <li><a href="<?= e($url) ?>" class="<?= $page === $cle ? 'active' : '' ?>"><span class="material-symbols-outlined"><?= e($icone) ?></span><?= e($libelle) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <div class="tiroir-pied">
      <?php if ($u === null): ?>
        <a href="<?= e(lien('auth')) ?>" class="btn btn-vert btn-full">Connexion / S'inscrire</a>
        <a href="<?= e(lien('auth')) ?>#inscription" class="btn btn-outline btn-full">Déposer une annonce</a>
      <?php else: ?>
        <form method="post" action="index.php">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="deconnexion">
          <button type="submit" class="btn btn-light btn-full"><span class="material-symbols-outlined">logout</span>Se déconnecter</button>
        </form>
      <?php endif; ?>
    </div>
  </aside>

  <!-- ===========================================================================
       CONTENU
       =========================================================================== -->
  <main id="contenu">
    <?php if ($espace !== null && $u !== null): ?>
      <section class="espace-tete motif-topo">
        <div class="container">
          <div class="espace-tete-ligne">
            <div class="espace-identite">
              <?= avatar($u) ?>
              <div>
                <div class="espace-role"><span class="material-symbols-outlined">verified_user</span><?= $role === 'admin' ? 'Console d’administration' : 'Espace ' . e(libelle_role($role)) ?></div>
                <h1><?= e($espace['titre']) ?></h1>
                <?php if (!empty($espace['sous_titre'])): ?><p class="espace-sous"><?= e($espace['sous_titre']) ?></p><?php endif; ?>
              </div>
            </div>
            <?php if (!empty($espace['actions'])): ?><div class="flex flex-wrap gap-sm"><?= $espace['actions'] ?></div><?php endif; ?>
          </div>
          <?php if (isset($menusEspaces[$role])): ?>
            <nav class="espace-nav" aria-label="Navigation de l'espace">
              <?php foreach ($menusEspaces[$role] as [$url, $cle, $icone, $libelle]): ?>
                <a href="<?= e($url) ?>" class="<?= $page === $cle || ($espace['onglet'] ?? '') === $cle ? 'active' : '' ?>"><span class="material-symbols-outlined"><?= e($icone) ?></span><?= e($libelle) ?></a>
              <?php endforeach; ?>
            </nav>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <?= $contenu ?>
  </main>

  <!-- ===========================================================================
       PIED DE PAGE
       =========================================================================== -->
  <footer class="zk-footer">
    <div class="container">
      <div class="zk-footer-grille">
        <div>
          <a href="<?= e(lien('accueil')) ?>" class="zk-marque">
            <span class="zk-logo"><span class="material-symbols-outlined">roofing</span></span>
            <span class="zk-marque-nom">FasoZaka</span>
          </a>
          <p class="zk-footer-desc">Tiers de confiance immobilier et cadastral au Burkina Faso : biens vérifiés sur le terrain, visites vidéo géolocalisées et paiement sous séquestre.</p>
          <div class="zk-footer-contact">
            <span><span class="material-symbols-outlined">location_on</span>Ouagadougou · Bobo-Dioulasso</span>
            <span><span class="material-symbols-outlined">mail</span><?= e(config('MAILER_FROM', 'contact@fasozaka.bf')) ?></span>
          </div>
        </div>
        <div>
          <h2 class="zk-footer-titre">Liens rapides</h2>
          <ul class="zk-footer-liens">
            <li><a href="<?= e(lien('catalogue')) ?>">Catalogue des biens</a></li>
            <li><a href="<?= e(lien('catalogue', ['vue' => 'carte'])) ?>">Carte interactive</a></li>
            <li><a href="<?= e(lien('actualites')) ?>">Actualités foncières</a></li>
            <li><a href="<?= e(lien('equipe')) ?>">Équipe fondatrice</a></li>
          </ul>
        </div>
        <div>
          <h2 class="zk-footer-titre">Pôles couverts</h2>
          <ul class="zk-footer-liens">
            <?php foreach (villes() as $ville): ?>
              <li><a href="<?= e(lien('catalogue', ['ville' => $ville])) ?>"><?= e($ville) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div>
          <h2 class="zk-footer-titre">Mon compte</h2>
          <ul class="zk-footer-liens">
            <?php if ($u === null): ?>
              <li><a href="<?= e(lien('auth')) ?>">Connexion</a></li>
              <li><a href="<?= e(lien('auth')) ?>#inscription">Créer un compte</a></li>
            <?php else: ?>
              <li><a href="<?= e($lienEspace) ?>">Mon espace</a></li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
      <div class="zk-footer-bas">
        <p>&copy; <?= date('Y') ?> FasoZaka Cadastre &amp; Immobilier Burkina Faso.</p>
        <div class="zk-footer-badges">
          <span class="badge-soupcon" title="SEC-01 : politique anti-courtage frauduleux"><span class="material-symbols-outlined">verified_user</span>ZK-SOUPÇON-ZÉRO</span>
          <span>Loi N°001-2021/AN</span>
        </div>
      </div>
    </div>
  </footer>

  <!-- Messages de retour du serveur -->
  <?php if ($messages): ?>
    <div class="toasts" role="status" aria-live="polite">
      <?php foreach ($messages as $m): ?>
        <div class="toast <?= e($m['type']) ?>" data-serveur>
          <span class="material-symbols-outlined"><?= ['succes' => 'check_circle', 'danger' => 'error'][$m['type']] ?? 'info' ?></span>
          <span><?= e($m['message']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($avecCarte): ?>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script src="assets/js/carte.js"></script>
  <?php endif; ?>
  <script src="assets/js/animations.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
