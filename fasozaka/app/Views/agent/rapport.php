<?php
declare(strict_types=1);

/**
 * FasoZaka — E11 : Rapport terrain de l'agent
 * app/Views/agent/rapport.php
 *
 * ?type=bien&id=X   : audit d'un bien en attente (points de vérification)
 * ?type=visite&id=X : dépôt de la vidéo d'une visite assignée
 * La position est captée par le GPS de l'appareil et contrôlée par le serveur.
 */

$u = utilisateur();
$type = entree_choix('type', ['bien', 'visite'], 'get') ?? 'bien';
$id = entree_entier('id', 'get') ?? 0;
$rayon = (int) config('GEO_RAYON_MAX_AGENT_M', '300');

if ($type === 'bien') {
    $bien = bien_par_id($id);
    if (!$bien || $bien['statut'] !== 'en_attente') {
        flash('info', 'Ce bien n’est plus en attente d’audit.');
        rediriger(lien('agent_missions'));
    }
    $dejaValides = array_column(verifications_bien($id), 'type_verification');
    $cible = ['lat' => $bien['latitude'], 'lng' => $bien['longitude']];
    $photos = photos_bien($id);
} else {
    $visite = ligne(sql_visites() . ' WHERE v.id = ?', [$id]);
    if (!$visite || (int) $visite['agent_id'] !== (int) $u['id'] || $visite['statut'] !== 'acceptee') {
        flash('info', 'Cette visite ne vous est pas assignée ou a déjà été réalisée.');
        rediriger(lien('agent_missions'));
    }
    $bien = bien_par_id((int) $visite['bien_id']);
    $cible = ['lat' => (float) $visite['latitude'], 'lng' => (float) $visite['longitude']];
    $photos = [];
}

$espace = [
    'titre'      => $type === 'bien' ? 'Audit du bien ' . $bien['code_zaka'] : 'Visite vidéo ' . $bien['code_zaka'],
    'sous_titre' => 'Le rapport est horodaté, géolocalisé et inscrit au journal d’audit immuable',
    'actions'    => '<a href="' . e(lien('agent_missions')) . '" class="btn btn-outline-menthe"><span class="material-symbols-outlined">arrow_back</span>Retour aux missions</a>',
    'onglet'     => 'agent_missions',
];
?>

<div class="container espace-corps">
  <form class="tdb-grille" method="post" action="index.php" enctype="multipart/form-data" data-valider>
    <?= csrf_champ() ?>
    <?php if ($type === 'bien'): ?>
      <input type="hidden" name="action" value="verification_soumettre">
      <input type="hidden" name="bien_id" value="<?= $bien['id'] ?>">
    <?php else: ?>
      <input type="hidden" name="action" value="visite_rapport">
      <input type="hidden" name="visite_id" value="<?= (int) $visite['id'] ?>">
    <?php endif; ?>
    <input type="hidden" name="latitude_agent" value="">
    <input type="hidden" name="longitude_agent" value="">

    <div class="pile">
      <section class="card card-pad">
        <h2 class="titre-md mb-md">1. Bien concerné</h2>
        <div class="resume-bien">
          <div class="media resume-bien-media"><?= image_bien($bien['photo'], $bien['titre']) ?></div>
          <div class="flex-1">
            <span class="code-zaka"><?= e($bien['code_zaka']) ?></span>
            <h3 class="titre-sm mt-xs"><?= e($bien['titre']) ?></h3>
            <p class="bien-card-lieu mt-xs"><span class="material-symbols-outlined">location_on</span><?= e($bien['quartier'] . ', ' . $bien['ville']) ?><?= $bien['reperes'] ? ' — ' . e($bien['reperes']) : '' ?></p>
            <p class="texte-xs texte-doux"><?= e(libelle_categorie($bien['categorie'])) ?> · <?= fcfa($bien['surface_m2']) ?> m² · <?= e($bien['typologie'] ?? 'Terrain') ?></p>
          </div>
          <a class="btn btn-light btn-sm" href="<?= e(lien('fiche_bien', ['id' => $bien['id']])) ?>" target="_blank">Voir l’annonce</a>
        </div>
        <?php if ($type === 'visite' && $visite['instructions']): ?>
          <div class="alerte alerte-info mt-md"><span class="material-symbols-outlined">chat</span><div><strong>Demande du client</strong><?= e($visite['instructions']) ?></div></div>
        <?php endif; ?>
        <?php if ($photos): ?>
          <p class="form-label mt-md">Photos déclarées par le propriétaire (à comparer sur place)</p>
          <div class="apercus"><?php foreach ($photos as $p): ?><div class="apercu"><img src="<?= e($p['url']) ?>" alt=""></div><?php endforeach; ?></div>
        <?php endif; ?>
      </section>

      <?php if ($type === 'bien'): ?>
        <section class="card card-pad">
          <h2 class="titre-md mb-md">2. Conformité</h2>
          <fieldset class="form-group">
            <legend class="form-label">Le bien est-il conforme à l'annonce ? <span class="requis">*</span></legend>
            <div class="choix-tuiles">
              <label class="choix-tuile"><input type="radio" name="conforme" value="1" required checked><span class="choix-tuile-contenu"><span class="icone-carre sm"><span class="material-symbols-outlined">thumb_up</span></span><strong>Oui, conforme</strong></span></label>
              <label class="choix-tuile"><input type="radio" name="conforme" value="0" required><span class="choix-tuile-contenu"><span class="icone-carre sm"><span class="material-symbols-outlined">thumb_down</span></span><strong>Non conforme</strong></span></label>
            </div>
          </fieldset>
          <p class="form-label">Points de contrôle validés sur place</p>
          <ul class="controles">
            <?php foreach (POINTS_VERIFICATION as $cle => [$libelle, $points]): ?>
              <?php $deja = in_array($cle, $dejaValides, true); ?>
              <li><label class="form-check">
                <input type="checkbox" name="verifications[]" value="<?= $cle ?>" <?= $deja ? 'checked disabled' : '' ?>>
                <span class="flex-1"><?= e($libelle) ?><?= $deja ? ' <span class="texte-xs texte-succes">(déjà validé)</span>' : '' ?></span>
                <span class="badge badge-menthe">+<?= $points ?> pts</span>
              </label></li>
            <?php endforeach; ?>
          </ul>
          <?= erreur_champ('verifications') ?>
        </section>
      <?php else: ?>
        <section class="card card-pad">
          <h2 class="titre-md mb-md">2. Vidéo de la visite</h2>
          <label class="zone-depot">
            <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" capture="environment" class="sr-only" data-apercu="#apercu-video" data-max="1" required>
            <span class="material-symbols-outlined">videocam</span>
            <p class="gras">Filmer ou importer la visite</p>
            <p class="texte-xs">MP4, WebM ou MOV · <?= (int) config('UPLOAD_MAX_SIZE_MB', '50') ?> Mo maximum</p>
          </label>
          <div class="apercus" id="apercu-video"></div>
          <?= erreur_champ('video') ?>
        </section>
      <?php endif; ?>

      <section class="card card-pad">
        <h2 class="titre-md mb-md">3. Observations</h2>
        <div class="form-group">
          <label class="form-label" for="commentaire">Commentaires <?= $type === 'bien' ? '<span class="requis">*</span>' : '' ?></label>
          <textarea id="commentaire" name="commentaire" class="form-control<?= classe_erreur('commentaire') ?>" <?= $type === 'bien' ? 'required minlength="20"' : '' ?> maxlength="2000" placeholder="Toiture, eau, électricité, documents présentés, accès en saison des pluies…"><?= e(ancien('commentaire')) ?></textarea>
          <?= erreur_champ('commentaire') ?>
        </div>
      </section>
    </div>

    <aside class="pile recap-sequestre">
      <section class="card card-pad" data-gps data-lat="<?= e($cible['lat']) ?>" data-lng="<?= e($cible['lng']) ?>" data-rayon="<?= $rayon ?>">
        <h2 class="titre-sm mb-md">Validation GPS</h2>
        <div class="gps-cadran" data-gps-cadran>
          <span class="material-symbols-outlined">my_location</span>
          <strong data-gps-distance>— m</strong>
          <span>du bien (max. <?= $rayon ?> m)</span>
        </div>
        <div class="alerte alerte-info" data-gps-statut><span class="material-symbols-outlined">info</span><div><strong>Position non captée</strong>Rendez-vous sur place puis captez votre position.</div></div>
        <button type="button" class="btn btn-light btn-full mt-sm" data-gps-capter><span class="material-symbols-outlined">gps_fixed</span>Capter ma position</button>
        <?= erreur_champ('gps') ?>
        <button type="submit" class="btn btn-vert btn-lg btn-full mt-md"><span class="material-symbols-outlined">send</span>Soumettre le rapport</button>
        <p class="texte-xs texte-doux texte-centre mt-sm">Le bouton s’active quand vous êtes à moins de <?= $rayon ?> m du bien.</p>
      </section>
    </aside>
  </form>
</div>
