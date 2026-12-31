<?php
declare(strict_types=1);

/**
 * FasoZaka — Modèle : quartiers, actualités, équipe, leads, signalements
 * app/Modeles/Contenus.php
 */

const TYPES_ACTUALITE = [
    'communique'   => ['Communiqué', 'badge-info', 'campaign'],
    'nouveau_bien' => ['Nouveau bien', 'badge-succes', 'add_home'],
    'alerte'       => ['Alerte', 'badge-danger', 'warning'],
];

const STATUTS_LEAD = [
    'nouveau'       => ['Nouveau', 'badge-info'],
    'relance'       => ['Relancé', 'badge-alerte'],
    'interesse'     => ['Intéressé / converti', 'badge-succes'],
    'non_interesse' => ['Non intéressé', 'badge-neutre'],
    'desabonne'     => ['Désabonné', 'badge-danger'],
];

const SOURCES_LEAD = [
    'fiche_bien' => ['Fiche bien', 'home'],
    'footer'     => ['Newsletter', 'mail'],
    'accueil'    => ['Alerte accueil', 'notifications'],
];

const MOTIFS_SIGNALEMENT = [
    'annonce_frauduleuse' => 'Annonce frauduleuse / démarcheur',
    'bien_indisponible'   => 'Bien indisponible',
    'prix_incorrect'      => 'Prix incorrect',
    'photos_trompeuses'   => 'Photos trompeuses',
    'autre'               => 'Autre',
];

/* ----------------------------- Quartiers ----------------------------- */

function quartiers(): array
{
    return lignes('SELECT * FROM quartiers ORDER BY ville, nom');
}

/** Quartiers regroupés par ville : ['Ouagadougou' => [ [id, nom, …], … ] ] */
function quartiers_par_ville(): array
{
    $groupes = [];
    foreach (quartiers() as $q) {
        $groupes[$q['ville']][] = $q;
    }
    return $groupes;
}

function villes(): array
{
    return array_column(lignes('SELECT DISTINCT ville FROM quartiers ORDER BY ville'), 'ville');
}

/* ----------------------------- Actualités ---------------------------- */

function actualites_publiees(?string $type = null, ?string $recherche = null, int $limite = 30): array
{
    $sql = 'SELECT a.*, u.prenom, u.nom, u.role, b.code_zaka FROM actualites a
            JOIN utilisateurs u ON u.id = a.auteur_id LEFT JOIN biens b ON b.id = a.bien_id
            WHERE a.est_publie = 1';
    $params = [];
    if ($type !== null) {
        $sql .= ' AND a.type_actualite = ?';
        $params[] = $type;
    }
    if ($recherche !== null && $recherche !== '') {
        $sql .= ' AND (a.titre LIKE ? OR a.contenu LIKE ?)';
        $params[] = "%$recherche%";
        $params[] = "%$recherche%";
    }
    return lignes($sql . ' ORDER BY a.est_epingle DESC, a.publie_le DESC LIMIT ' . (int) $limite, $params);
}

/** Durée de lecture estimée (200 mots / minute). */
function duree_lecture(string $texte): int
{
    return max(1, (int) ceil(str_word_count(strip_tags($texte)) / 200));
}

/* ------------------------------- Équipe ------------------------------ */

function membres_visibles(): array
{
    return lignes('SELECT * FROM membres_equipe WHERE est_visible = 1 ORDER BY ordre, id');
}

/* -------------------------------- Leads ------------------------------ */

/**
 * Inscrit (ou réactive) un lead. Le consentement est obligatoire (contrainte chk_lead_consentement).
 */
function enregistrer_lead(string $email, string $source, ?int $idBien = null): void
{
    $existant = ligne('SELECT id, statut FROM leads WHERE email = ?', [$email]);
    if ($existant) {
        requete("UPDATE leads SET source = ?, dernier_bien_id = COALESCE(?, dernier_bien_id),
                 statut = IF(statut = 'desabonne', 'nouveau', statut) WHERE id = ?", [$source, $idBien, $existant['id']]);
        return;
    }
    $id = inserer('leads', [
        'email'           => $email,
        'source'          => $source,
        'consentement'    => 1,
        'jeton'           => bin2hex(random_bytes(32)),
        'dernier_bien_id' => $idBien,
        'utilisateur_id'  => utilisateur()['id'] ?? null,
    ]);
    journaliser('lead_inscrit', 'leads', $id, 'Source : ' . $source);
}
