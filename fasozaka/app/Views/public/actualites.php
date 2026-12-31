<?php
declare(strict_types=1);

/**
 * FasoZaka — E04 : Actualités foncières
 * app/Views/public/actualites.php
 *
 * Table `actualites` : communiqués et alertes publiés par l'administration,
 * « nouveau bien » créés automatiquement par le trigger trg_actualite_publication.
 */

$type = entree_choix('type', array_keys(TYPES_ACTUALITE), 'get');
$recherche = mb_substr(entree('q', 'get'), 0, 100);
$idArticle = entree_entier('article', 'get');

$article = $idArticle ? ligne('SELECT a.*, u.prenom, u.nom, u.role, b.code_zaka, b.id AS bien FROM actualites a
    JOIN utilisateurs u ON u.id = a.auteur_id LEFT JOIN biens b ON b.id = a.bien_id
    WHERE a.id = ? AND a.est_publie = 1', [$idArticle]) : null;
if ($idArticle && !$article) {
    page_introuvable();
}

$liste = actualites_publiees($type, $recherche);
$epingle = null;
if (!$type && $recherche === '' && $liste && (int) $liste[0]['est_epingle']) {
    $epingle = array_shift($liste);
}
$auteur = static fn (array $a): string => $a['role'] === 'admin' ? 'Rédaction FasoZaka' : ($a['type_actualite'] === 'nouveau_bien' ? 'Catalogue FasoZaka' : $a['prenom'] . ' ' . $a['nom']);
?>

<?php if ($article): ?>
  <!-- ===================== LECTURE D'UN ARTICLE ===================== -->
  <?php [$libT, $classeT, $iconeT] = TYPES_ACTUALITE[$article['type_actualite']]; $titre = $article['titre'] . ' — FasoZaka'; ?>
  <article class="section">
    <div class="container lecture">
      <nav class="ariane mb-md" aria-label="Fil d'Ariane">
        <a href="<?= e(lien('actualites')) ?>">Actualités</a><span class="material-symbols-outlined">chevron_right</span><span aria-current="page"><?= e($libT) ?></span>
      </nav>
      <span class="badge <?= $classeT ?>"><span class="material-symbols-outlined"><?= $iconeT ?></span><?= e($libT) ?></span>
      <h1 class="titre-lg mt-sm"><?= e($article['titre']) ?></h1>
      <p class="article-meta mt-sm">
        <span class="material-symbols-outlined">calendar_today</span><?= e(date_fr($article['publie_le'], true)) ?>
        <span aria-hidden="true">•</span><span class="material-symbols-outlined">schedule</span><?= duree_lecture($article['contenu']) ?> min de lecture
        <span aria-hidden="true">•</span><strong><?= e($auteur($article)) ?></strong>
      </p>
      <div class="lecture-corps"><?= nl2br(e($article['contenu'])) ?></div>
      <?php if ($article['bien']): ?>
        <a href="<?= e(lien('fiche_bien', ['id' => $article['bien']])) ?>" class="btn btn-vert mt-md"><span class="material-symbols-outlined">home</span>Voir le bien <?= e($article['code_zaka']) ?></a>
      <?php endif; ?>
      <p class="mt-lg"><a href="<?= e(lien('actualites')) ?>" class="lien-fleche"><span class="material-symbols-outlined">arrow_back</span>Toutes les actualités</a></p>
    </div>
  </article>
<?php else: ?>

<section class="page-tete actu-tete">
  <div class="container">
    <span class="etiquette-contour"><span class="material-symbols-outlined">verified_user</span>Veille &amp; réglementation cadastrale BF</span>
    <h1 class="titre-xl">L'Observatoire de l'Habitat Burkinabè</h1>
    <p class="texte-intro">Communiqués, alertes et nouveaux biens certifiés à Ouagadougou et Bobo-Dioulasso.</p>
    <form class="actu-recherche" role="search" method="get" action="index.php">
      <input type="hidden" name="page" value="actualites">
      <?php if ($type): ?><input type="hidden" name="type" value="<?= e($type) ?>"><?php endif; ?>
      <span class="material-symbols-outlined">search</span>
      <label class="sr-only" for="actu-q">Rechercher</label>
      <input type="search" id="actu-q" name="q" value="<?= e($recherche) ?>" placeholder="Rechercher un communiqué, une alerte…">
      <button type="submit" class="btn btn-vert btn-sm">Rechercher</button>
    </form>
  </div>
</section>

<div class="actu-filtres">
  <div class="container">
    <nav class="puces" aria-label="Filtrer par type">
      <a href="<?= e(lien('actualites', $recherche !== '' ? ['q' => $recherche] : [])) ?>" class="puce <?= $type === null ? 'active' : '' ?>">Toutes</a>
      <?php foreach (TYPES_ACTUALITE as $cle => [$lib, , $icone]): ?>
        <a href="<?= e(lien('actualites', array_filter(['type' => $cle, 'q' => $recherche]))) ?>" class="puce <?= $type === $cle ? 'active' : '' ?>"><span class="material-symbols-outlined icone-sm"><?= $icone ?></span><?= e($lib) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<?php if ($epingle): ?>
  <?php [$libT, $classeT, $iconeT] = TYPES_ACTUALITE[$epingle['type_actualite']]; ?>
  <section class="container actu-une-section">
    <article class="actu-une apparait">
      <div class="article-visuel actu-une-media type-<?= e($epingle['type_actualite']) ?>">
        <span class="material-symbols-outlined"><?= $iconeT ?></span>
        <span class="badge badge-blanc actu-une-pastille"><span class="material-symbols-outlined">push_pin</span>À la une</span>
      </div>
      <div class="actu-une-corps">
        <span class="badge <?= $classeT ?>" style="align-self:flex-start"><?= e($libT) ?></span>
        <h2 class="actu-une-titre"><?= e($epingle['titre']) ?></h2>
        <p class="article-meta"><span class="material-symbols-outlined">calendar_today</span><?= e(date_fr($epingle['publie_le'])) ?> <span aria-hidden="true">•</span> <?= duree_lecture($epingle['contenu']) ?> min <span aria-hidden="true">•</span> <strong><?= e($auteur($epingle)) ?></strong></p>
        <p class="texte-doux article-extrait"><?= e($epingle['contenu']) ?></p>
        <div class="actu-une-pied"><a href="<?= e(lien('actualites', ['article' => $epingle['id']])) ?>" class="lien-fleche">Lire la suite<span class="material-symbols-outlined">arrow_forward</span></a></div>
      </div>
    </article>
  </section>
<?php endif; ?>

<section class="section" style="padding-top:2.5rem">
  <div class="container">
    <?php if ($liste): ?>
      <div class="grille grille-3">
        <?php foreach ($liste as $a): ?>
          <?php [$libT, $classeT, $iconeT] = TYPES_ACTUALITE[$a['type_actualite']]; ?>
          <article class="article-carte">
            <a href="<?= e(lien('actualites', ['article' => $a['id']])) ?>" class="article-visuel type-<?= e($a['type_actualite']) ?>" tabindex="-1" aria-hidden="true">
              <span class="material-symbols-outlined"><?= $iconeT ?></span>
              <span class="badge badge-blanc article-type"><?= e($libT) ?></span>
            </a>
            <div class="article-corps">
              <p class="article-meta"><span class="material-symbols-outlined">calendar_today</span><?= e(date_fr($a['publie_le'])) ?> <span aria-hidden="true">•</span> <?= duree_lecture($a['contenu']) ?> min</p>
              <h3 class="article-titre"><a href="<?= e(lien('actualites', ['article' => $a['id']])) ?>"><?= e($a['titre']) ?></a></h3>
              <p class="article-extrait"><?= e($a['contenu']) ?></p>
              <a href="<?= e(lien('actualites', ['article' => $a['id']])) ?>" class="lien-fleche">Lire<span class="material-symbols-outlined">arrow_forward</span></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php elseif (!$epingle): ?>
      <?= etat_vide('newspaper', $recherche !== '' || $type ? 'Aucune actualité pour cette recherche' : 'Aucune actualité publiée pour le moment',
          'Les communiqués officiels et les nouveaux biens certifiés apparaîtront ici.') ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Abonnement (lead, source « footer ») -->
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="bandeau-cta motif-topo texte-centre">
      <span class="bandeau-cta-etiquette"><span class="material-symbols-outlined">mark_email_unread</span>Veille juridique FasoZaka</span>
      <h2 class="titre-lg" style="max-width:720px;margin-inline:auto">Recevez nos communiqués et alertes par e-mail</h2>
      <form class="abonnement-form mt-lg" method="post" action="index.php" data-valider>
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="lead">
        <input type="hidden" name="source" value="footer">
        <div class="form-group">
          <label class="sr-only" for="abo-email">E-mail</label>
          <input type="email" id="abo-email" name="email" class="form-control" placeholder="Votre adresse e-mail" required maxlength="191">
        </div>
        <button type="submit" class="btn btn-primary btn-lg">S'abonner gratuitement</button>
        <label class="form-group form-check bandeau-cta-note alerte-consentement"><input type="checkbox" name="consentement" value="1" required><span>J’accepte de recevoir les e-mails FasoZaka (Loi N°001-2021/AN).</span></label>
      </form>
    </div>
  </div>
</section>
