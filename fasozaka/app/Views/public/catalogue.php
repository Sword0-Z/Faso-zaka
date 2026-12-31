<?php
declare(strict_types=1);

/**
 * FasoZaka — E02 : Catalogue des biens certifiés
 * app/Views/public/catalogue.php
 *
 * Filtrage, tri et pagination côté serveur (paramètres GET), carte Leaflet
 * alimentée par les mêmes résultats.
 */

$g = static fn (string $cle): string => entree($cle, 'get');
$filtres = [
    'q'           => mb_substr($g('q'), 0, 100),
    'operation'   => entree_choix('operation', ['location', 'vente'], 'get') ?? '',
    'categorie'   => entree_choix('categorie', ['appartement_neuf', 'appartement_ancien', 'terrain_vide'], 'get') ?? '',
    'ville'       => $g('ville'),
    'quartier_id' => entree_entier('quartier_id', 'get') ?? '',
    'standing'    => entree_choix('standing', ['haut_standing', 'moyen_standing', 'economique'], 'get') ?? '',
    'typologie'   => entree_choix('typologie', ['F1', 'F2', 'F3', 'F4', 'F5', 'F6_plus'], 'get') ?? '',
    'budget_min'  => entree_entier('budget_min', 'get') ?? '',
    'budget_max'  => entree_entier('budget_max', 'get') ?? '',
    'score'       => $g('score') === '1' ? '1' : '',
    'tri'         => entree_choix('tri', ['score', 'prix_asc', 'prix_desc', 'date'], 'get') ?? 'score',
];
$vue = in_array($g('vue'), ['carte', 'grille', 'mixte'], true) ? $g('vue') : 'mixte';
$resultat = rechercher_biens($filtres, entree_entier('p', 'get') ?? 1);
$parVille = quartiers_par_ville();

$donneesCarte = array_map(static fn (array $b): array => [
    'id' => (string) $b['id'], 'code' => $b['code_zaka'], 'titre' => $b['titre'], 'quartier' => $b['quartier'], 'ville' => $b['ville'],
    'lat' => (float) $b['latitude'], 'lng' => (float) $b['longitude'],
    'prix' => fcfa($b['prix_xof']) . ($b['operation'] === 'vente' ? ' FCFA' : ' FCFA/mois'),
    'prix_court' => prix_court((int) $b['prix_xof']), 'url' => lien('fiche_bien', ['id' => $b['id']]),
], $resultat['carte']);

$actifs = array_filter($filtres, static fn ($v, $k) => $v !== '' && $k !== 'tri', ARRAY_FILTER_USE_BOTH);
$lienPage = static fn (int $p): string => lien('catalogue', array_filter($filtres + ['vue' => $vue, 'p' => $p], static fn ($v) => $v !== ''));
$sel = static fn (string $cle, string $valeur): string => (string) $filtres[$cle] === $valeur ? 'selected' : '';
?>

<section id="catalogue" class="catalogue <?= $actifs ? 'filtres-ouverts' : '' ?>" data-vue="<?= e($vue) ?>">

  <form class="catalogue-filtres" method="get" action="index.php" role="search" aria-label="Filtrer les biens" data-auto-envoi>
    <input type="hidden" name="page" value="catalogue">
    <input type="hidden" name="vue" value="<?= e($vue) ?>">
    <div class="container">
      <div class="filtres-ligne-1">
        <label class="recherche-pilule">
          <span class="material-symbols-outlined">search</span>
          <span class="sr-only">Rechercher</span>
          <input type="search" name="q" value="<?= e($filtres['q']) ?>" placeholder="Quartier, ville, titre ou Code Zaka (ZK-…)" autocomplete="off">
          <span class="code-zaka sombre masquer-mobile">ZAKA-VERIF</span>
        </label>

        <fieldset class="segmente" aria-label="Type d'opération">
          <?php foreach (['' => 'Tous', 'location' => 'Location', 'vente' => 'Vente'] as $val => $lib): ?>
            <label class="segmente-choix"><input type="radio" name="operation" value="<?= $val ?>" <?= $filtres['operation'] === $val ? 'checked' : '' ?>><span><?= $lib ?></span></label>
          <?php endforeach; ?>
        </fieldset>

        <button type="button" class="btn btn-primary" id="catalogue-btn-filtres" aria-expanded="false" onclick="document.getElementById('catalogue').classList.toggle('filtres-ouverts')">
          <span class="material-symbols-outlined">tune</span>Filtrer
        </button>
      </div>

      <div class="filtres-ligne-2">
        <label class="filtre-champ"><span class="sr-only">Catégorie</span>
          <select name="categorie" class="form-select">
            <option value="">Toutes catégories</option>
            <option value="appartement_neuf" <?= $sel('categorie', 'appartement_neuf') ?>>Logement neuf</option>
            <option value="appartement_ancien" <?= $sel('categorie', 'appartement_ancien') ?>>Logement ancien</option>
            <option value="terrain_vide" <?= $sel('categorie', 'terrain_vide') ?>>Terrain</option>
          </select>
        </label>
        <label class="filtre-champ"><span class="sr-only">Ville</span>
          <select name="ville" class="form-select">
            <option value="">Toutes les villes</option>
            <?php foreach (array_keys($parVille) as $ville): ?>
              <option value="<?= e($ville) ?>" <?= $sel('ville', $ville) ?>><?= e($ville) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="filtre-champ"><span class="sr-only">Quartier</span>
          <select name="quartier_id" class="form-select">
            <option value="">Tous les quartiers</option>
            <?php foreach ($parVille as $ville => $liste): ?>
              <?php if ($filtres['ville'] !== '' && $filtres['ville'] !== $ville) { continue; } ?>
              <optgroup label="<?= e($ville) ?>">
                <?php foreach ($liste as $q): ?><option value="<?= (int) $q['id'] ?>" <?= $sel('quartier_id', (string) $q['id']) ?>><?= e($q['nom']) ?></option><?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="filtre-champ"><span class="sr-only">Standing</span>
          <select name="standing" class="form-select">
            <option value="">Tout standing</option>
            <?php foreach (['haut_standing', 'moyen_standing', 'economique'] as $s): ?>
              <option value="<?= $s ?>" <?= $sel('standing', $s) ?>><?= e(libelle_standing($s)) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="filtre-champ"><span class="sr-only">Typologie</span>
          <select name="typologie" class="form-select">
            <option value="">Typologie</option>
            <?php foreach (['F1', 'F2', 'F3', 'F4', 'F5', 'F6_plus'] as $t): ?>
              <option value="<?= $t ?>" <?= $sel('typologie', $t) ?>><?= $t === 'F6_plus' ? 'F6 et +' : $t ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <div class="filtre-budget">
          <span class="material-symbols-outlined">payments</span>
          <label><span class="sr-only">Budget minimum</span><input type="number" name="budget_min" min="0" step="5000" placeholder="Min FCFA" value="<?= e((string) $filtres['budget_min']) ?>"></label>
          <span aria-hidden="true">–</span>
          <label><span class="sr-only">Budget maximum</span><input type="number" name="budget_max" min="0" step="5000" placeholder="Max FCFA" value="<?= e((string) $filtres['budget_max']) ?>"></label>
        </div>
        <label class="puce"><input type="checkbox" name="score" value="1" <?= $filtres['score'] ? 'checked' : '' ?>><span class="material-symbols-outlined icone-sm">verified</span>Score de confiance &gt; 70</label>
        <?php if ($actifs): ?>
          <a href="<?= e(lien('catalogue', ['vue' => $vue])) ?>" class="btn btn-ghost btn-sm" id="catalogue-reinitialiser">Réinitialiser</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="resultats-barre">
      <div class="container">
        <div class="flex items-center flex-wrap gap-sm">
          <h1 class="resultats-titre"><?= fcfa($resultat['total']) ?> bien<?= $resultat['total'] > 1 ? 's' : '' ?> certifié<?= $resultat['total'] > 1 ? 's' : '' ?> disponible<?= $resultat['total'] > 1 ? 's' : '' ?></h1>
        </div>
        <div class="flex items-center gap-sm">
          <label for="catalogue-tri" class="texte-sm texte-doux masquer-mobile">Trier par :</label>
          <select id="catalogue-tri" name="tri" class="form-select tri-select">
            <option value="score" <?= $sel('tri', 'score') ?>>Pertinence &amp; Score Zaka</option>
            <option value="prix_asc" <?= $sel('tri', 'prix_asc') ?>>Prix croissant</option>
            <option value="prix_desc" <?= $sel('tri', 'prix_desc') ?>>Prix décroissant</option>
            <option value="date" <?= $sel('tri', 'date') ?>>Plus récents</option>
          </select>
          <div class="segmente masquer-tablette" id="catalogue-vues" role="group" aria-label="Disposition">
            <button type="button" data-vue="grille" aria-label="Affichage en grille"><span class="material-symbols-outlined">grid_view</span></button>
            <button type="button" data-vue="mixte" aria-label="Liste et carte"><span class="material-symbols-outlined">view_sidebar</span></button>
            <button type="button" data-vue="carte" aria-label="Carte seule"><span class="material-symbols-outlined">map</span></button>
          </div>
        </div>
      </div>
    </div>
  </form>

  <div class="container catalogue-corps">
    <div class="catalogue-liste-col">
      <?php if ($resultat['biens']): ?>
        <div id="catalogue-liste" class="catalogue-liste">
          <?php foreach ($resultat['biens'] as $bien): ?><?= carte_bien($bien, true) ?><?php endforeach; ?>
        </div>
        <?php if ($resultat['pages'] > 1): ?>
          <nav class="pagination" aria-label="Pagination des résultats">
            <?php if ($resultat['page'] > 1): ?><a href="<?= e($lienPage($resultat['page'] - 1)) ?>" aria-label="Page précédente"><span class="material-symbols-outlined">chevron_left</span></a><?php endif; ?>
            <?php for ($p = 1; $p <= $resultat['pages']; $p++): ?>
              <?php if ($p === $resultat['page']): ?><span class="active" aria-current="page"><?= $p ?></span>
              <?php elseif (abs($p - $resultat['page']) <= 2 || $p === 1 || $p === $resultat['pages']): ?><a href="<?= e($lienPage($p)) ?>"><?= $p ?></a>
              <?php elseif (abs($p - $resultat['page']) === 3): ?><span class="ellipse">…</span><?php endif; ?>
            <?php endfor; ?>
            <?php if ($resultat['page'] < $resultat['pages']): ?><a href="<?= e($lienPage($resultat['page'] + 1)) ?>" aria-label="Page suivante"><span class="material-symbols-outlined">chevron_right</span></a><?php endif; ?>
          </nav>
        <?php endif; ?>
      <?php else: ?>
        <?= $actifs
            ? etat_vide('search_off', 'Aucun bien ne correspond à vos critères', 'Élargissez votre budget ou retirez un filtre.', '<a class="btn btn-outline btn-sm" href="' . e(lien('catalogue')) . '">Réinitialiser les filtres</a>')
            : etat_vide('home_work', 'Aucune annonce certifiée pour le moment', 'Les biens apparaissent ici dès qu’un agent les a vérifiés sur le terrain.') ?>
      <?php endif; ?>
    </div>

    <aside class="catalogue-carte-col" aria-label="Carte interactive des biens">
      <div class="carte-cadre">
        <div id="carte-catalogue" class="carte-leaflet"></div>
        <div class="carte-surcouche haut">
          <?php foreach ($parVille as $ville => $liste): ?>
            <button type="button" class="badge badge-blanc" data-centrer-ville="<?= e($liste[0]['latitude'] . ',' . $liste[0]['longitude']) ?>"><?= e($ville) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="carte-surcouche bas">
          <span class="badge badge-blanc"><span class="point texte-succes"></span><?= count($donneesCarte) ?> bien(s) sur la carte</span>
        </div>
      </div>
    </aside>
  </div>

  <button type="button" id="btn-bascule-carte" class="btn-flottant"><span class="material-symbols-outlined">map</span> Voir la carte</button>
</section>

<script type="application/json" id="donnees-biens"><?= json_encode($donneesCarte, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
