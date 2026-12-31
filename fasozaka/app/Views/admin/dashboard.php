<?php
declare(strict_types=1);

/**
 * FasoZaka — E14 : Console d'administration (tableau de bord)
 * app/Views/admin/dashboard.php
 */

$k = indicateurs_admin();
$activite = activite_mensuelle();
$maxActivite = max(1, ...array_map(static fn (array $m): int => max($m['publications'], $m['transactions']), $activite));
$repartition = repartition_quartiers();

$enAttente = lignes("SELECT b.*, q.nom AS quartier, u.prenom, u.nom,
      (SELECT p.chemin FROM photos_biens p WHERE p.bien_id = b.id ORDER BY p.est_couverture DESC, p.ordre LIMIT 1) AS photo_chemin,
      (SELECT j.details FROM journal_actions j WHERE j.objet = 'biens' AND j.objet_id = b.id AND j.action IN ('audit_conforme','audit_non_conforme') ORDER BY j.id DESC LIMIT 1) AS dernier_audit,
      (SELECT j.action FROM journal_actions j WHERE j.objet = 'biens' AND j.objet_id = b.id AND j.action IN ('audit_conforme','audit_non_conforme') ORDER BY j.id DESC LIMIT 1) AS resultat_audit
    FROM biens b JOIN quartiers q ON q.id = b.quartier_id JOIN utilisateurs u ON u.id = b.proprietaire_id
    WHERE b.statut = 'en_attente' ORDER BY b.modifie_le");
$inscriptions = lignes("SELECT id, prenom, nom, role, ville, cree_le, est_actif FROM utilisateurs WHERE role <> 'admin' ORDER BY cree_le DESC LIMIT 6");
$signalements = lignes("SELECT s.*, b.code_zaka, b.titre, b.id AS bien FROM signalements s JOIN biens b ON b.id = s.bien_id
    WHERE s.statut IN ('nouveau','en_cours') ORDER BY s.cree_le DESC LIMIT 10");
$alertesSecurite = lignes("SELECT j.*, u.prenom, u.nom FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
    WHERE j.action IN ('sec01_coordonnees','compte_verrouille','gps_hors_zone','connexion_refusee','paiement_code_invalide')
    ORDER BY j.id DESC LIMIT 6");

$segments = [];
$cumul = 0;
foreach ($repartition as [, $part, $couleur]) {
    $segments[] = $couleur . ' ' . $cumul . '% ' . ($cumul + $part) . '%';
    $cumul += $part;
}

$espace = [
    'titre'      => 'Console d’administration',
    'sous_titre' => 'Données en temps réel au ' . date('d/m/Y à H:i'),
];
?>

<div class="container espace-corps">
  <div class="kpis kpis-admin">
    <?php foreach ([
        ['home_work', 'Biens enregistrés', fcfa($k['biens_total'] ?? 0), ($k['biens_publies'] ?? 0) . ' publiés', false],
        ['pending_actions', 'À modérer', fcfa($k['biens_attente'] ?? 0), ($k['biens_attente_48h'] ?? 0) . ' depuis plus de 48 h', false],
        ['group', 'Utilisateurs', fcfa($k['utilisateurs'] ?? 0), '+' . ($k['utilisateurs_mois'] ?? 0) . ' ce mois', false],
        ['badge', 'Agents actifs', fcfa($k['agents'] ?? 0), ($k['visites_a_traiter'] ?? 0) . ' visite(s) à traiter', false],
        ['lock', 'Sous séquestre', fcfa($k['montant_sequestre'] ?? 0), 'FCFA bloqués', true],
        ['receipt_long', 'Paiements du mois', fcfa($k['transactions_mois'] ?? 0), ($k['signalements_ouverts'] ?? 0) . ' signalement(s) ouvert(s)', false],
    ] as [$icone, $libelle, $valeurK, $sous, $sombre]): ?>
      <div class="kpi <?= $sombre ? 'sombre' : '' ?>">
        <div class="kpi-haut"><span class="kpi-libelle"><?= e($libelle) ?></span><span class="icone-carre sm"><span class="material-symbols-outlined"><?= $icone ?></span></span></div>
        <div class="kpi-valeur"><?= e($valeurK) ?></div>
        <span class="kpi-tendance"><?= e($sous) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="tdb-grille egale mb-lg">
    <section class="card card-pad">
      <div class="flex flex-wrap justify-between items-center gap-sm">
        <h2 class="titre-sm">Activité des 6 derniers mois</h2>
        <div class="legende"><span><i style="background:var(--zk-vert-profond)"></i>Biens publiés</span><span><i style="background:var(--zk-menthe)"></i>Paiements réussis</span></div>
      </div>
      <div class="histo" role="img" aria-label="Histogramme des publications et paiements">
        <?php foreach ($activite as $m): ?>
          <div class="histo-col">
            <div class="histo-barres">
              <span class="histo-barre" data-hauteur="<?= round($m['publications'] / $maxActivite * 100) ?>" data-valeur="<?= $m['publications'] ?> publiés" style="height:<?= round($m['publications'] / $maxActivite * 100) ?>%"></span>
              <span class="histo-barre clair" data-hauteur="<?= round($m['transactions'] / $maxActivite * 100) ?>" data-valeur="<?= $m['transactions'] ?> paiements" style="height:<?= round($m['transactions'] / $maxActivite * 100) ?>%"></span>
            </div>
            <span class="histo-label"><?= e($m['libelle']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <section class="card card-pad">
      <h2 class="titre-sm mb-md">Répartition des biens par quartier</h2>
      <?php if ($repartition): ?>
        <div class="flex flex-wrap items-center gap-lg">
          <div class="anneau" style="background: conic-gradient(<?= e(implode(', ', $segments)) ?>)" role="img" aria-label="Répartition par quartier">
            <div class="anneau-centre"><strong><?= array_sum(array_column($repartition, 3)) ?></strong><span>biens</span></div>
          </div>
          <div class="repartition">
            <?php foreach ($repartition as [$nom, $part, $couleur, $n]): ?>
              <div class="repartition-ligne">
                <span class="flex items-center gap-xs"><i style="width:10px;height:10px;border-radius:3px;background:<?= e($couleur) ?>;display:inline-block"></i><?= e($nom) ?></span>
                <strong><?= $n ?> (<?= $part ?> %)</strong>
                <div class="jauge"><span style="width:<?= $part ?>%;background:<?= e($couleur) ?>"></span></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php else: ?>
        <?= etat_vide('donut_large', 'Aucun bien publié pour le moment') ?>
      <?php endif; ?>
    </section>
  </div>

  <div class="tdb-grille">
    <div class="pile">
      <section class="card">
        <div class="card-entete"><h2><span class="material-symbols-outlined">fact_check</span>Biens en attente de modération</h2><span class="badge badge-alerte"><?= count($enAttente) ?> à traiter</span></div>
        <?php if ($enAttente): ?>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Bien</th><th>Propriétaire</th><th data-tri="date">Soumis</th><th>Audit terrain</th><th data-tri="nombre">Score</th><th style="text-align:right">Décision</th></tr></thead>
              <tbody>
                <?php foreach ($enAttente as $b): ?>
                  <tr>
                    <td><div class="cellule-bien"><?= image_bien(url_media('biens', $b['photo_chemin']), '') ?><div><a class="gras texte-sm" href="<?= e(lien('fiche_bien', ['id' => $b['id']])) ?>" target="_blank"><?= e($b['titre']) ?></a><div class="mono texte-xs texte-doux"><?= e($b['code_zaka'] . ' · ' . $b['quartier']) ?></div></div></div></td>
                    <td class="nowrap"><?= e($b['prenom'] . ' ' . $b['nom']) ?></td>
                    <td class="nowrap" data-valeur="<?= e($b['modifie_le']) ?>"><?= e(date_fr($b['modifie_le'])) ?></td>
                    <td class="texte-xs" style="min-width:180px"><?php if ($b['resultat_audit']): ?><span class="badge <?= $b['resultat_audit'] === 'audit_conforme' ? 'badge-succes' : 'badge-danger' ?>"><?= $b['resultat_audit'] === 'audit_conforme' ? 'Conforme' : 'Non conforme' ?></span><br><?= e(mb_substr((string) $b['dernier_audit'], 0, 90)) ?><?php else: ?><span class="texte-alerte gras">En attente d’un agent</span><?php endif; ?></td>
                    <td data-valeur="<?= (int) $b['score_confiance'] ?>"><span class="score plein <?= classe_score((int) $b['score_confiance']) ?>"><?= (int) $b['score_confiance'] ?></span></td>
                    <td>
                      <div class="actions">
                        <form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="bien_moderer"><input type="hidden" name="bien_id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="decision" value="publier"><button class="btn btn-succes btn-xs" <?= (int) $b['score_confiance'] > 0 ? '' : 'disabled title="Aucun audit validé"' ?>><span class="material-symbols-outlined">check</span>Publier</button></form>
                        <button type="button" class="btn btn-light btn-xs" data-modale-ouvrir="modale-rejet" data-contexte="<?= e($b['code_zaka'] . ' — ' . $b['titre']) ?>" data-champs='<?= e(json_encode(['bien_id' => (string) $b['id']])) ?>'><span class="material-symbols-outlined">close</span>Rejeter</button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="card-corps"><?= etat_vide('task_alt', 'File de modération vide') ?></div>
        <?php endif; ?>
      </section>

      <section class="card">
        <div class="card-entete"><h2><span class="material-symbols-outlined">person_add</span>Dernières inscriptions</h2><a href="<?= e(lien_admin('gestion')) ?>" class="lien-fleche">Gérer les comptes<span class="material-symbols-outlined">arrow_forward</span></a></div>
        <?php if ($inscriptions): ?>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Utilisateur</th><th>Profil</th><th>Ville</th><th>Inscription</th></tr></thead>
              <tbody>
                <?php foreach ($inscriptions as $i): ?>
                  <tr>
                    <td><div class="personne"><?= avatar($i, 'avatar-sm') ?><span class="personne-nom texte-sm"><?= e($i['prenom'] . ' ' . $i['nom']) ?></span><?= (int) $i['est_actif'] ? '' : ' <span class="badge badge-danger">Suspendu</span>' ?></div></td>
                    <td><span class="badge badge-neutre"><?= e(libelle_role($i['role'])) ?></span></td>
                    <td class="texte-sm"><?= e($i['ville']) ?></td>
                    <td class="nowrap texte-sm"><?= e(date_fr($i['cree_le'], true)) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="card-corps"><?= etat_vide('group', 'Aucun utilisateur inscrit') ?></div>
        <?php endif; ?>
      </section>
    </div>

    <aside class="pile">
      <section class="card alertes-sec">
        <div class="card-entete"><h2><span class="material-symbols-outlined texte-danger">gpp_maybe</span>Alertes SEC-01</h2><span class="badge badge-danger"><?= count($signalements) ?> signalement(s)</span></div>
        <?php if (!$signalements && !$alertesSecurite): ?>
          <div class="card-corps"><?= etat_vide('verified_user', 'Aucune alerte') ?></div>
        <?php endif; ?>
        <ul>
          <?php foreach ($signalements as $s): ?>
            <li class="alerte-sec niveau-<?= $s['motif'] === 'annonce_frauduleuse' ? 'critique' : 'moyenne' ?>">
              <div class="flex items-start gap-sm">
                <span class="material-symbols-outlined">flag</span>
                <div class="flex-1">
                  <div class="flex flex-wrap items-center gap-xs mb-xs"><span class="badge <?= $s['motif'] === 'annonce_frauduleuse' ? 'badge-danger' : 'badge-alerte' ?>"><?= e(MOTIFS_SIGNALEMENT[$s['motif']]) ?></span><a class="mono texte-xs gras" href="<?= e(lien('fiche_bien', ['id' => $s['bien']])) ?>" target="_blank"><?= e($s['code_zaka']) ?></a></div>
                  <?php if ($s['commentaire']): ?><p class="texte-xs texte-doux"><?= e($s['commentaire']) ?></p><?php endif; ?>
                  <div class="flex flex-wrap items-center justify-between gap-xs mt-sm">
                    <span class="texte-xs texte-pale"><?= e(date_fr($s['cree_le'], true)) ?></span>
                    <div class="flex gap-xs">
                      <?php foreach (['rejete' => ['Classer', 'btn-light'], 'traite' => ['Traité', 'btn-light'], 'suspendre' => ['Retirer l’annonce', 'btn-danger']] as $decision => [$lib, $classe]): ?>
                        <form method="post" action="index.php" <?= $decision === 'suspendre' ? 'data-confirmer="Retirer cette annonce du catalogue ?"' : '' ?>><?= csrf_champ() ?><input type="hidden" name="action" value="signalement_traiter"><input type="hidden" name="signalement_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="decision" value="<?= $decision ?>"><button class="btn <?= $classe ?> btn-xs"><?= e($lib) ?></button></form>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
            </li>
          <?php endforeach; ?>
          <?php foreach ($alertesSecurite as $a): ?>
            <li class="alerte-sec niveau-faible">
              <div class="flex items-start gap-sm">
                <span class="material-symbols-outlined">shield</span>
                <div class="flex-1">
                  <strong class="texte-sm"><?= e(['sec01_coordonnees' => 'Coordonnées bloquées dans une annonce', 'compte_verrouille' => 'Compte verrouillé', 'gps_hors_zone' => 'Rapport hors zone GPS', 'connexion_refusee' => 'Connexion par la mauvaise interface', 'paiement_code_invalide' => 'Code de paiement erroné'][$a['action']] ?? $a['action']) ?></strong>
                  <p class="texte-xs texte-doux mt-xs"><?= e(trim(($a['prenom'] ?? 'Système') . ' ' . ($a['nom'] ?? '')) . ' — ' . mb_substr((string) $a['details'], 0, 120)) ?></p>
                  <span class="texte-xs texte-pale"><?= e(date_fr($a['cree_le'], true)) ?> · IP <?= e($a['adresse_ip']) ?></span>
                </div>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    </aside>
  </div>
</div>

<!-- Modale de rejet -->
<div class="modale" id="modale-rejet" role="dialog" aria-modal="true" aria-labelledby="titre-rejet" aria-hidden="true">
  <form class="modale-boite" method="post" action="index.php" data-valider>
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="bien_moderer">
    <input type="hidden" name="decision" value="rejeter">
    <input type="hidden" name="bien_id" value="">
    <div class="modale-entete"><h2 id="titre-rejet">Rejeter l'annonce</h2><button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button></div>
    <div class="modale-corps">
      <p class="mb-md"><strong data-contexte-cible>—</strong></p>
      <div class="form-group">
        <label class="form-label" for="motif-rejet">Motif (visible par le propriétaire) <span class="requis">*</span></label>
        <select id="motif-rejet" name="motif" class="form-select" required>
          <option value="">Choisir…</option>
          <option>Documents fonciers non conformes</option>
          <option>Annonce frauduleuse (SEC-01)</option>
          <option>Photos ne correspondant pas au bien</option>
          <option>Doublon d'une annonce existante</option>
          <option>Bien non conforme lors de l’audit terrain</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label" for="message-rejet">Corrections attendues</label><textarea id="message-rejet" name="message" class="form-control" maxlength="500"></textarea></div>
    </div>
    <div class="modale-pied"><button type="button" class="btn btn-light" data-modale-fermer>Annuler</button><button type="submit" class="btn btn-danger">Confirmer le rejet</button></div>
  </form>
</div>
