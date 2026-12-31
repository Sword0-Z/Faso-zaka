<?php
declare(strict_types=1);

/**
 * FasoZaka — E01 : Page d'accueil
 * app/Views/public/accueil.php
 *
 * Toutes les données (biens, chiffres, actualités, quartiers) viennent de la base.
 */

$biensRecents = biens_recents(6);
$chiffres = chiffres_publics();
$articles = actualites_publiees(null, null, 3);
$parVille = quartiers_par_ville();

$garanties = [
    ['qr_code_2', 'Code Zaka géocodé', 'Chaque parcelle et chaque bien bâti reçoit un identifiant unique et des coordonnées GPS relevées sur place.'],
    ['videocam', 'Visites vidéo certifiées', 'Un agent filme le bien sur place, à moins de 300 m vérifiés par GPS ; la vidéo est validée sous 72 heures.'],
    ['account_balance_wallet', 'Séquestre & Mobile Money', 'La caution et le premier loyer sont consignés et ne sont libérés qu’à la remise effective des clés.'],
    ['gpp_good', 'Zéro fausse annonce', 'Aucune annonce n’est publiée sans audit terrain. Les coordonnées personnelles sont interdites dans les annonces.'],
];
$etapes = [
    ['01', 'add_home', 'Publier', 'Le propriétaire dépose son annonce avec photos, repères et position GPS. Un Code Zaka unique lui est attribué.', 'Annonce horodatée'],
    ['02', 'pin_drop', 'Vérifier', 'Un agent accrédité se rend sur place : contrôle GPS dans un rayon de 300 m, titre foncier et état réel du bien.', 'Agent assermenté'],
    ['03', 'videocam', 'Visiter', 'Le client demande une visite vidéo filmée sur place, validée sous 72 h maximum par la modération.', 'Validation sous 72 h'],
    ['04', 'lock', 'Réserver', 'Le client consigne la caution et le premier loyer sous séquestre. Le propriétaire est payé à la remise des clés.', 'Séquestre inviolable'],
];
?>

<!-- 1. HERO ------------------------------------------------------------------>
<section class="hero banniere-photo" aria-label="FasoZaka : un agent présente un logement vérifié à une famille">
  <div class="container hero-contenu">
    <div class="hero-texte">
    <span class="hero-pastille entree" style="--d:0ms"><span class="point point-pulse"></span>Infrastructure foncière souveraine — Burkina Faso</span>
    <h1 class="titre-xl entree" style="--d:120ms">Un logement <span class="hero-accent">vrai</span>, une adresse vraie, un paiement sûr.</h1>
    <p class="hero-intro entree" style="--d:240ms">La plateforme qui certifie chaque bien par le Code Zaka, une visite sur le terrain géolocalisée et un paiement sous séquestre, à Ouagadougou et Bobo-Dioulasso.</p>
    <div class="hero-garanties entree" style="--d:360ms">
      <div class="hero-garantie"><span class="icone-carre sm"><span class="material-symbols-outlined">verified</span></span><div><strong>Biens audités sur place</strong><span>Aucune annonce sans visite d’agent</span></div></div>
      <div class="hero-garantie"><span class="icone-carre sm"><span class="material-symbols-outlined">pin_drop</span></span><div><strong>Certification géocodée</strong><span>Position contrôlée à 300 m près</span></div></div>
      <div class="hero-garantie"><span class="icone-carre sm"><span class="material-symbols-outlined">shield_lock</span></span><div><strong>Fonds sous séquestre</strong><span>Bloqués jusqu’à la remise des clés</span></div></div>
    </div>
    </div>
    <figure class="banniere-cadre entree" style="--d:200ms">
      <img src="assets/img/banniere-fasozaka.jpg" srcset="assets/img/banniere-fasozaka-mobile.jpg 900w, assets/img/banniere-fasozaka.jpg 1600w" sizes="(min-width: 1024px) 50vw, 100vw" width="1600" height="900" alt="Un agent FasoZaka présente un logement vérifié à une famille" fetchpriority="high">
      <figcaption class="banniere-legende"><span class="material-symbols-outlined">verified</span>Visite accompagnée par un agent accrédité</figcaption>
    </figure>
  </div>
</section>

<!-- 2. RECHERCHE RAPIDE ------------------------------------------------------>
<section class="recherche-flottante">
  <div class="container">
    <form class="card recherche-console" action="index.php" method="get" role="search" aria-label="Recherche rapide de biens">
      <input type="hidden" name="page" value="catalogue">
      <div class="recherche-entete">
        <fieldset class="segmente" aria-label="Type d'opération">
          <label class="segmente-choix"><input type="radio" name="operation" value="location" checked><span>Location</span></label>
          <label class="segmente-choix"><input type="radio" name="operation" value="vente"><span>Vente</span></label>
        </fieldset>
        <span class="recherche-maj"><span class="point point-pulse texte-succes"></span><?= fcfa($chiffres['biens_verifies'] ?? 0) ?> bien(s) certifié(s) en ligne</span>
      </div>
      <div class="recherche-champs">
        <div>
          <label class="form-label" for="r-categorie">Catégorie de bien</label>
          <select class="form-select" id="r-categorie" name="categorie">
            <option value="">Toutes les catégories</option>
            <option value="appartement_neuf">Logement neuf</option>
            <option value="appartement_ancien">Logement ancien</option>
            <option value="terrain_vide">Terrain</option>
          </select>
        </div>
        <div>
          <label class="form-label" for="r-quartier">Ville et quartier</label>
          <select class="form-select" id="r-quartier" name="quartier_id">
            <option value="">Tous les quartiers</option>
            <?php foreach ($parVille as $ville => $liste): ?>
              <optgroup label="<?= e($ville) ?>">
                <?php foreach ($liste as $q): ?><option value="<?= (int) $q['id'] ?>"><?= e($q['nom']) ?></option><?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label" for="r-budget">Budget maximum (FCFA)</label>
          <input class="form-control" id="r-budget" name="budget_max" type="number" min="0" step="5000" placeholder="Ex. 150000">
        </div>
        <button type="submit" class="btn btn-vert btn-lg recherche-bouton"><span class="material-symbols-outlined">search</span>Trouver un bien</button>
      </div>
    </form>
  </div>
</section>

<!-- 3. GARANTIES ------------------------------------------------------------->
<section class="section">
  <div class="container">
    <div class="section-tete centre">
      <span class="surtitre">Standards institutionnels</span>
      <h2 class="titre-lg">L'assurance d'une transaction sans surprise</h2>
      <p>Notre protocole technologique et juridique protège les acquéreurs, les locataires et les propriétaires honnêtes.</p>
    </div>
    <div class="grille grille-4">
      <?php foreach ($garanties as [$icone, $titreG, $texte]): ?>
        <article class="card card-pad garantie apparait">
          <span class="icone-carre"><span class="material-symbols-outlined"><?= e($icone) ?></span></span>
          <h3 class="titre-sm"><?= e($titreG) ?></h3>
          <p class="texte-sm texte-doux"><?= e($texte) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. BIENS RÉCENTS --------------------------------------------------------->
<section class="section section-blanche">
  <div class="container">
    <div class="section-tete-ligne">
      <div>
        <span class="surtitre"><span class="material-symbols-outlined icone-sm">verified</span>Sélection certifiée récente</span>
        <h2 class="titre-lg">Biens récents contrôlés sur le terrain</h2>
        <p>Audit physique et juridique effectué avant toute publication.</p>
      </div>
      <?php if ($biensRecents): ?>
        <a href="<?= e(lien('catalogue')) ?>" class="lien-fleche">Voir tout le catalogue<span class="material-symbols-outlined">arrow_forward</span></a>
      <?php endif; ?>
    </div>
    <?php if ($biensRecents): ?>
      <div class="grille grille-3">
        <?php foreach ($biensRecents as $bien): ?><?= carte_bien($bien) ?><?php endforeach; ?>
      </div>
    <?php else: ?>
      <?= etat_vide('home_work', 'Les premières annonces certifiées arrivent bientôt',
          'Chaque bien est visité par un agent avant d’être publié. Propriétaires : soyez les premiers à déposer votre annonce.',
          '<a href="' . e(lien('auth')) . '#inscription" class="btn btn-vert btn-sm">Déposer une annonce</a>') ?>
    <?php endif; ?>
  </div>
</section>

<!-- 5. COMMENT ÇA MARCHE ----------------------------------------------------->
<section class="section">
  <div class="container">
    <div class="section-tete centre">
      <span class="surtitre">Simplicité &amp; rigueur</span>
      <h2 class="titre-lg">Comment fonctionne FasoZaka</h2>
      <p>Quatre étapes pour louer ou acheter en totale sécurité juridique.</p>
    </div>
    <ol class="grille grille-4">
      <?php foreach ($etapes as $i => [$num, $icone, $titreE, $texte, $garantie]): ?>
        <li class="card card-pad etape-carte apparait <?= $i === 1 ? 'card-accent' : '' ?>">
          <div class="etape-carte-haut"><span class="etape-carte-num"><?= e($num) ?></span><span class="material-symbols-outlined icone-lg texte-succes"><?= e($icone) ?></span></div>
          <h3 class="titre-sm"><?= e($titreE) ?></h3>
          <p class="texte-sm texte-doux"><?= e($texte) ?></p>
          <span class="etape-carte-garantie"><span class="material-symbols-outlined icone-sm">task_alt</span><?= e($garantie) ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<!-- 6. CHIFFRES CLÉS (valeurs réelles) --------------------------------------->
<section class="section-chiffres motif-topo">
  <div class="container">
    <div class="chiffres">
      <?php foreach ([
          [(int) ($chiffres['biens_verifies'] ?? 0), 'Biens vérifiés', 'Audités sur le terrain', 'home_work'],
          [(int) ($chiffres['agents'] ?? 0), 'Agents accrédités', 'Actifs sur la plateforme', 'badge'],
          [(int) ($chiffres['quartiers_couverts'] ?? 0), 'Quartiers couverts', 'Ouagadougou et Bobo-Dioulasso', 'map'],
          [(int) ($chiffres['transactions'] ?? 0), 'Transactions sécurisées', 'Fonds passés par le séquestre', 'verified_user'],
      ] as [$valeur, $libelle, $detail, $icone]): ?>
        <div class="chiffre">
          <span class="material-symbols-outlined"><?= e($icone) ?></span>
          <strong><span data-compteur="<?= $valeur ?>"><?= fcfa($valeur) ?></span></strong>
          <span class="chiffre-libelle"><?= e($libelle) ?></span>
          <p><?= e($detail) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 7. VILLES COUVERTES ------------------------------------------------------>
<section class="section section-blanche">
  <div class="container">
    <div class="section-tete-ligne">
      <div>
        <span class="surtitre">Couverture territoriale</span>
        <h2 class="titre-lg">Quartier par quartier</h2>
        <p>Les zones où nos agents interviennent aujourd’hui.</p>
      </div>
      <a href="<?= e(lien('catalogue', ['vue' => 'carte'])) ?>" class="lien-fleche">Ouvrir la carte interactive<span class="material-symbols-outlined">map</span></a>
    </div>
    <div class="grille grille-2">
      <?php foreach ($parVille as $ville => $liste): ?>
        <article class="ville-carte apparait">
          <div class="ville-media motif-topo">
            <span class="material-symbols-outlined ville-icone" aria-hidden="true">location_city</span>
            <div class="ville-voile">
              <span class="badge badge-blanc"><span class="material-symbols-outlined">pin_drop</span><?= count($liste) ?> quartier(s)</span>
              <h3><?= e($ville) ?></h3>
            </div>
          </div>
          <div class="ville-quartiers">
            <?php foreach ($liste as $q): ?>
              <a href="<?= e(lien('catalogue', ['quartier_id' => $q['id']])) ?>" class="puce"><?= e($q['nom']) ?></a>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 8. ACTUALITÉS ------------------------------------------------------------>
<?php if ($articles): ?>
<section class="section">
  <div class="container">
    <div class="section-tete-ligne">
      <div>
        <span class="surtitre">Publications &amp; décryptages</span>
        <h2 class="titre-lg">Comprendre le foncier au Faso</h2>
      </div>
      <a href="<?= e(lien('actualites')) ?>" class="lien-fleche">Toutes les actualités<span class="material-symbols-outlined">arrow_forward</span></a>
    </div>
    <div class="grille grille-3">
      <?php foreach ($articles as $a): ?>
        <?php [$libT, $classeT, $iconeT] = TYPES_ACTUALITE[$a['type_actualite']]; ?>
        <article class="article-carte apparait">
          <div class="article-visuel type-<?= e($a['type_actualite']) ?>"><span class="material-symbols-outlined"><?= $iconeT ?></span><span class="badge badge-blanc article-type"><?= e($libT) ?></span></div>
          <div class="article-corps">
            <p class="article-meta"><?= e(date_fr($a['publie_le'])) ?> <span aria-hidden="true">•</span> <?= duree_lecture($a['contenu']) ?> min de lecture</p>
            <h3 class="article-titre"><a href="<?= e(lien('actualites', ['article' => $a['id']])) ?>"><?= e($a['titre']) ?></a></h3>
            <p class="article-extrait"><?= e($a['contenu']) ?></p>
            <a href="<?= e(lien('actualites', ['article' => $a['id']])) ?>" class="lien-fleche">Lire<span class="material-symbols-outlined">arrow_forward</span></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 9. ALERTES (lead, source « accueil ») ------------------------------------>
<section class="section" <?= $articles ? 'style="padding-top:0"' : '' ?>>
  <div class="container">
    <div class="bandeau-cta motif-topo">
      <span class="bandeau-cta-etiquette"><span class="material-symbols-outlined">notifications_active</span>Alertes immobilières</span>
      <h2 class="titre-lg">Soyez prévenu dès qu’un bien certifié est publié</h2>
      <p class="mt-sm mb-lg" style="max-width:560px">Laissez votre adresse e-mail : nous vous écrivons quand de nouvelles annonces vérifiées sont disponibles.</p>
      <form class="alerte-form alerte-form-2" method="post" action="index.php" data-valider>
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="lead">
        <input type="hidden" name="source" value="accueil">
        <div class="form-group">
          <label class="sr-only" for="alerte-email">Adresse e-mail</label>
          <input type="email" id="alerte-email" name="email" class="form-control" placeholder="Votre adresse e-mail" required maxlength="191">
        </div>
        <button type="submit" class="btn btn-primary btn-lg">Créer mon alerte gratuite</button>
        <label class="form-group form-check bandeau-cta-note alerte-consentement">
          <input type="checkbox" name="consentement" value="1" required>
          <span>J’accepte de recevoir les alertes FasoZaka (Loi N°001-2021/AN). Désinscription à tout moment.</span>
        </label>
      </form>
    </div>
  </div>
</section>

<!-- 10. CTA PROPRIÉTAIRES ---------------------------------------------------->
<section class="cta-final">
  <div class="container cta-final-grille">
    <div>
      <span class="surtitre">Propriétaires &amp; promoteurs</span>
      <h2 class="titre-lg">Vous avez un bien à louer ou à vendre ?</h2>
      <p class="texte-intro mt-sm">Déposez votre annonce gratuitement. Un agent FasoZaka la certifie sur place et vous recevez des clients sérieux, fonds déjà consignés.</p>
      <div class="flex flex-wrap gap-sm mt-md">
        <a href="<?= e(est_connecte() && role_actuel() === 'proprietaire' ? lien('proprietaire_formulaire') : lien('auth') . '#inscription') ?>" class="btn btn-vert btn-lg"><span class="material-symbols-outlined">add_home</span>Déposer une annonce</a>
      </div>
    </div>
    <ul class="cta-final-liste">
      <li><span class="material-symbols-outlined">check_circle</span>Publication gratuite et Code Zaka attribué</li>
      <li><span class="material-symbols-outlined">check_circle</span>Score de confiance qui rassure les clients</li>
      <li><span class="material-symbols-outlined">check_circle</span>Loyer reversé dès la remise des clés</li>
      <li><span class="material-symbols-outlined">check_circle</span>Zéro démarcheur, zéro frais de visite illégal</li>
    </ul>
  </div>
</section>
