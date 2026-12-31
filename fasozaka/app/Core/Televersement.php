<?php
declare(strict_types=1);

/**
 * FasoZaka — Téléversement sécurisé des fichiers
 * app/Core/Televersement.php
 *
 * Les fichiers sont stockés HORS du dossier public (uploads/), renommés
 * aléatoirement et servis par la route « fichier » après contrôle.
 */

const TYPES_IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const TYPES_VIDEOS = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

/** Dossier physique d'un type de média (biens, equipe, videos). */
function dossier_media(string $type): string
{
    $relatif = match ($type) {
        'biens'  => config('UPLOAD_PATH_BIENS', '../uploads/biens/'),
        'equipe' => config('UPLOAD_PATH_EQUIPE', '../uploads/equipe/'),
        'videos' => config('UPLOAD_PATH_VIDEOS', '../uploads/videos/'),
        default  => throw new InvalidArgumentException('Type de média inconnu'),
    };
    // Les chemins du .env sont relatifs au dossier public/
    $chemin = RACINE . '/public/' . $relatif;
    if (!is_dir($chemin)) {
        mkdir($chemin, 0775, true);
    }
    return rtrim((string) realpath($chemin), '/\\') . DIRECTORY_SEPARATOR;
}

/** Réorganise $_FILES['x'] (multiple) en liste de fichiers. */
function fichiers_recus(string $champ): array
{
    $f = $_FILES[$champ] ?? null;
    if (!$f || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $liste = [];
    foreach ($f['name'] as $i => $nom) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $liste[] = ['name' => $nom, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $liste;
}

/** Type MIME réel du fichier (lecture du contenu, pas de l'extension). */
function type_mime_reel(string $chemin): string
{
    if (class_exists('finfo')) {
        return (string) (new finfo(FILEINFO_MIME_TYPE))->file($chemin);
    }
    $infos = @getimagesize($chemin);
    return $infos['mime'] ?? 'application/octet-stream';
}

/**
 * Enregistre un fichier téléversé après contrôle (taille, type réel).
 * Retourne le nom du fichier stocké, ou lève une RuntimeException lisible.
 */
function enregistrer_fichier(array $fichier, string $type, array $typesAutorises, int $tailleMaxMo): string
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(match ($fichier['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Fichier trop volumineux pour le serveur.',
            UPLOAD_ERR_PARTIAL => 'Le fichier n’a été que partiellement reçu.',
            default => 'Échec du téléversement du fichier.',
        });
    }
    if ($fichier['size'] > $tailleMaxMo * 1024 * 1024) {
        throw new RuntimeException("Fichier trop volumineux (maximum {$tailleMaxMo} Mo).");
    }
    if (!is_uploaded_file($fichier['tmp_name'])) {
        throw new RuntimeException('Fichier non valide.');
    }
    $mime = type_mime_reel($fichier['tmp_name']);
    if (!isset($typesAutorises[$mime])) {
        throw new RuntimeException('Format de fichier non autorisé (' . htmlspecialchars($fichier['name']) . ').');
    }
    if (str_starts_with($mime, 'image/') && @getimagesize($fichier['tmp_name']) === false) {
        throw new RuntimeException('Image illisible : ' . htmlspecialchars($fichier['name']) . '.');
    }

    $nom = bin2hex(random_bytes(16)) . '.' . $typesAutorises[$mime];
    if (!move_uploaded_file($fichier['tmp_name'], dossier_media($type) . $nom)) {
        throw new RuntimeException('Impossible d’enregistrer le fichier sur le serveur.');
    }
    return $nom;
}

function enregistrer_image(array $fichier, string $type): string
{
    return enregistrer_fichier($fichier, $type, TYPES_IMAGES, 8);
}

function enregistrer_video(array $fichier): string
{
    return enregistrer_fichier($fichier, 'videos', TYPES_VIDEOS, (int) config('UPLOAD_MAX_SIZE_MB', '50'));
}

/** Supprime un fichier stocké (nom validé pour éviter toute traversée de dossier). */
function supprimer_media(string $type, ?string $nom): void
{
    if ($nom && preg_match('/^[a-f0-9]{32}\.[a-z0-9]{3,4}$/', $nom)) {
        $chemin = dossier_media($type) . $nom;
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}

/** Diffuse un fichier stocké (route « fichier »). */
function servir_media(string $type, string $nom): never
{
    if (!in_array($type, ['biens', 'equipe', 'videos'], true) || !preg_match('/^[a-f0-9]{32}\.[a-z0-9]{3,4}$/', $nom)) {
        page_introuvable();
    }
    $chemin = dossier_media($type) . $nom;
    if (!is_file($chemin)) {
        page_introuvable();
    }

    // Les vidéos de visite ne sont visibles que par les personnes concernées
    if ($type === 'videos') {
        $u = utilisateur();
        $visite = ligne('SELECT client_id, agent_id FROM visites_video WHERE video_chemin = ?', [$nom]);
        if ($u === null || $visite === null || !in_array((int) $u['id'], [(int) $visite['client_id'], (int) $visite['agent_id']], true) && $u['role'] !== 'admin') {
            page_introuvable();
        }
    }

    $mime = type_mime_reel($chemin);
    $taille = filesize($chemin);
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: ' . ($type === 'videos' ? 'private, max-age=0' : 'public, max-age=604800'));
    header('Accept-Ranges: bytes');

    // Prise en charge des requêtes partielles (lecture vidéo avec avance rapide)
    $debut = 0;
    $fin = $taille - 1;
    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
        $debut = $m[1] === '' ? max(0, $taille - (int) $m[2]) : (int) $m[1];
        $fin = ($m[1] !== '' && $m[2] !== '') ? min((int) $m[2], $taille - 1) : $fin;
        if ($debut > $fin) {
            http_response_code(416);
            exit;
        }
        http_response_code(206);
        header("Content-Range: bytes {$debut}-{$fin}/{$taille}");
    }
    header('Content-Length: ' . ($fin - $debut + 1));

    $flux = fopen($chemin, 'rb');
    fseek($flux, $debut);
    $reste = $fin - $debut + 1;
    while ($reste > 0 && !feof($flux)) {
        $morceau = fread($flux, min(8192, $reste));
        echo $morceau;
        $reste -= strlen($morceau);
    }
    fclose($flux);
    exit;
}
