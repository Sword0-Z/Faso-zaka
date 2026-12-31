<?php
declare(strict_types=1);

/**
 * FasoZaka — E13 : Déposer / modifier une annonce (formulaire en 5 étapes)
 * app/Views/proprietaire/formulaire.php
 *
 * Envoi réel (multipart) vers l'action bien_enregistrer :
 *  - « Enregistrer le brouillon » → statut brouillon
 *  - « Commander un audit terrain » → statut en_attente (3 photos minimum)
 */

$u = utilisateur();
$idBien = entree_entier('id', 'get');
$bien = null;
if ($idBien) {
    $bien = bien_par_id($idBien);
    if (!$bien || (int) $bien['proprietaire_id'] !== (int) $u['id']) {
        page_introuvable();
    }
    if (in_array($bien['statut'], ['reserve', 'conclu'], true)) {
        flash('info', 'Un bien réservé ou conclu ne peut plus être modifié.');
        rediriger(lien('proprietaire_biens'));
    }
}
$photos = $bien ? photos_bien($bien['id']) : [];
$parVille = quartiers_par_ville();
$aDesErreurs = !empty($GLOBALS['ERREURS']);

/** Valeur du champ : saisie précédente (après erreur) sinon valeur enregistrée. */
$val = static function (string $cle, string $defaut = '') use ($bien, $aDesErreurs): string {
    if ($aDesErreurs) {
        return ancien($cle, $defaut);
    }
    if ($bien !== null && array_key_exists($cle, $bien) && !is_array($bien[$cle])) {
        return (string) $bien[$cle];
    }
    return $defaut;
};
$carac = $aDesErreurs ? ($GLOBALS['ANCIEN']['caracteristiques'] ?? []) : ($bien['caracteristiques'] ?? []);
$equipementsCoches = $aDesErreurs ? ($GLOBALS['ANCIEN']['equipements'] ?? []) : array_filter($bien['caracteristiques'] ?? [], 'is_bool');
$quartierVille = [];
foreach ($parVille as $ville => $liste) {
    foreach ($liste as $q) {
        $quartierVille[$q['id']] = $ville;
    }
}
$villeCourante = $quartierVille[(int) $val('quartier_id')] ?? array_key_first($parVille);

$espace = [
    'titre'      => $bien ? 'Modifier ' . $bien['code_zaka'] : 'Déposer une annonce',
    'sous_titre' => $bien && $bien['statut'] === 'publie'
        ? 'Attention : toute modification renvoie l’annonce en modération avant republication.'
        : 'Publication gratuite · Un agent vérifie votre bien sur place avant publication',
];
$etapes = ['Informations', 'Localisation', 'Caractéristiques', 'Tarification', 'Photos'];
// Étape à afficher en premier en cas d'erreur serveur
$etapeErreur = 0;
foreach ([['operation', 'categorie', 'titre', 'description'], ['quartier_id', 'latitude'], ['surface_m2', 'typologie', 'standing'], ['prix_xof', 'caution_xof'], ['photos']] as $i => $champs) {
    if (array_intersect($champs, array_keys($GLOBALS['ERREURS'] ?? []))) {
        $etapeErreur = $i;
        break;
    }
}
?>

<div class="container espace-corps">
  <ol class="etapes mb-lg" aria-label="Étapes du dépôt">
    <?php foreach ($etapes as $i => $libelle): ?>
      <?php if ($i > 0): ?><li class="etape-trait" aria-hidden="true"></li><?php endif; ?>
      <li><button type="button" class="etape" data-aller-etape="<?= $i ?>"><span class="etape-num"><?= $i + 1 ?></span><?= e($libelle) ?></button></li>
    <?php endforeach; ?>
  </ol>

  <div class="tdb-grille">
    <form id="form-annonce" class="card card-pad" method="post" action="index.php" enctype="multipart/form-data" data-valider data-etape-initiale="<?= $etapeErreur ?>">
      <?= csrf_champ() ?>
      <input type="hidden" name="action" value="bien_enregistrer">
      <?php if ($bien): ?><input type="hidden" name="id" value="<?= $bien['id'] ?>"><?php endif; ?>

      <!-- 1. INFORMATIONS -->
      <fieldset class="etape-panneau" data-etape="0">
        <legend class="titre-md mb-md">1. Informations générales</legend>
        <div class="form-group">
          <span class="form-label">Type d'opération <span class="requis">*</span></span>
          <div class="choix-tuiles">
            <label class="choix-tuile"><input type="radio" name="operation" value="location" required <?= $val('operation', 'location') === 'location' ? 'checked' : '' ?>><span class="choix-tuile-contenu"><span class="icone-carre sm"><span class="material-symbols-outlined">key</span></span><strong>Location</strong></span></label>
            <label class="choix-tuile"><input type="radio" name="operation" value="vente" required <?= $val('operation') === 'vente' ? 'checked' : '' ?>><span class="choix-tuile-contenu"><span class="icone-carre sm"><span class="material-symbols-outlined">sell</span></span><strong>Vente</strong></span></label>
          </div>
          <?= erreur_champ('operation') ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="champ-categorie">Catégorie <span class="requis">*</span></label>
          <select id="champ-categorie" name="categorie" class="form-select<?= classe_erreur('categorie') ?>" required>
            <option value="">Choisir…</option>
            <?php foreach (['appartement_neuf' => 'Logement neuf (villa, appartement, duplex)', 'appartement_ancien' => 'Logement ancien', 'terrain_vide' => 'Terrain vide'] as $cle => $lib): ?>
              <option value="<?= $cle ?>" <?= $val('categorie') === $cle ? 'selected' : '' ?>><?= e($lib) ?></option>
            <?php endforeach; ?>
          </select>
          <?= erreur_champ('categorie') ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="champ-titre">Titre de l'annonce <span class="requis">*</span></label>
          <input type="text" id="champ-titre" name="titre" class="form-control<?= classe_erreur('titre') ?>" required minlength="10" maxlength="90" placeholder="Ex. : Villa F4 avec cour pavée" value="<?= e($val('titre')) ?>">
          <p class="form-aide"><span id="compteur-titre">0</span>/90 caractères</p>
          <?= erreur_champ('titre') ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="champ-description">Description <span class="requis">*</span></label>
          <textarea id="champ-description" name="description" class="form-control<?= classe_erreur('description') ?>" required minlength="50" maxlength="5000" rows="6" placeholder="État du bien, environnement, accès… (50 caractères minimum)"><?= e($val('description')) ?></textarea>
          <p class="form-aide">Aucun numéro de téléphone, e-mail ni lien WhatsApp : les contacts passent par la plateforme (ZK-SOUPÇON-ZÉRO).</p>
          <?= erreur_champ('description') ?>
        </div>
      </fieldset>

      <!-- 2. LOCALISATION -->
      <fieldset class="etape-panneau" data-etape="1">
        <legend class="titre-md mb-md">2. Localisation</legend>
        <div class="form-grille deux">
          <div class="form-group">
            <label class="form-label" for="champ-ville">Ville</label>
            <select id="champ-ville" class="form-select">
              <?php foreach (array_keys($parVille) as $ville): ?><option <?= $villeCourante === $ville ? 'selected' : '' ?>><?= e($ville) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" for="champ-quartier">Quartier <span class="requis">*</span></label>
            <select id="champ-quartier" name="quartier_id" class="form-select<?= classe_erreur('quartier_id') ?>" required>
              <option value="">Choisir un quartier…</option>
              <?php foreach ($parVille as $ville => $liste): ?>
                <optgroup label="<?= e($ville) ?>">
                  <?php foreach ($liste as $q): ?>
                    <option value="<?= (int) $q['id'] ?>" data-coord="<?= e($q['latitude'] . ',' . $q['longitude']) ?>" <?= $val('quartier_id') === (string) $q['id'] ? 'selected' : '' ?>><?= e($q['nom']) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <?= erreur_champ('quartier_id') ?>
          </div>
        </div>
        <div class="form-group">
          <div class="flex flex-wrap items-center justify-between gap-sm mb-xs">
            <span class="form-label" style="margin:0">Position GPS du bien <span class="requis">*</span></span>
            <button type="button" class="btn btn-light btn-xs" id="btn-ma-position"><span class="material-symbols-outlined">my_location</span>Utiliser ma position</button>
          </div>
          <div id="carte-formulaire" class="carte-leaflet formulaire-carte"></div>
          <p class="form-aide">Cliquez sur la carte ou déplacez le repère à l’emplacement exact. L’agent contrôlera cette position sur place.</p>
          <div class="form-grille deux mt-sm">
            <div class="form-group"><label class="form-label" for="champ-latitude">Latitude</label><input id="champ-latitude" name="latitude" class="form-control mono<?= classe_erreur('latitude') ?>" required readonly value="<?= e($val('latitude')) ?>"></div>
            <div class="form-group"><label class="form-label" for="champ-longitude">Longitude</label><input id="champ-longitude" name="longitude" class="form-control mono" required readonly value="<?= e($val('longitude')) ?>"></div>
          </div>
          <?= erreur_champ('latitude') ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="champ-reperes">Repères connus des habitants</label>
          <input type="text" id="champ-reperes" name="reperes" class="form-control<?= classe_erreur('reperes') ?>" maxlength="255" placeholder="Ex. : derrière la pharmacie du rond-point" value="<?= e($val('reperes')) ?>">
          <?= erreur_champ('reperes') ?>
        </div>
      </fieldset>

      <!-- 3. CARACTÉRISTIQUES -->
      <fieldset class="etape-panneau" data-etape="2">
        <legend class="titre-md mb-md">3. Caractéristiques</legend>
        <div class="form-grille deux">
          <div class="form-group">
            <label class="form-label" for="champ-surface">Surface <span class="requis">*</span></label>
            <div class="input-groupe suffixe"><input type="number" id="champ-surface" name="surface_m2" class="form-control<?= classe_erreur('surface_m2') ?>" required min="10" max="1000000" step="0.01" value="<?= e($val('surface_m2') !== '' ? (string) (float) $val('surface_m2') : '') ?>"><span class="input-suffixe">m²</span></div>
            <?= erreur_champ('surface_m2') ?>
          </div>
          <div class="form-group champ-terrain">
            <span class="form-label">Parcelle lotie ?</span>
            <div class="flex gap-md" style="min-height:46px;align-items:center">
              <label class="form-check"><input type="radio" name="est_lotie" value="1" <?= $val('est_lotie', '1') !== '0' ? 'checked' : '' ?>> Oui</label>
              <label class="form-check"><input type="radio" name="est_lotie" value="0" <?= $val('est_lotie') === '0' ? 'checked' : '' ?>> Non</label>
            </div>
          </div>
        </div>
        <div class="champs-logement">
          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="champ-typologie">Typologie <span class="requis">*</span></label>
              <select id="champ-typologie" name="typologie" class="form-select<?= classe_erreur('typologie') ?>" required>
                <option value="">—</option>
                <?php foreach (['F1', 'F2', 'F3', 'F4', 'F5', 'F6_plus'] as $t): ?><option value="<?= $t ?>" <?= $val('typologie') === $t ? 'selected' : '' ?>><?= $t === 'F6_plus' ? 'F6 et plus' : $t ?></option><?php endforeach; ?>
              </select>
              <?= erreur_champ('typologie') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="champ-standing">Standing <span class="requis">*</span></label>
              <select id="champ-standing" name="standing" class="form-select<?= classe_erreur('standing') ?>" required>
                <option value="">—</option>
                <?php foreach (['haut_standing', 'moyen_standing', 'economique'] as $s): ?><option value="<?= $s ?>" <?= $val('standing') === $s ? 'selected' : '' ?>><?= e(libelle_standing($s)) ?></option><?php endforeach; ?>
              </select>
              <?= erreur_champ('standing') ?>
            </div>
            <div class="form-group"><label class="form-label" for="champ-chambres">Chambres</label><input type="number" id="champ-chambres" name="caracteristiques[chambres]" class="form-control" min="0" max="30" value="<?= e((string) ($carac['chambres'] ?? '')) ?>"></div>
            <div class="form-group"><label class="form-label" for="champ-sdb">Salles de bain</label><input type="number" id="champ-sdb" name="caracteristiques[salles_de_bain]" class="form-control" min="0" max="30" value="<?= e((string) ($carac['salles_de_bain'] ?? '')) ?>"></div>
          </div>
        </div>
        <span class="form-label">Équipements et raccordements</span>
        <div class="equipements">
          <?php foreach (EQUIPEMENTS as $cle => [$icone, $libelle]): ?>
            <label class="puce"><input type="checkbox" name="equipements[<?= $cle ?>]" value="1" <?= !empty($equipementsCoches[$cle]) ? 'checked' : '' ?>><span class="material-symbols-outlined icone-sm"><?= $icone ?></span><?= e($libelle) ?></label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <!-- 4. TARIFICATION -->
      <fieldset class="etape-panneau" data-etape="3">
        <legend class="titre-md mb-md">4. Tarification</legend>
        <div class="form-grille deux">
          <div class="form-group">
            <label class="form-label" for="champ-prix"><span id="libelle-prix">Loyer mensuel</span> <span class="requis">*</span></label>
            <div class="input-groupe suffixe"><input type="number" id="champ-prix" name="prix_xof" class="form-control<?= classe_erreur('prix_xof') ?>" required min="5000" step="500" value="<?= e($val('prix_xof')) ?>"><span class="input-suffixe">FCFA</span></div>
            <?= erreur_champ('prix_xof') ?>
          </div>
          <div class="form-group champ-caution">
            <label class="form-label" for="champ-caution">Caution demandée <span class="requis">*</span></label>
            <div class="input-groupe suffixe"><input type="number" id="champ-caution" name="caution_xof" class="form-control<?= classe_erreur('caution_xof') ?>" required min="0" step="500" value="<?= e($val('caution_xof', '0')) ?>"><span class="input-suffixe">FCFA</span></div>
            <p class="form-aide">3 mois de loyer maximum.</p>
            <?= erreur_champ('caution_xof') ?>
          </div>
        </div>
        <div class="alerte alerte-sequestre"><span class="material-symbols-outlined">lock</span><div><strong>Comment vous êtes payé</strong>Le client consigne la caution et le premier loyer sous séquestre. Le loyer vous est reversé quand il confirme la remise des clés ; la caution reste bloquée jusqu'à l'état des lieux de sortie.</div></div>
      </fieldset>

      <!-- 5. PHOTOS -->
      <fieldset class="etape-panneau" data-etape="4">
        <legend class="titre-md mb-md">5. Photos du bien</legend>
        <?php if ($photos): ?>
          <p class="form-label">Photos enregistrées (<?= count($photos) ?>/<?= MAX_PHOTOS_BIEN ?>)</p>
          <div class="apercus mb-md">
            <?php foreach ($photos as $p): ?>
              <div class="apercu <?= (int) $p['est_couverture'] ? 'couverture' : '' ?>">
                <img src="<?= e($p['url']) ?>" alt="">
                <?php if (!(int) $p['est_couverture']): ?>
                  <button type="submit" form="photo-couverture-<?= (int) $p['id'] ?>" class="apercu-etoile" title="Définir comme couverture" aria-label="Définir comme photo de couverture"><span class="material-symbols-outlined">star</span></button>
                <?php else: ?>
                  <span class="apercu-badge">Couverture</span>
                <?php endif; ?>
                <button type="submit" form="photo-supprimer-<?= (int) $p['id'] ?>" aria-label="Supprimer cette photo"><span class="material-symbols-outlined">close</span></button>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if (count($photos) < MAX_PHOTOS_BIEN): ?>
          <label class="zone-depot">
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" data-apercu="#apercu-annonce" data-max="<?= MAX_PHOTOS_BIEN ?>" data-existants="<?= count($photos) ?>">
            <span class="material-symbols-outlined">cloud_upload</span>
            <p class="gras">Glissez vos photos ici ou cliquez pour parcourir</p>
            <p class="texte-xs">3 photos minimum pour l’audit, <?= MAX_PHOTOS_BIEN ?> maximum · JPG, PNG ou WebP · 8 Mo par photo</p>
          </label>
          <div class="apercus" id="apercu-annonce"></div>
        <?php endif; ?>
        <?= erreur_champ('photos') ?>
        <hr class="separateur">
        <label class="form-group form-check">
          <input type="checkbox" name="engagement" value="1" required>
          <span>Je certifie être propriétaire ou mandataire légal de ce bien et j'accepte qu'un agent FasoZaka le vérifie sur place.</span>
        </label>
      </fieldset>

      <div class="formulaire-nav">
        <button type="button" class="btn btn-light" id="btn-precedent"><span class="material-symbols-outlined">arrow_back</span>Précédent</button>
        <button type="submit" class="btn btn-ghost" name="intention" value="brouillon" id="btn-brouillon">Enregistrer le brouillon</button>
        <button type="button" class="btn btn-vert" id="btn-suivant">Suivant<span class="material-symbols-outlined">arrow_forward</span></button>
        <button type="submit" class="btn btn-vert" name="intention" value="soumettre" id="btn-commander" hidden><span class="material-symbols-outlined">assignment_turned_in</span><?= $bien && $bien['statut'] !== 'brouillon' ? 'Enregistrer et renvoyer en audit' : 'Commander un audit terrain' ?></button>
      </div>
    </form>

    <aside class="pile recap-sequestre">
      <div>
        <p class="surtitre"><span class="material-symbols-outlined icone-sm">visibility</span>Prévisualisation</p>
        <article class="bien-card">
          <div class="media">
            <?php if ($photos): ?><img id="apercu-photo" src="<?= e($photos[0]['url']) ?>" alt=""><?php else: ?><img id="apercu-photo" alt="" hidden><span class="media-vide" id="apercu-vide"><span class="material-symbols-outlined">add_a_photo</span></span><?php endif; ?>
          </div>
          <div class="bien-card-corps">
            <div class="bien-card-meta"><span class="code-zaka"><?= e($bien['code_zaka'] ?? 'ZK-…') ?></span><span class="bien-card-operation" id="apercu-operation">Location</span></div>
            <h3 class="bien-card-titre" id="apercu-titre">Titre de votre annonce</h3>
            <p class="bien-card-lieu"><span class="material-symbols-outlined">location_on</span><span id="apercu-lieu">Quartier, ville</span></p>
            <div class="bien-card-pied"><div><div class="prix-libelle" id="apercu-libelle-prix">Loyer mensuel</div><div class="prix"><span id="apercu-prix">—</span> <small id="apercu-unite">FCFA / mois</small></div></div></div>
          </div>
        </article>
      </div>
      <div class="alerte alerte-info"><span class="material-symbols-outlined">info</span><div><strong>Après la soumission</strong>Un agent accrédité se rend sur place, contrôle la position GPS et les documents, puis la modération publie l’annonce.</div></div>
    </aside>
  </div>
</div>

<!-- Formulaires de gestion des photos existantes (boutons reliés par l'attribut form) -->
<?php foreach ($photos as $p): ?>
  <form id="photo-supprimer-<?= (int) $p['id'] ?>" method="post" action="index.php" data-confirmer="Supprimer cette photo ?" hidden><?= csrf_champ() ?><input type="hidden" name="action" value="photo_supprimer"><input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>"></form>
  <form id="photo-couverture-<?= (int) $p['id'] ?>" method="post" action="index.php" hidden><?= csrf_champ() ?><input type="hidden" name="action" value="photo_couverture"><input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>"></form>
<?php endforeach; ?>

<script>
  (function () {
    var formulaire = document.getElementById('form-annonce');
    var panneaux = Array.prototype.slice.call(formulaire.querySelectorAll('.etape-panneau'));
    var boutons = document.querySelectorAll('[data-aller-etape]');
    var courante = 0;

    function champsEtape(i) {
      return Array.prototype.slice.call(panneaux[i].querySelectorAll('input, select, textarea'))
        .filter(function (c) { return !c.disabled && c.type !== 'file' && c.type !== 'hidden' && !c.closest('[hidden]'); });
    }
    function etapeValide(i) {
      var ok = true;
      champsEtape(i).forEach(function (c) { if (!window.verifierChamp(c)) ok = false; });
      return ok;
    }
    function afficher(i, defiler) {
      courante = i;
      panneaux.forEach(function (p, j) { p.classList.toggle('active', j === i); });
      boutons.forEach(function (b, j) { b.classList.toggle('active', j === i); b.classList.toggle('faite', j < i); });
      document.getElementById('btn-precedent').style.visibility = i === 0 ? 'hidden' : 'visible';
      document.getElementById('btn-suivant').hidden = i === panneaux.length - 1;
      document.getElementById('btn-commander').hidden = i !== panneaux.length - 1;
      document.dispatchEvent(new Event('formulaire:etape'));
      if (defiler !== false) formulaire.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    document.getElementById('btn-suivant').addEventListener('click', function () {
      if (etapeValide(courante)) afficher(courante + 1);
      else window.afficherToast('Complétez les champs obligatoires de cette étape.', 'danger');
    });
    document.getElementById('btn-precedent').addEventListener('click', function () { afficher(Math.max(0, courante - 1)); });
    boutons.forEach(function (b, j) { b.addEventListener('click', function () { if (j <= courante || etapeValide(courante)) afficher(j); }); });

    // Avant la validation globale : ouvre la première étape incomplète
    formulaire.addEventListener('submit', function () {
      for (var i = 0; i < panneaux.length; i++) { if (!etapeValide(i)) { afficher(i); return; } }
    });

    // Terrain : masque les champs propres aux logements
    var categorie = document.getElementById('champ-categorie');
    function majCategorie() {
      var terrain = categorie.value === 'terrain_vide';
      formulaire.querySelector('.champs-logement').hidden = terrain;
      formulaire.querySelector('.champ-terrain').hidden = !terrain;
    }
    categorie.addEventListener('change', majCategorie);

    // Vente : pas de caution, libellés adaptés
    function majOperation() {
      var vente = formulaire.querySelector('input[name="operation"]:checked').value === 'vente';
      document.getElementById('libelle-prix').textContent = vente ? 'Prix de vente' : 'Loyer mensuel';
      formulaire.querySelector('.champ-caution').hidden = vente;
      document.getElementById('apercu-operation').textContent = vente ? 'Vente' : 'Location';
      document.getElementById('apercu-libelle-prix').textContent = vente ? 'Prix de vente net' : 'Loyer mensuel';
      document.getElementById('apercu-unite').textContent = vente ? 'FCFA' : 'FCFA / mois';
    }
    formulaire.querySelectorAll('input[name="operation"]').forEach(function (r) { r.addEventListener('change', majOperation); });

    // Ville → quartiers proposés
    var ville = document.getElementById('champ-ville');
    var quartier = document.getElementById('champ-quartier');
    function majVille() {
      quartier.querySelectorAll('optgroup').forEach(function (g) { g.hidden = g.label !== ville.value; });
      var choisi = quartier.selectedOptions[0];
      if (choisi && choisi.parentElement.hidden) quartier.value = '';
    }
    ville.addEventListener('change', majVille);

    // Prévisualisation en direct
    var titre = document.getElementById('champ-titre');
    function majApercu() {
      document.getElementById('compteur-titre').textContent = titre.value.length;
      document.getElementById('apercu-titre').textContent = titre.value || 'Titre de votre annonce';
      var q = quartier.selectedOptions[0];
      document.getElementById('apercu-lieu').textContent = (q && q.value ? q.textContent : 'Quartier') + ', ' + ville.value;
      var prix = document.getElementById('champ-prix').value;
      document.getElementById('apercu-prix').textContent = prix ? Number(prix).toLocaleString('fr-FR') : '—';
    }
    formulaire.addEventListener('input', majApercu);
    formulaire.addEventListener('change', majApercu);

    var grille = document.getElementById('apercu-annonce');
    if (grille) {
      grille.addEventListener('change', function () {
        var premiere = grille.querySelector('img');
        var img = document.getElementById('apercu-photo');
        var vide = document.getElementById('apercu-vide');
        if (premiere && vide) { img.src = premiere.src; img.hidden = false; vide.hidden = true; }
      });
    }

    majCategorie();
    majOperation();
    majVille();
    majApercu();
    afficher(parseInt(formulaire.dataset.etapeInitiale, 10) || 0, false);
  })();
</script>
