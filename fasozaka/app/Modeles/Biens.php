<?php
declare(strict_types=1);

/**
 * FasoZaka — Modèle : biens, photos, vérifications, consultations
 * app/Modeles/Biens.php
 */

const POINTS_VERIFICATION = [
    'identite_bailleur'  => ['Identité du bailleur vérifiée (CNIB)', 20],
    'titre_propriete'    => ['Titre de propriété / PUH conforme', 25],
    'visite_agent'       => ['Visite physique complète du bien', 25],
    'position_gps'       => ['Position GPS conforme à l’annonce', 15],
    'descriptif_complet' => ['Descriptif et photos conformes', 15],
];

const MAX_PHOTOS_BIEN = 8; // règle BIE-04 (trigger trg_photos_max_8)

/** Requête de base : bien + quartier + photo de couverture. */
function sql_biens(): string
{
    return 'SELECT b.*, q.nom AS quartier, q.ville AS ville,
              (SELECT p.chemin FROM photos_biens p WHERE p.bien_id = b.id ORDER BY p.est_couverture DESC, p.ordre, p.id LIMIT 1) AS photo_chemin
            FROM biens b JOIN quartiers q ON q.id = b.quartier_id';
}

/** Ajoute les champs calculés utilisés par les vues. */
function normaliser_bien(array $b): array
{
    $b['id'] = (int) $b['id'];
    $b['prix_xof'] = (int) $b['prix_xof'];
    $b['caution_xof'] = (int) $b['caution_xof'];
    $b['score_confiance'] = (int) $b['score_confiance'];
    $b['latitude'] = (float) $b['latitude'];
    $b['longitude'] = (float) $b['longitude'];
    $b['surface_m2'] = $b['surface_m2'] !== null ? (float) $b['surface_m2'] : null;
    $b['caracteristiques'] = json_decode((string) ($b['caracteristiques'] ?? ''), true) ?: [];
    $b['photo'] = url_media('biens', $b['photo_chemin'] ?? null);
    return $b;
}

/** Bien par identifiant, quel que soit son statut. */
function bien_par_id(int $id): ?array
{
    $b = ligne(sql_biens() . ' WHERE b.id = ?', [$id]);
    return $b ? normaliser_bien($b) : null;
}

/** Bien visible publiquement (publié, réservé ou conclu). */
function bien_public(int $id): ?array
{
    $b = ligne(sql_biens() . " WHERE b.id = ? AND b.statut IN ('publie','reserve','conclu')", [$id]);
    return $b ? normaliser_bien($b) : null;
}

/**
 * Recherche paginée dans le catalogue public.
 * $f : q, operation, categorie, ville, quartier_id, standing, typologie, budget_min, budget_max, score, tri
 */
function rechercher_biens(array $f, int $page = 1, int $parPage = 9): array
{
    $conditions = ["b.statut IN ('publie','reserve')"];
    $params = [];

    if (!empty($f['q'])) {
        $conditions[] = '(b.titre LIKE ? OR b.code_zaka LIKE ? OR q.nom LIKE ? OR q.ville LIKE ? OR b.reperes LIKE ?)';
        $motif = '%' . $f['q'] . '%';
        array_push($params, $motif, $motif, $motif, $motif, $motif);
    }
    foreach (['operation', 'categorie', 'standing', 'typologie'] as $champ) {
        if (!empty($f[$champ])) {
            $conditions[] = "b.$champ = ?";
            $params[] = $f[$champ];
        }
    }
    if (!empty($f['ville'])) {
        $conditions[] = 'q.ville = ?';
        $params[] = $f['ville'];
    }
    if (!empty($f['quartier_id'])) {
        $conditions[] = 'b.quartier_id = ?';
        $params[] = (int) $f['quartier_id'];
    }
    if (!empty($f['budget_min'])) {
        $conditions[] = 'b.prix_xof >= ?';
        $params[] = (int) $f['budget_min'];
    }
    if (!empty($f['budget_max'])) {
        $conditions[] = 'b.prix_xof <= ?';
        $params[] = (int) $f['budget_max'];
    }
    if (!empty($f['score'])) {
        $conditions[] = 'b.score_confiance > 70';
    }

    $where = ' WHERE ' . implode(' AND ', $conditions);
    $ordre = match ($f['tri'] ?? '') {
        'prix_asc'  => 'b.prix_xof ASC',
        'prix_desc' => 'b.prix_xof DESC',
        'date'      => 'b.publie_le DESC',
        default     => 'b.score_confiance DESC, b.publie_le DESC',
    };

    $total = (int) valeur('SELECT COUNT(*) FROM biens b JOIN quartiers q ON q.id = b.quartier_id' . $where, $params);
    $page = max(1, min($page, (int) ceil(max($total, 1) / $parPage)));
    $decalage = ($page - 1) * $parPage;

    $liste = lignes(sql_biens() . $where . " ORDER BY $ordre LIMIT $parPage OFFSET $decalage", $params);
    // Tous les résultats pour la carte (coordonnées uniquement, plafonnés)
    $carte = lignes('SELECT b.id, b.titre, b.code_zaka, b.latitude, b.longitude, b.prix_xof, b.operation, q.nom AS quartier, q.ville
                     FROM biens b JOIN quartiers q ON q.id = b.quartier_id' . $where . ' LIMIT 500', $params);

    return [
        'biens' => array_map('normaliser_bien', $liste),
        'carte' => $carte,
        'total' => $total,
        'page'  => $page,
        'pages' => (int) ceil($total / $parPage),
    ];
}

/** Derniers biens publiés (accueil). */
function biens_recents(int $nombre = 6): array
{
    return array_map('normaliser_bien', lignes(sql_biens() . " WHERE b.statut = 'publie' ORDER BY b.publie_le DESC LIMIT " . (int) $nombre));
}

function biens_proprietaire(int $idProprietaire): array
{
    $sql = 'SELECT b.*, q.nom AS quartier, q.ville AS ville,
              (SELECT p.chemin FROM photos_biens p WHERE p.bien_id = b.id ORDER BY p.est_couverture DESC, p.ordre, p.id LIMIT 1) AS photo_chemin,
              (SELECT COUNT(*) FROM consultations_biens c WHERE c.bien_id = b.id) AS vues,
              (SELECT COUNT(*) FROM photos_biens p2 WHERE p2.bien_id = b.id) AS nb_photos
            FROM biens b JOIN quartiers q ON q.id = b.quartier_id
            WHERE b.proprietaire_id = ? ORDER BY b.modifie_le DESC';
    return array_map('normaliser_bien', lignes($sql, [$idProprietaire]));
}

function photos_bien(int $idBien): array
{
    return array_map(static fn (array $p): array => $p + ['url' => url_media('biens', $p['chemin'])],
        lignes('SELECT * FROM photos_biens WHERE bien_id = ? ORDER BY est_couverture DESC, ordre, id', [$idBien]));
}

function verifications_bien(int $idBien): array
{
    return lignes('SELECT v.*, u.prenom, u.nom FROM verifications v JOIN utilisateurs u ON u.id = v.verifie_par WHERE v.bien_id = ? ORDER BY v.verifie_le', [$idBien]);
}

/** Code Zaka unique : ZK-<3 lettres du quartier>-<numéro>. */
function generer_code_zaka(string $quartier): string
{
    $lettres = strtoupper(substr(preg_replace('/[^A-Z]/', '', strtoupper(sans_accents($quartier))) ?: 'BF', 0, 3));
    do {
        $code = sprintf('ZK-%s-%04d', $lettres, random_int(1, 9999));
    } while (valeur('SELECT 1 FROM biens WHERE code_zaka = ?', [$code]));
    return $code;
}

/** Enregistre une consultation (une par visiteur et par jour). */
function enregistrer_consultation(int $idBien): void
{
    $jeton = $_COOKIE['zk_visiteur'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $jeton)) {
        $jeton = bin2hex(random_bytes(16));
        setcookie('zk_visiteur', $jeton, ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    }
    $deja = valeur('SELECT 1 FROM consultations_biens WHERE bien_id = ? AND visiteur_token = ? AND consulte_le > UTC_TIMESTAMP() - INTERVAL 1 DAY', [$idBien, $jeton]);
    if (!$deja) {
        inserer('consultations_biens', ['bien_id' => $idBien, 'visiteur_token' => $jeton]);
    }
}
