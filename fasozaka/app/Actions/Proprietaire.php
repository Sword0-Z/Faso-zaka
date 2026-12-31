<?php
declare(strict_types=1);

/**
 * FasoZaka — Actions du propriétaire : dépôt et gestion des annonces
 * app/Actions/Proprietaire.php
 */

const PHOTOS_MIN_SOUMISSION = 3;

/** Charge un bien appartenant au propriétaire connecté (sinon 404). */
function bien_du_proprietaire(int $idBien, int $idProprietaire): array
{
    $bien = bien_par_id($idBien);
    if (!$bien || (int) $bien['proprietaire_id'] !== $idProprietaire) {
        page_introuvable();
    }
    return $bien;
}

/** Création ou modification d'une annonce (brouillon ou soumission à l'audit). */
function action_bien_enregistrer(): never
{
    $proprio = exiger_role('proprietaire');
    $idBien = entree_entier('id');
    $existant = $idBien ? bien_du_proprietaire($idBien, (int) $proprio['id']) : null;
    $retour = lien('proprietaire_formulaire', $idBien ? ['id' => $idBien] : []);

    if ($existant && in_array($existant['statut'], ['reserve', 'conclu'], true)) {
        flash('danger', 'Un bien réservé ou conclu ne peut plus être modifié.');
        rediriger(lien('proprietaire_biens'));
    }

    $soumettre = entree('intention') === 'soumettre';
    $operation = entree_choix('operation', ['location', 'vente']);
    $categorie = entree_choix('categorie', ['appartement_neuf', 'appartement_ancien', 'terrain_vide']);
    $titre = entree('titre');
    $description = entree('description');
    $quartierId = entree_entier('quartier_id');
    $lat = entree_decimal('latitude');
    $lng = entree_decimal('longitude');
    $reperes = mb_substr(entree('reperes'), 0, 255);
    $surface = entree_decimal('surface_m2');
    $prix = entree_entier('prix_xof');
    $caution = $operation === 'vente' ? 0 : (entree_entier('caution_xof') ?? 0);
    $estTerrain = $categorie === 'terrain_vide';
    $typologie = $estTerrain ? null : entree_choix('typologie', ['F1', 'F2', 'F3', 'F4', 'F5', 'F6_plus']);
    $standing = $estTerrain ? null : entree_choix('standing', ['haut_standing', 'moyen_standing', 'economique']);
    $estLotie = $estTerrain ? (entree('est_lotie') === '0' ? 0 : 1) : null;

    // Caractéristiques (JSON)
    $caracteristiques = [];
    if (!$estTerrain) {
        foreach (['chambres', 'salles_de_bain'] as $cle) {
            $n = filter_var($_POST['caracteristiques'][$cle] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 30]]);
            if ($n !== false) {
                $caracteristiques[$cle] = $n;
            }
        }
    }
    foreach (array_keys(EQUIPEMENTS) as $cle) {
        if (!empty($_POST['equipements'][$cle])) {
            $caracteristiques[$cle] = true;
        }
    }

    $erreurs = [];
    if ($operation === null) {
        $erreurs['operation'] = 'Choisissez location ou vente.';
    }
    if ($categorie === null) {
        $erreurs['categorie'] = 'Choisissez une catégorie.';
    }
    if (mb_strlen($titre) < 10 || mb_strlen($titre) > 90) {
        $erreurs['titre'] = 'Titre de 10 à 90 caractères.';
    }
    if (mb_strlen($description) < 50 || mb_strlen($description) > 5000) {
        $erreurs['description'] = 'Description de 50 à 5 000 caractères.';
    }
    if (!$quartierId || !valeur('SELECT 1 FROM quartiers WHERE id = ?', [$quartierId])) {
        $erreurs['quartier_id'] = 'Choisissez un quartier.';
    }
    if (!coordonnees_burkina($lat, $lng)) {
        $erreurs['latitude'] = 'Placez le repère GPS du bien sur la carte.';
    }
    if ($surface === null || $surface < 10 || $surface > 1000000) {
        $erreurs['surface_m2'] = 'Surface invalide.';
    }
    if (!$estTerrain && $typologie === null) {
        $erreurs['typologie'] = 'Typologie requise pour un logement.';
    }
    if (!$estTerrain && $standing === null) {
        $erreurs['standing'] = 'Standing requis pour un logement.';
    }
    if ($prix === null || $prix < 5000 || $prix > 5_000_000_000) {
        $erreurs['prix_xof'] = 'Prix invalide.';
    }
    if ($operation === 'location' && ($caution < 0 || ($prix && $caution > $prix * 3))) {
        $erreurs['caution_xof'] = 'La caution ne peut pas dépasser 3 mois de loyer.';
    }

    // Règle SEC-01 : aucune coordonnée personnelle dans les textes publics
    foreach (['titre' => $titre, 'description' => $description, 'reperes' => $reperes] as $champ => $texte) {
        if ($texte !== '' && contient_coordonnees($texte)) {
            $erreurs[$champ] = 'Les numéros, e-mails et liens WhatsApp sont interdits (politique ZK-SOUPÇON-ZÉRO).';
            journaliser('sec01_coordonnees', 'biens', $idBien, 'Coordonnées détectées dans le champ « ' . $champ . ' » — enregistrement bloqué');
        }
    }

    $nouvellesPhotos = fichiers_recus('photos');
    $nbExistantes = $existant ? (int) valeur('SELECT COUNT(*) FROM photos_biens WHERE bien_id = ?', [$idBien]) : 0;
    if ($nbExistantes + count($nouvellesPhotos) > MAX_PHOTOS_BIEN) {
        $erreurs['photos'] = 'Maximum ' . MAX_PHOTOS_BIEN . ' photos par bien (vous en avez déjà ' . $nbExistantes . ').';
    }
    if ($soumettre && $nbExistantes + count($nouvellesPhotos) < PHOTOS_MIN_SOUMISSION) {
        $erreurs['photos'] = 'Ajoutez au moins ' . PHOTOS_MIN_SOUMISSION . ' photos pour commander l’audit terrain.';
    }
    if ($erreurs) {
        retour_avec_erreurs($erreurs, $retour);
    }

    // Enregistrement des fichiers (avant la base, pour pouvoir annuler proprement)
    $fichiers = [];
    try {
        foreach ($nouvellesPhotos as $photo) {
            $fichiers[] = enregistrer_image($photo, 'biens');
        }
    } catch (RuntimeException $e) {
        array_walk($fichiers, static fn (string $f) => supprimer_media('biens', $f));
        retour_avec_erreurs(['photos' => $e->getMessage()], $retour, $e->getMessage());
    }

    $quartier = (string) valeur('SELECT nom FROM quartiers WHERE id = ?', [$quartierId]);
    $donnees = [
        'quartier_id' => $quartierId, 'titre' => $titre, 'description' => $description,
        'categorie' => $categorie, 'operation' => $operation, 'typologie' => $typologie, 'standing' => $standing,
        'surface_m2' => $surface, 'est_lotie' => $estLotie, 'prix_xof' => $prix, 'caution_xof' => $caution,
        'caracteristiques' => json_encode($caracteristiques, JSON_UNESCAPED_UNICODE), 'reperes' => $reperes !== '' ? $reperes : null,
        'latitude' => round($lat, 8), 'longitude' => round($lng, 8),
    ];
    // Une modification d'annonce publiée repasse en modération
    $donnees['statut'] = $soumettre || ($existant && in_array($existant['statut'], ['en_attente', 'publie'], true)) ? 'en_attente' : 'brouillon';

    try {
        $idBien = transaction(static function () use ($existant, $idBien, $donnees, $proprio, $quartier, $fichiers, $nbExistantes): int {
            if ($existant) {
                $sets = implode(', ', array_map(static fn (string $c): string => "`$c` = :$c", array_keys($donnees)));
                requete("UPDATE biens SET $sets WHERE id = :id", $donnees + ['id' => $idBien]);
                $id = $idBien;
            } else {
                $id = inserer('biens', $donnees + ['proprietaire_id' => $proprio['id'], 'code_zaka' => generer_code_zaka($quartier)]);
            }
            foreach ($fichiers as $i => $nom) {
                inserer('photos_biens', ['bien_id' => $id, 'chemin' => $nom, 'est_couverture' => $nbExistantes === 0 && $i === 0 ? 1 : 0, 'ordre' => $nbExistantes + $i]);
            }
            return $id;
        });
    } catch (PDOException $e) {
        array_walk($fichiers, static fn (string $f) => supprimer_media('biens', $f));
        throw $e;
    }

    journaliser($existant ? 'bien_modifie' : 'bien_cree', 'biens', $idBien, $donnees['statut'] === 'en_attente' ? 'Soumis à l’audit terrain' : 'Enregistré en brouillon');
    flash('succes', $donnees['statut'] === 'en_attente'
        ? 'Annonce soumise : un agent FasoZaka va vérifier votre bien sur place.'
        : 'Brouillon enregistré.');
    rediriger(lien('proprietaire_biens'));
}

function action_bien_archiver(): never
{
    $proprio = exiger_role('proprietaire');
    $bien = bien_du_proprietaire(entree_entier('bien_id') ?? 0, (int) $proprio['id']);
    if (!in_array($bien['statut'], ['brouillon', 'en_attente', 'publie'], true)) {
        flash('danger', 'Ce bien ne peut pas être archivé.');
    } else {
        requete("UPDATE biens SET statut = 'archive' WHERE id = ?", [$bien['id']]);
        journaliser('bien_archive', 'biens', $bien['id'], $bien['code_zaka']);
        flash('succes', 'Annonce archivée : elle n’apparaît plus dans le catalogue.');
    }
    rediriger(lien('proprietaire_biens'));
}

function action_bien_republier(): never
{
    $proprio = exiger_role('proprietaire');
    $bien = bien_du_proprietaire(entree_entier('bien_id') ?? 0, (int) $proprio['id']);
    if ($bien['statut'] === 'archive') {
        requete("UPDATE biens SET statut = 'en_attente' WHERE id = ?", [$bien['id']]);
        journaliser('bien_republie', 'biens', $bien['id'], 'Retour en modération');
        flash('succes', 'Annonce renvoyée en modération.');
    }
    rediriger(lien('proprietaire_biens'));
}

function action_bien_supprimer(): never
{
    $proprio = exiger_role('proprietaire');
    $bien = bien_du_proprietaire(entree_entier('bien_id') ?? 0, (int) $proprio['id']);
    if ($bien['statut'] !== 'brouillon') {
        flash('danger', 'Seuls les brouillons peuvent être supprimés. Archivez plutôt cette annonce.');
        rediriger(lien('proprietaire_biens'));
    }
    $photos = array_column(lignes('SELECT chemin FROM photos_biens WHERE bien_id = ?', [$bien['id']]), 'chemin');
    requete('DELETE FROM biens WHERE id = ?', [$bien['id']]);
    array_walk($photos, static fn (string $f) => supprimer_media('biens', $f));
    journaliser('bien_supprime', 'biens', $bien['id'], 'Brouillon ' . $bien['code_zaka'] . ' supprimé');
    flash('succes', 'Brouillon supprimé.');
    rediriger(lien('proprietaire_biens'));
}

function action_photo_supprimer(): never
{
    $proprio = exiger_role('proprietaire');
    $photo = ligne('SELECT p.*, b.proprietaire_id, b.statut FROM photos_biens p JOIN biens b ON b.id = p.bien_id WHERE p.id = ?', [entree_entier('photo_id') ?? 0]);
    if (!$photo || (int) $photo['proprietaire_id'] !== (int) $proprio['id']) {
        page_introuvable();
    }
    if (in_array($photo['statut'], ['reserve', 'conclu'], true)) {
        flash('danger', 'Les photos d’un bien réservé ne peuvent plus être modifiées.');
    } else {
        requete('DELETE FROM photos_biens WHERE id = ?', [$photo['id']]);
        supprimer_media('biens', $photo['chemin']);
        if ((int) $photo['est_couverture']) {
            requete('UPDATE photos_biens SET est_couverture = 1 WHERE bien_id = ? ORDER BY ordre, id LIMIT 1', [$photo['bien_id']]);
        }
        flash('succes', 'Photo supprimée.');
    }
    rediriger(lien('proprietaire_formulaire', ['id' => $photo['bien_id']]));
}

function action_photo_couverture(): never
{
    $proprio = exiger_role('proprietaire');
    $photo = ligne('SELECT p.*, b.proprietaire_id FROM photos_biens p JOIN biens b ON b.id = p.bien_id WHERE p.id = ?', [entree_entier('photo_id') ?? 0]);
    if (!$photo || (int) $photo['proprietaire_id'] !== (int) $proprio['id']) {
        page_introuvable();
    }
    transaction(static function () use ($photo): void {
        requete('UPDATE photos_biens SET est_couverture = 0 WHERE bien_id = ?', [$photo['bien_id']]);
        requete('UPDATE photos_biens SET est_couverture = 1 WHERE id = ?', [$photo['id']]);
    });
    flash('succes', 'Photo de couverture mise à jour.');
    rediriger(lien('proprietaire_formulaire', ['id' => $photo['bien_id']]));
}
