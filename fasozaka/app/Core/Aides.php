<?php
declare(strict_types=1);

/**
 * FasoZaka — Fonctions d'aide à l'affichage (utilisées par les vues)
 * app/Core/Aides.php
 */

/** Échappe une valeur pour un affichage HTML sûr. */
function e(string|int|float|null $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

/** Lien interne : index.php?page=XXXX&… */
function lien(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['page' => $page], $params));
}

/** Lien vers la console d'administration cachée. */
function lien_admin(string $vue = 'tableau', array $params = []): string
{
    return lien(config('ADMIN_CHEMIN'), array_merge(['vue' => $vue], $params));
}

/** URL d'un média stocké hors du dossier public. */
function url_media(string $type, ?string $nom): ?string
{
    return $nom ? lien('fichier', ['type' => $type, 'nom' => $nom]) : null;
}

/** Montant en francs CFA (espace comme séparateur de milliers). */
function fcfa(int|float|string|null $montant): string
{
    return number_format((float) $montant, 0, ',', ' ');
}

/** Prix court pour les marqueurs de carte (450k, 85 M). */
function prix_court(int $montant): string
{
    if ($montant >= 1_000_000) {
        return rtrim(rtrim(number_format($montant / 1_000_000, 1, ',', ''), '0'), ',') . ' M';
    }
    return (string) round($montant / 1000) . 'k';
}

/** Date lisible (jj/mm/aaaa [hh:mm]). */
function date_fr(?string $date, bool $heure = false): string
{
    if (!$date) {
        return '—';
    }
    return date($heure ? 'd/m/Y H:i' : 'd/m/Y', strtotime($date));
}

/** Classe CSS du score de confiance : vert > 70, orange 40–70, rouge < 40. */
function classe_score(int $score): string
{
    return match (true) {
        $score > 70  => 'score-eleve',
        $score >= 40 => 'score-moyen',
        default      => 'score-faible',
    };
}

function libelle_statut(string $statut): string
{
    return [
        'brouillon' => 'Brouillon', 'en_attente' => 'En attente d’audit', 'publie' => 'Publié',
        'reserve' => 'Réservé', 'conclu' => 'Conclu', 'archive' => 'Archivé',
    ][$statut] ?? ucfirst($statut);
}

function libelle_categorie(string $categorie): string
{
    return ['appartement_neuf' => 'Logement neuf', 'appartement_ancien' => 'Logement ancien', 'terrain_vide' => 'Terrain'][$categorie] ?? $categorie;
}

function libelle_standing(?string $standing): string
{
    return ['haut_standing' => 'Haut standing', 'moyen_standing' => 'Moyen standing', 'economique' => 'Économique'][$standing ?? ''] ?? 'Terrain nu';
}

function libelle_role(string $role): string
{
    return ['client' => 'Client', 'proprietaire' => 'Propriétaire', 'agent' => 'Agent terrain', 'admin' => 'Administrateur'][$role] ?? $role;
}

/** Initiales pour les avatars sans photo. */
function initiales(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

/** Avatar : initiales sur fond menthe (aucune photo de profil dans le schéma). */
function avatar(array $u, string $classe = ''): string
{
    return '<span class="avatar avatar-initiales ' . e($classe) . '" aria-hidden="true">' . e(initiales($u['prenom'] ?? '?', $u['nom'] ?? '')) . '</span>';
}

/** Minuscules sans accents (recherche). */
function sans_accents(string $texte): string
{
    $t = mb_strtolower($texte);
    return strtr($t, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'ô' => 'o', 'î' => 'i', 'ï' => 'i', 'ç' => 'c', 'û' => 'u', 'ù' => 'u']);
}

/** Image d'un bien ou visuel neutre si aucune photo n'a encore été déposée. */
function image_bien(?string $url, string $alt, string $classe = ''): string
{
    if ($url === null) {
        return '<span class="media-vide ' . e($classe) . '" role="img" aria-label="Photo à venir"><span class="material-symbols-outlined">home_work</span></span>';
    }
    return sprintf('<img src="%s" alt="%s" loading="lazy" class="%s">', e($url), e($alt), e($classe));
}

/** Points forts affichés sur les cartes (à partir des caractéristiques JSON). */
function atouts_bien(array $b): array
{
    $c = $b['caracteristiques'];
    $atouts = [];
    if ($b['surface_m2'] !== null) {
        $atouts[] = ['square_foot', fcfa($b['surface_m2']) . ' m²'];
    }
    if (!empty($c['chambres'])) {
        $atouts[] = ['bed', $c['chambres'] . ' chambre' . ($c['chambres'] > 1 ? 's' : '')];
    }
    if (!empty($c['salles_de_bain'])) {
        $atouts[] = ['bathtub', $c['salles_de_bain'] . ' salle' . ($c['salles_de_bain'] > 1 ? 's' : '') . ' de bain'];
    }
    $equipements = EQUIPEMENTS;
    foreach ($equipements as $cle => [$icone, $libelle]) {
        if (!empty($c[$cle])) {
            $atouts[] = [$icone, $libelle];
        }
    }
    if ($b['categorie'] === 'terrain_vide') {
        $atouts[] = ['grid_on', (int) $b['est_lotie'] ? 'Parcelle lotie' : 'Non lotie'];
    }
    return array_slice($atouts, 0, 4);
}

/** Équipements proposés dans le formulaire (clés du JSON `caracteristiques`). */
const EQUIPEMENTS = [
    'forage'             => ['water_drop', 'Forage'],
    'raccordement_onea'  => ['water', 'Raccordement ONEA'],
    'raccordement_sonabel' => ['bolt', 'Raccordement SONABEL'],
    'groupe_electrogene' => ['electrical_services', 'Groupe électrogène'],
    'solaire'            => ['solar_power', 'Kit solaire'],
    'climatisation'      => ['ac_unit', 'Climatisation'],
    'parking'            => ['local_parking', 'Parking'],
    'piscine'            => ['pool', 'Piscine'],
    'gardien'            => ['shield', 'Gardiennage'],
    'meuble'             => ['chair', 'Meublé'],
];

/** Carte d'un bien (accueil et catalogue). */
function carte_bien(array $bien, bool $horizontale = false): string
{
    $estVente = $bien['operation'] === 'vente';
    $score = (int) $bien['score_confiance'];
    $urlFiche = lien('fiche_bien', ['id' => $bien['id']]);

    ob_start(); ?>
    <article class="bien-card <?= $horizontale ? 'horizontale' : 'apparait' ?>" data-id="<?= (int) $bien['id'] ?>">
      <a href="<?= e($urlFiche) ?>" class="media" tabindex="-1" aria-hidden="true">
        <?= image_bien($bien['photo'], $bien['titre']) ?>
        <span class="bien-card-badges">
          <span class="badge badge-verre"><span class="material-symbols-outlined"><?= $score > 70 ? 'verified' : 'pin_drop' ?></span><?= $score > 70 ? 'Vérifié sur le terrain' : 'Localisé par GPS' ?></span>
          <span class="score plein <?= classe_score($score) ?>" title="Score de confiance FasoZaka"><span class="material-symbols-outlined">verified</span><?= $score ?>/100</span>
        </span>
      </a>
      <div class="bien-card-corps">
        <div class="bien-card-meta">
          <span class="code-zaka"><?= e($bien['code_zaka']) ?></span>
          <?php if ($bien['statut'] === 'reserve'): ?>
            <span class="badge statut-reserve">Réservé</span>
          <?php else: ?>
            <span class="bien-card-operation <?= $estVente ? 'vente' : '' ?>"><?= $estVente ? 'Vente' : 'Location' ?></span>
          <?php endif; ?>
        </div>
        <h3 class="bien-card-titre"><a href="<?= e($urlFiche) ?>"><?= e($bien['titre']) ?></a></h3>
        <p class="bien-card-lieu"><span class="material-symbols-outlined">location_on</span><?= e($bien['quartier']) ?>, <?= e($bien['ville']) ?></p>
        <?php if ($horizontale && $bien['reperes']): ?>
          <p class="bien-card-extrait"><?= e(libelle_standing($bien['standing']) . ' — ' . $bien['reperes']) ?></p>
        <?php endif; ?>
        <div class="bien-card-atouts">
          <?php foreach (atouts_bien($bien) as [$icone, $texte]): ?>
            <span><span class="material-symbols-outlined"><?= e($icone) ?></span><?= e($texte) ?></span>
          <?php endforeach; ?>
        </div>
        <div class="bien-card-pied">
          <div>
            <div class="prix-libelle"><?= $estVente ? 'Prix de vente net' : 'Loyer mensuel' ?></div>
            <div class="prix"><?= fcfa($bien['prix_xof']) ?> <small><?= $estVente ? 'FCFA' : 'FCFA / mois' ?></small></div>
          </div>
          <a href="<?= e($urlFiche) ?>" class="btn btn-vert btn-sm"><?= $horizontale ? 'Consulter' : 'Découvrir' ?></a>
        </div>
      </div>
    </article>
    <?php
    return (string) ob_get_clean();
}

/** Bloc « état vide » réutilisable. */
function etat_vide(string $icone, string $titre, string $texte = '', string $action = ''): string
{
    return '<div class="etat-vide"><span class="material-symbols-outlined">' . e($icone) . '</span>'
        . '<h3 class="titre-sm">' . e($titre) . '</h3>'
        . ($texte !== '' ? '<p class="texte-sm texte-doux">' . e($texte) . '</p>' : '')
        . ($action !== '' ? '<div class="mt-sm">' . $action . '</div>' : '')
        . '</div>';
}
