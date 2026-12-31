<?php
declare(strict_types=1);

/**
 * FasoZaka — E05 : Équipe fondatrice et gouvernance
 * app/Views/public/equipe.php
 *
 * Les membres proviennent de la table `membres_equipe` (gérée depuis la console).
 */

$membres = membres_visibles();
$valeurs = [
    ['verified_user', 'Intégrité', "Aucun bien n'est publié sans vérification physique. Nos agents ne perçoivent jamais d'argent en main propre."],
    ['visibility', 'Transparence', "Chaque action sensible est horodatée dans un journal d'audit immuable. Le score de confiance est expliqué publiquement."],
    ['diversity_3', 'Inclusion', "Mode Données réduites, paiement Mobile Money et langage simple : le logement sûr doit être accessible à tous."],
];
?>

<section class="hero equipe-hero banniere-photo" aria-label="Un agent FasoZaka accompagne une famille devant un logement">
  <div class="container hero-contenu">
    <div class="hero-texte">
    <nav class="ariane ariane-claire entree" style="--d:0ms" aria-label="Fil d'Ariane">
      <a href="<?= e(lien('accueil')) ?>">Accueil</a><span class="material-symbols-outlined">chevron_right</span><span aria-current="page">Équipe</span>
    </nav>
    <span class="hero-pastille entree" style="--d:80ms"><span class="point point-pulse"></span>Notre mission</span>
    <h1 class="titre-xl entree" style="--d:180ms">Rendre le logement sûr, vérifiable et accessible à chaque Burkinabè.</h1>
    <p class="hero-intro entree" style="--d:300ms">Fausses annonces, doubles ventes de parcelles, avances perdues auprès de démarcheurs : FasoZaka réunit technologie, droit foncier et agents de terrain pour bâtir un tiers de confiance numérique.</p>
    </div>
    <figure class="banniere-cadre entree" style="--d:200ms">
      <img src="assets/img/banniere-fasozaka.jpg" srcset="assets/img/banniere-fasozaka-mobile.jpg 900w, assets/img/banniere-fasozaka.jpg 1600w" sizes="(min-width: 1024px) 50vw, 100vw" width="1600" height="900" alt="Un agent FasoZaka présente un logement vérifié à une famille" fetchpriority="high">
      <figcaption class="banniere-legende"><span class="material-symbols-outlined">verified</span>Nos agents sur le terrain, au plus près des familles</figcaption>
    </figure>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-tete">
      <span class="surtitre">Équipe</span>
      <h2 class="titre-lg">Les personnes derrière le Code Zaka</h2>
      <p>Des développeurs, des juristes et des agents de terrain réunis autour d’une même exigence : la confiance.</p>
    </div>

    <div class="equipe-disposition">
      <!-- Membres (table membres_equipe) -->
      <div>
        <?php if ($membres): ?>
          <div class="grille grille-2 equipe-membres">
            <?php foreach ($membres as $i => $m): ?>
              <article class="card membre apparait zoom" data-delai="<?= ($i % 4) * 120 ?>">
                <div class="membre-photo">
                  <?php if ($m['photo']): ?>
                    <img src="<?= e(url_media('equipe', $m['photo'])) ?>" alt="Portrait de <?= e($m['prenom'] . ' ' . $m['nom']) ?>" loading="lazy">
                  <?php else: ?>
                    <span class="membre-initiales"><?= e(initiales($m['prenom'], $m['nom'])) ?></span>
                  <?php endif; ?>
                  <span class="membre-voile" aria-hidden="true"></span>
                </div>
                <div class="membre-corps">
                  <h3 class="titre-sm"><?= e($m['prenom'] . ' ' . $m['nom']) ?></h3>
                  <p class="membre-role"><?= e($m['role_projet']) ?></p>
                  <?php if ($m['bio']): ?><p class="texte-sm texte-doux membre-bio"><?= e($m['bio']) ?></p><?php endif; ?>
                  <?php if ($m['lien_portfolio'] || $m['lien_github']): ?>
                    <div class="membre-liens">
                      <?php if ($m['lien_portfolio']): ?><a href="<?= e($m['lien_portfolio']) ?>" class="btn-icone" target="_blank" rel="noopener noreferrer" aria-label="Portfolio de <?= e($m['prenom']) ?>"><span class="material-symbols-outlined">language</span></a><?php endif; ?>
                      <?php if ($m['lien_github']): ?><a href="<?= e($m['lien_github']) ?>" class="btn-icone" target="_blank" rel="noopener noreferrer" aria-label="Code source de <?= e($m['prenom']) ?>"><span class="material-symbols-outlined">code</span></a><?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="equipe-attente apparait zoom">
            <div class="equipe-attente-avatars" aria-hidden="true">
              <span><span class="material-symbols-outlined">code</span></span>
              <span><span class="material-symbols-outlined">gavel</span></span>
              <span><span class="material-symbols-outlined">pin_drop</span></span>
              <span><span class="material-symbols-outlined">account_balance</span></span>
            </div>
            <h3 class="titre-md">La présentation de l’équipe arrive bientôt</h3>
            <p class="texte-doux">Les portraits et parcours des membres fondateurs seront publiés ici très prochainement.</p>
          </div>
        <?php endif; ?>
      </div>

      <!-- Nos métiers : descriptions animées à côté de l'équipe -->
      <aside class="equipe-metiers" aria-label="Nos métiers">
        <h3 class="titre-sm equipe-metiers-titre apparait depuis-droite">Ce que fait l’équipe au quotidien</h3>
        <?php foreach ([
            ['code', 'Technique', 'Conçoit et sécurise la plateforme : Code Zaka, cartographie, séquestre, journal d’audit immuable.'],
            ['pin_drop', 'Opérations terrain', 'Des agents accrédités visitent chaque bien, contrôlent la position GPS et filment les visites.'],
            ['gavel', 'Juridique', 'Vérifie les titres fonciers, PUH et baux, et accompagne les litiges devant le comité.'],
            ['account_balance', 'Finance & séquestre', 'Bloque les fonds via Orange Money et Moov Money, puis les libère à la remise des clés.'],
        ] as $i => [$icone, $titreM, $texteM]): ?>
          <article class="metier apparait depuis-droite" data-delai="<?= 120 + $i * 140 ?>">
            <span class="metier-icone"><span class="material-symbols-outlined"><?= $icone ?></span></span>
            <div>
              <h4><?= e($titreM) ?></h4>
              <p><?= e($texteM) ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </aside>
    </div>
  </div>
</section>

<section class="section section-blanche">
  <div class="container">
    <div class="section-tete centre">
      <span class="surtitre">Nos engagements</span>
      <h2 class="titre-lg">Trois valeurs non négociables</h2>
    </div>
    <div class="grille grille-3">
      <?php foreach ($valeurs as $i => [$icone, $titreV, $texte]): ?>
        <article class="valeur apparait <?= ['depuis-gauche', 'zoom', 'depuis-droite'][$i] ?>" data-delai="<?= $i * 140 ?>">
          <span class="valeur-num">0<?= $i + 1 ?></span>
          <span class="icone-carre sombre"><span class="material-symbols-outlined"><?= e($icone) ?></span></span>
          <h3 class="titre-md"><?= e($titreV) ?></h3>
          <p class="texte-doux"><?= e($texte) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-tete centre">
      <span class="surtitre">Gouvernance</span>
      <h2 class="titre-lg">Une structure claire et contrôlée</h2>
      <p>Modération des annonces, remboursements et sanctions SEC-01 sont tracés dans le journal d'audit.</p>
    </div>
    <div class="organigramme apparait" role="list" aria-label="Organigramme simplifié">
      <div class="orga-niveau"><div class="orga-noeud orga-racine" role="listitem"><span class="material-symbols-outlined">account_balance</span><strong>Comité de gouvernance</strong><span>Décisions sensibles et litiges</span></div></div>
      <div class="orga-niveau"><div class="orga-noeud orga-direction" role="listitem"><span class="material-symbols-outlined">admin_panel_settings</span><strong>Direction</strong><span>Modération et conformité</span></div></div>
      <div class="orga-niveau orga-poles">
        <?php foreach ([['Technique', 'code', 'Plateforme et sécurité'], ['Opérations', 'pin_drop', 'Agents terrain accrédités'], ['Juridique', 'gavel', 'Titres et baux'], ['Finance', 'account_balance', 'Séquestre et Mobile Money']] as [$pole, $icone, $detail]): ?>
          <div class="orga-noeud" role="listitem"><span class="material-symbols-outlined"><?= $icone ?></span><strong>Pôle <?= e($pole) ?></strong><span><?= e($detail) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
