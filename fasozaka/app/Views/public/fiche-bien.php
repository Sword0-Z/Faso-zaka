<?php
declare(strict_types=1);

/**
 * FasoZaka — E03 : Fiche détaillée d'un bien
 * app/Views/public/fiche-bien.php
 *
 * Visible publiquement si le bien est publié, réservé ou conclu.
 * Le propriétaire, les agents et l'administration peuvent aussi prévisualiser les autres statuts.
 */

$idBien = entree_entier('id', 'get') ?? 0;
$u = utilisateur();
$bien = bien_public($idBien);
$apercuPrive = false;
if ($bien === null) {
    $bien = bien_par_id($idBien);
    $autorise = $bien && $u && (in_array($u['role'], ['admin', 'agent'], true) || (int) $bien['proprietaire_id'] === (int) $u['id']);
    if (!$autorise) {
        page_introuvable();
    }
    $apercuPrive = true;
} else {
    enregistrer_consultation($idBien);
}

$titre = $bien['titre'] . ' (' . $bien['code_zaka'] . ') — FasoZaka';
$estVente = $bien['operation'] === 'vente';
$score = $bien['score_confiance'];
$photos = photos_bien($idBien);
$verifs = verifications_bien($idBien);
$verifsParType = array_column($verifs, null, 'type_verification');
$derniereVerif = $verifs ? end($verifs) : null;
$montants = montants_reservation($bien);
$c = $bien['caracteristiques'];
$estClient = ($u['role'] ?? '') === 'client';
$visiteEnCours = $estClient ? ligne("SELECT * FROM visites_video WHERE client_id = ? AND bien_id = ? AND statut IN ('demandee','acceptee','realisee','validee') ORDER BY id DESC LIMIT 1", [$u['id'], $idBien]) : null;
?>

<?php if ($apercuPrive): ?>
  <div class="bandeau-apercu"><div class="container"><span class="material-symbols-outlined">visibility</span>Aperçu privé — ce bien est « <?= e(libelle_statut($bien['statut'])) ?> » et n’apparaît pas dans le catalogue public.</div></div>
<?php endif; ?>

<section class="fiche-tete">
  <div class="container">
    <nav class="ariane" aria-label="Fil d'Ariane">
      <a href="<?= e(lien('accueil')) ?>">Accueil</a><span class="material-symbols-outlined">chevron_right</span>
      <a href="<?= e(lien('catalogue')) ?>">Catalogue</a><span class="material-symbols-outlined">chevron_right</span>
      <a href="<?= e(lien('catalogue', ['quartier_id' => $bien['quartier_id']])) ?>"><?= e($bien['quartier']) ?></a><span class="material-symbols-outlined">chevron_right</span>
      <span aria-current="page"><?= e($bien['code_zaka']) ?></span>
    </nav>
    <div class="fiche-tete-ligne">
      <div>
        <div class="flex flex-wrap items-center gap-sm mb-sm">
          <span class="code-zaka sombre"><?= e($bien['code_zaka']) ?></span>
          <span class="badge statut-<?= e($bien['statut']) ?>"><?= e(libelle_statut($bien['statut'])) ?></span>
          <span class="badge badge-neutre"><?= $estVente ? 'Vente' : 'Location' ?> · <?= e(libelle_categorie($bien['categorie'])) ?></span>
        </div>
        <h1 class="titre-lg"><?= e($bien['titre']) ?></h1>
        <p class="bien-card-lieu mt-xs"><span class="material-symbols-outlined">location_on</span><?= e($bien['quartier']) ?>, <?= e($bien['ville']) ?><?= $bien['reperes'] ? ' — ' . e($bien['reperes']) : '' ?></p>
      </div>
      <?php if (!$apercuPrive): ?>
        <button type="button" class="btn btn-light btn-sm" data-modale-ouvrir="modale-signalement"><span class="material-symbols-outlined">flag</span>Signaler</button>
      <?php endif; ?>
    </div>
  </div>
</section>

<div class="container fiche-grille">
  <div class="pile">
    <!-- Galerie -->
    <section class="galerie" data-galerie tabindex="0" aria-label="Galerie photos">
      <div class="media galerie-principale">
        <?php if ($photos): ?>
          <img src="<?= e($photos[0]['url']) ?>" alt="<?= e($bien['titre']) ?>" data-galerie-principale>
          <?php if (count($photos) > 1): ?>
            <button type="button" class="galerie-nav precedent" data-galerie-precedent aria-label="Photo précédente"><span class="material-symbols-outlined">chevron_left</span></button>
            <button type="button" class="galerie-nav suivant" data-galerie-suivant aria-label="Photo suivante"><span class="material-symbols-outlined">chevron_right</span></button>
          <?php endif; ?>
          <span class="badge badge-verre galerie-compteur"><span class="material-symbols-outlined">photo_library</span><span data-galerie-compteur>1 / <?= count($photos) ?></span></span>
        <?php else: ?>
          <?= image_bien(null, $bien['titre']) ?>
        <?php endif; ?>
      </div>
      <?php if (count($photos) > 1): ?>
        <div class="galerie-vignettes">
          <?php foreach ($photos as $i => $p): ?>
            <button type="button" class="galerie-vignette media <?= $i === 0 ? 'active' : '' ?>" data-galerie-vignette data-grande="<?= e($p['url']) ?>" aria-label="Photo <?= $i + 1 ?>">
              <img src="<?= e($p['url']) ?>" alt="" loading="lazy">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Informations -->
    <section class="card card-pad">
      <div class="fiche-infos">
        <div class="fiche-info"><span class="material-symbols-outlined">square_foot</span><span>Surface</span><strong><?= fcfa($bien['surface_m2']) ?> m²</strong></div>
        <div class="fiche-info"><span class="material-symbols-outlined">meeting_room</span><span>Typologie</span><strong><?= e($bien['typologie'] ? str_replace('_plus', ' et +', $bien['typologie']) : 'Terrain nu') ?></strong></div>
        <div class="fiche-info"><span class="material-symbols-outlined">diamond</span><span>Standing</span><strong><?= e(libelle_standing($bien['standing'])) ?></strong></div>
        <div class="fiche-info"><span class="material-symbols-outlined">location_city</span><span>Quartier</span><strong><?= e($bien['quartier']) ?></strong></div>
        <div class="fiche-info"><span class="material-symbols-outlined">map</span><span>Ville</span><strong><?= e($bien['ville']) ?></strong></div>
        <div class="fiche-info"><span class="material-symbols-outlined">event_available</span><span>Publié le</span><strong><?= e(date_fr($bien['publie_le'])) ?></strong></div>
      </div>
      <hr class="separateur">
      <h2 class="titre-md mb-sm">Description</h2>
      <p class="texte-doux fiche-description"><?= nl2br(e($bien['description'])) ?></p>
    </section>

    <!-- Caractéristiques -->
    <?php if ($c || $bien['categorie'] === 'terrain_vide'): ?>
      <section class="card card-pad">
        <h2 class="titre-md mb-md">Caractéristiques</h2>
        <ul class="caracteristiques">
          <?php if (isset($c['chambres'])): ?><li><span class="material-symbols-outlined">bed</span><span>Chambres</span><strong><?= (int) $c['chambres'] ?></strong></li><?php endif; ?>
          <?php if (isset($c['salles_de_bain'])): ?><li><span class="material-symbols-outlined">bathtub</span><span>Salles de bain</span><strong><?= (int) $c['salles_de_bain'] ?></strong></li><?php endif; ?>
          <?php if ($bien['categorie'] === 'terrain_vide'): ?><li><span class="material-symbols-outlined">grid_on</span><span>Parcelle lotie</span><strong><?= (int) $bien['est_lotie'] ? 'Oui' : 'Non' ?></strong></li><?php endif; ?>
          <?php foreach (EQUIPEMENTS as $cle => [$icone, $libelle]): ?>
            <?php if (!empty($c[$cle])): ?><li><span class="material-symbols-outlined"><?= e($icone) ?></span><span><?= e($libelle) ?></span><strong>Oui</strong></li><?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <!-- Localisation -->
    <section class="card card-pad">
      <div class="flex flex-wrap items-center justify-between gap-sm mb-md">
        <h2 class="titre-md">Localisation</h2>
        <span class="badge <?= isset($verifsParType['position_gps']) ? 'badge-succes' : 'badge-neutre' ?>"><span class="material-symbols-outlined">my_location</span><?= isset($verifsParType['position_gps']) ? 'Position certifiée par agent' : 'Position déclarée' ?></span>
      </div>
      <div id="carte-bien" class="carte-leaflet fiche-carte"></div>
      <?php if ($bien['reperes']): ?><p class="texte-sm texte-doux mt-sm"><strong>Repères :</strong> <?= e($bien['reperes']) ?></p><?php endif; ?>
    </section>

    <!-- Vérifications -->
    <section class="card card-pad">
      <h2 class="titre-md mb-md">Vérifications terrain</h2>
      <?php if ($derniereVerif): ?>
        <div class="agent-bloc mb-md">
          <div class="personne">
            <?= avatar(['prenom' => $derniereVerif['prenom'], 'nom' => $derniereVerif['nom']], 'avatar-lg') ?>
            <div>
              <div class="personne-nom"><?= e($derniereVerif['prenom'] . ' ' . mb_substr($derniereVerif['nom'], 0, 1)) ?>.</div>
              <div class="personne-sub">Agent terrain accrédité FasoZaka</div>
              <div class="flex items-center gap-xs mt-xs texte-xs texte-succes gras"><span class="material-symbols-outlined icone-sm">verified</span>Dernière vérification le <?= e(date_fr($derniereVerif['verifie_le'])) ?></div>
            </div>
          </div>
        </div>
      <?php endif; ?>
      <ul class="verifications">
        <?php foreach (POINTS_VERIFICATION as $type => [$libelle, $points]): ?>
          <?php $ok = isset($verifsParType[$type]); ?>
          <li class="<?= $ok ? 'ok' : 'attente' ?>">
            <span class="material-symbols-outlined"><?= $ok ? 'check_circle' : 'pending' ?></span>
            <span class="flex-1"><?= e($libelle) ?></span>
            <span class="badge <?= $ok ? 'badge-succes' : 'badge-neutre' ?>"><?= $ok ? '+' . (int) $verifsParType[$type]['points'] . ' pts' : 'Non vérifié' ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <!-- Colonne d'action -->
  <aside class="fiche-action">
    <div class="card card-pad">
      <div class="prix-libelle"><?= $estVente ? 'Prix de vente net' : 'Loyer mensuel' ?></div>
      <div class="prix fiche-prix"><?= fcfa($bien['prix_xof']) ?> <small><?= $estVente ? 'FCFA' : 'FCFA / mois' ?></small></div>
      <?php if (!$estVente): ?>
        <p class="texte-xs texte-doux mt-xs">Caution remboursable : <strong><?= fcfa($bien['caution_xof']) ?> FCFA</strong> (bloquée sous séquestre)</p>
      <?php endif; ?>

      <div class="score-bloc">
        <div class="flex justify-between items-center mb-xs">
          <span class="texte-sm gras">Score de confiance</span>
          <span class="score plein <?= classe_score($score) ?>"><span class="material-symbols-outlined">verified</span><?= $score ?>/100</span>
        </div>
        <div class="jauge <?= classe_score($score) ?>"><span style="width: <?= $score ?>%"></span></div>
        <p class="texte-xs texte-doux mt-xs">Somme des points validés par les agents sur le terrain.</p>
      </div>

      <?php if ($bien['statut'] !== 'publie'): ?>
        <div class="alerte alerte-info"><span class="material-symbols-outlined">lock</span><div><strong><?= $bien['statut'] === 'reserve' ? 'Bien déjà réservé' : 'Bien indisponible' ?></strong>Il ne peut pas être réservé actuellement.</div></div>
        <a href="<?= e(lien('catalogue')) ?>" class="btn btn-vert btn-full mt-sm">Voir d’autres biens</a>
      <?php elseif ($u === null): ?>
        <a href="<?= e(lien('auth')) ?>" class="btn btn-vert btn-lg btn-full"><span class="material-symbols-outlined">login</span>Se connecter pour réserver</a>
        <p class="texte-xs texte-doux texte-centre mt-sm">Un compte client gratuit suffit pour demander une visite vidéo et réserver.</p>
      <?php elseif ($estClient): ?>
        <a href="<?= e(lien('client_reservation', ['id' => $idBien])) ?>" class="btn btn-vert btn-lg btn-full"><span class="material-symbols-outlined">lock</span>Réserver ce bien</a>
        <?php if ($visiteEnCours): ?>
          <div class="alerte alerte-info mt-sm"><span class="material-symbols-outlined">videocam</span><div><strong>Visite vidéo : <?= e(STATUTS_VISITE[$visiteEnCours['statut']][0]) ?></strong><a href="<?= e(lien('client_dashboard')) ?>" class="gras texte-succes">Suivre dans mon espace</a></div></div>
        <?php else: ?>
          <button type="button" class="btn btn-primary btn-full mt-sm" data-modale-ouvrir="modale-visite"><span class="material-symbols-outlined">videocam</span>Demander une visite vidéo</button>
        <?php endif; ?>
      <?php else: ?>
        <div class="alerte alerte-info"><span class="material-symbols-outlined">info</span><div>La réservation est réservée aux comptes clients.</div></div>
      <?php endif; ?>

      <ul class="fiche-garanties">
        <li><span class="material-symbols-outlined">shield_lock</span>Fonds bloqués jusqu'à la remise des clés</li>
        <li><span class="material-symbols-outlined">schedule</span>Visite vidéo validée sous 72 h maximum</li>
        <li><span class="material-symbols-outlined">do_not_disturb_on</span>Aucun frais de visite à payer en espèces</li>
      </ul>
    </div>

    <div class="alerte alerte-sequestre">
      <span class="material-symbols-outlined">gpp_good</span>
      <div><strong>Politique ZK-SOUPÇON-ZÉRO</strong>Ne versez jamais d'argent hors de la plateforme. Toute demande d'avance doit être signalée.</div>
    </div>

    <?php if ($u === null): ?>
      <form class="card card-pad" method="post" action="index.php" data-valider>
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="lead">
        <input type="hidden" name="source" value="fiche_bien">
        <input type="hidden" name="bien_id" value="<?= $idBien ?>">
        <h2 class="titre-sm mb-sm">Être alerté des biens similaires</h2>
        <div class="form-group"><label class="sr-only" for="lead-email">E-mail</label><input type="email" id="lead-email" name="email" class="form-control" placeholder="Votre e-mail" required maxlength="191"></div>
        <label class="form-group form-check texte-xs"><input type="checkbox" name="consentement" value="1" required><span>J’accepte d’être contacté par FasoZaka.</span></label>
        <button type="submit" class="btn btn-light btn-full btn-sm">M’alerter</button>
      </form>
    <?php endif; ?>
  </aside>
</div>

<?php if ($estClient && $bien['statut'] === 'publie' && !$visiteEnCours): ?>
<!-- Modale : demande de visite vidéo -->
<div class="modale" id="modale-visite" role="dialog" aria-modal="true" aria-labelledby="titre-visite" aria-hidden="true">
  <form class="modale-boite" method="post" action="index.php" data-valider>
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="visite_demander">
    <input type="hidden" name="bien_id" value="<?= $idBien ?>">
    <div class="modale-entete">
      <h2 id="titre-visite">Demander une visite vidéo</h2>
      <button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="modale-corps">
      <div class="alerte alerte-info mb-md"><span class="material-symbols-outlined">videocam</span><div><strong><?= e($bien['code_zaka']) ?></strong>Un agent accrédité filme le bien sur place ; la vidéo est validée sous 72 h maximum.</div></div>
      <div class="form-group">
        <label class="form-label" for="visite-date">Date souhaitée <span class="requis">*</span></label>
        <input type="date" id="visite-date" name="date_souhaitee" class="form-control" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" max="<?= date('Y-m-d', strtotime('+60 days')) ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="visite-instructions">Points à filmer en priorité</label>
        <textarea id="visite-instructions" name="instructions" class="form-control" maxlength="1000" placeholder="Ex. : état de la toiture, pression de l'eau, voisinage…"></textarea>
      </div>
    </div>
    <div class="modale-pied">
      <button type="button" class="btn btn-light" data-modale-fermer>Annuler</button>
      <button type="submit" class="btn btn-vert"><span class="material-symbols-outlined">send</span>Envoyer la demande</button>
    </div>
  </form>
</div>
<?php endif; ?>

<?php if (!$apercuPrive): ?>
<!-- Modale : signalement -->
<div class="modale" id="modale-signalement" role="dialog" aria-modal="true" aria-labelledby="titre-signalement" aria-hidden="true">
  <form class="modale-boite" method="post" action="index.php" data-valider>
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="signalement">
    <input type="hidden" name="bien_id" value="<?= $idBien ?>">
    <div class="modale-entete">
      <h2 id="titre-signalement">Signaler cette annonce</h2>
      <button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="modale-corps">
      <div class="form-group">
        <label class="form-label" for="signal-motif">Motif <span class="requis">*</span></label>
        <select id="signal-motif" name="motif" class="form-select" required>
          <option value="">Choisir un motif…</option>
          <?php foreach (MOTIFS_SIGNALEMENT as $cle => $lib): ?><option value="<?= $cle ?>"><?= e($lib) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label" for="signal-commentaire">Ce que vous avez constaté</label>
        <textarea id="signal-commentaire" name="commentaire" class="form-control" maxlength="2000"></textarea>
      </div>
    </div>
    <div class="modale-pied">
      <button type="button" class="btn btn-light" data-modale-fermer>Annuler</button>
      <button type="submit" class="btn btn-danger"><span class="material-symbols-outlined">flag</span>Envoyer</button>
    </div>
  </form>
</div>
<?php endif; ?>

<script type="application/json" id="donnees-bien"><?= json_encode(['lat' => $bien['latitude'], 'lng' => $bien['longitude'], 'code' => $bien['code_zaka'], 'titre' => $bien['titre']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
