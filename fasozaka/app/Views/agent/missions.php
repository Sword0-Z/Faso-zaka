<?php
declare(strict_types=1);

/**
 * FasoZaka — E10 : Missions terrain de l'agent
 * app/Views/agent/missions.php
 *
 * Deux types de missions :
 *  - audit d'un bien soumis par un propriétaire (statut en_attente) ;
 *  - visite vidéo demandée par un client (à prendre, puis assignée à l'agent).
 */

$u = utilisateur();
$rayon = (int) config('GEO_RAYON_MAX_AGENT_M', '300');

$audits = lignes("SELECT b.id, b.titre, b.code_zaka, b.latitude, b.longitude, b.modifie_le, b.reperes, q.nom AS quartier, q.ville,
        p.prenom AS proprio_prenom, p.nom AS proprio_nom,
        (SELECT COUNT(*) FROM verifications v WHERE v.bien_id = b.id) AS nb_verifs
    FROM biens b JOIN quartiers q ON q.id = b.quartier_id JOIN utilisateurs p ON p.id = b.proprietaire_id
    WHERE b.statut = 'en_attente' ORDER BY b.modifie_le");
$visitesAssignees = lignes(sql_visites() . " WHERE v.agent_id = ? AND v.statut = 'acceptee' ORDER BY v.date_souhaitee", [$u['id']]);
$visitesLibres = lignes(sql_visites() . " WHERE v.statut = 'demandee' ORDER BY v.date_souhaitee");
$historique = lignes("SELECT action, details, cree_le, objet, objet_id FROM journal_actions
    WHERE utilisateur_id = ? AND action IN ('audit_conforme','audit_non_conforme','visite_realisee','gps_hors_zone') ORDER BY id DESC LIMIT 8", [$u['id']]);
$terminesMois = (int) valeur("SELECT COUNT(*) FROM journal_actions WHERE utilisateur_id = ? AND action IN ('audit_conforme','audit_non_conforme','visite_realisee')
    AND cree_le >= DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-01')", [$u['id']]);

$urgentAudit = static fn (array $b): bool => strtotime($b['modifie_le'] . ' UTC') < time() - 48 * 3600;
$urgentVisite = static fn (array $v): bool => strtotime($v['date_souhaitee']) <= strtotime('tomorrow');

$carte = [];
foreach ($audits as $b) {
    $carte[] = ['cle' => 'b' . $b['id'], 'code' => $b['code_zaka'], 'titre' => 'Audit — ' . $b['titre'], 'lat' => (float) $b['latitude'], 'lng' => (float) $b['longitude'], 'urgent' => $urgentAudit($b)];
}
foreach ($visitesAssignees as $v) {
    $carte[] = ['cle' => 'v' . $v['id'], 'code' => $v['code_zaka'], 'titre' => 'Visite vidéo — ' . $v['titre'], 'lat' => (float) $v['latitude'], 'lng' => (float) $v['longitude'], 'urgent' => $urgentVisite($v)];
}
$numero = 0;

$espace = [
    'titre'      => 'Missions terrain',
    'sous_titre' => 'Rayon de validation GPS : ' . $rayon . ' m · Activez la localisation de votre téléphone sur place',
];
?>

<div class="container espace-corps">
  <div class="kpis">
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Biens à auditer</span><span class="icone-carre sm"><span class="material-symbols-outlined">fact_check</span></span></div><div class="kpi-valeur"><?= count($audits) ?></div></div>
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Mes visites vidéo</span><span class="icone-carre sm"><span class="material-symbols-outlined">videocam</span></span></div><div class="kpi-valeur"><?= count($visitesAssignees) ?></div><span class="kpi-tendance"><?= count($visitesLibres) ?> demande(s) à prendre</span></div>
    <div class="kpi sombre"><div class="kpi-haut"><span class="kpi-libelle">Rapports ce mois</span><span class="icone-carre sm"><span class="material-symbols-outlined">task_alt</span></span></div><div class="kpi-valeur"><?= $terminesMois ?></div></div>
  </div>

  <div class="missions-grille">
    <section class="card missions-liste">
      <div class="card-entete"><h2><span class="material-symbols-outlined">list_alt</span>Mes missions</h2></div>
      <?php if (!$audits && !$visitesAssignees && !$visitesLibres): ?>
        <div class="card-corps"><?= etat_vide('task_alt', 'Aucune mission en attente', 'Les biens soumis par les propriétaires et les demandes de visite apparaîtront ici.') ?></div>
      <?php endif; ?>
      <ul>
        <?php foreach ($audits as $b): ?>
          <?php $numero++; $urgent = $urgentAudit($b); ?>
          <li class="mission <?= $urgent ? 'urgente' : '' ?>">
            <div class="mission-tete">
              <span class="mission-num"><?= $numero ?></span>
              <div class="flex-1">
                <div class="flex flex-wrap items-center gap-xs"><span class="badge badge-info"><span class="material-symbols-outlined">fact_check</span>Audit du bien</span><?php if ($urgent): ?><span class="badge badge-danger">En attente depuis + 48 h</span><?php endif; ?><?php if ($b['nb_verifs']): ?><span class="badge badge-succes"><?= (int) $b['nb_verifs'] ?> contrôle(s) déjà validé(s)</span><?php endif; ?></div>
                <h3 class="mission-titre"><?= e($b['titre']) ?></h3>
                <p class="texte-xs texte-doux mono"><?= e($b['code_zaka']) ?></p>
              </div>
            </div>
            <dl class="mission-infos">
              <div><dt><span class="material-symbols-outlined">location_on</span>Quartier</dt><dd><?= e($b['quartier']) ?></dd></div>
              <div><dt><span class="material-symbols-outlined">person</span>Propriétaire</dt><dd><?= e($b['proprio_prenom'] . ' ' . mb_substr($b['proprio_nom'], 0, 1) . '.') ?></dd></div>
              <div><dt><span class="material-symbols-outlined">event</span>Soumis le</dt><dd><?= e(date_fr($b['modifie_le'])) ?></dd></div>
            </dl>
            <div class="mission-actions">
              <button type="button" class="btn btn-light btn-sm" data-mission-localiser="b<?= (int) $b['id'] ?>"><span class="material-symbols-outlined">near_me</span>Localiser</button>
              <a href="https://www.openstreetmap.org/directions?to=<?= e($b['latitude'] . ',' . $b['longitude']) ?>" target="_blank" rel="noopener" class="btn btn-light btn-sm"><span class="material-symbols-outlined">directions</span>Itinéraire</a>
              <a href="<?= e(lien('agent_rapport', ['type' => 'bien', 'id' => $b['id']])) ?>" class="btn btn-vert btn-sm"><span class="material-symbols-outlined">play_arrow</span>Démarrer l’audit</a>
            </div>
          </li>
        <?php endforeach; ?>

        <?php foreach ($visitesAssignees as $v): ?>
          <?php $numero++; $urgent = $urgentVisite($v); ?>
          <li class="mission <?= $urgent ? 'urgente' : '' ?>">
            <div class="mission-tete">
              <span class="mission-num"><?= $numero ?></span>
              <div class="flex-1">
                <div class="flex flex-wrap items-center gap-xs"><span class="badge badge-menthe"><span class="material-symbols-outlined">videocam</span>Visite vidéo</span><?php if ($urgent): ?><span class="badge badge-danger">Prévue au plus tard demain</span><?php endif; ?></div>
                <h3 class="mission-titre"><?= e($v['titre']) ?></h3>
                <p class="texte-xs texte-doux mono"><?= e($v['code_zaka']) ?></p>
              </div>
            </div>
            <dl class="mission-infos">
              <div><dt><span class="material-symbols-outlined">location_on</span>Quartier</dt><dd><?= e($v['quartier']) ?></dd></div>
              <div><dt><span class="material-symbols-outlined">person</span>Client</dt><dd><?= e($v['client_prenom'] . ' ' . mb_substr($v['client_nom'], 0, 1) . '.') ?></dd></div>
              <div><dt><span class="material-symbols-outlined">event</span>Date souhaitée</dt><dd class="<?= $urgent ? 'texte-danger' : '' ?>"><?= e(date_fr($v['date_souhaitee'])) ?></dd></div>
            </dl>
            <?php if ($v['instructions']): ?><p class="texte-xs"><strong>Demande du client :</strong> <?= e($v['instructions']) ?></p><?php endif; ?>
            <div class="mission-actions">
              <button type="button" class="btn btn-light btn-sm" data-mission-localiser="v<?= (int) $v['id'] ?>"><span class="material-symbols-outlined">near_me</span>Localiser</button>
              <a href="<?= e(lien('agent_rapport', ['type' => 'visite', 'id' => $v['id']])) ?>" class="btn btn-vert btn-sm"><span class="material-symbols-outlined">videocam</span>Filmer la visite</a>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>

      <?php if ($visitesLibres): ?>
        <div class="card-entete" style="border-top:1px solid var(--zk-bordure)"><h2><span class="material-symbols-outlined">inbox</span>Demandes de visite à prendre</h2></div>
        <ul>
          <?php foreach ($visitesLibres as $v): ?>
            <li class="mission">
              <div class="flex flex-wrap items-center justify-between gap-sm">
                <div><strong class="texte-sm"><?= e($v['titre']) ?></strong><p class="texte-xs texte-doux"><?= e($v['quartier'] . ', ' . $v['ville']) ?> · souhaitée le <?= e(date_fr($v['date_souhaitee'])) ?></p></div>
                <form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="visite_prendre"><input type="hidden" name="visite_id" value="<?= (int) $v['id'] ?>"><button class="btn btn-primary btn-sm"><span class="material-symbols-outlined">add_task</span>Prendre la mission</button></form>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($historique): ?>
        <div class="card-entete" style="border-top:1px solid var(--zk-bordure)"><h2><span class="material-symbols-outlined">history</span>Mes derniers rapports</h2></div>
        <ul class="historique">
          <?php foreach ($historique as $h): ?>
            <li><span class="badge <?= $h['action'] === 'gps_hors_zone' ? 'badge-danger' : ($h['action'] === 'audit_non_conforme' ? 'badge-alerte' : 'badge-succes') ?>"><?= e(['audit_conforme' => 'Audit conforme', 'audit_non_conforme' => 'Non conforme', 'visite_realisee' => 'Vidéo déposée', 'gps_hors_zone' => 'Hors zone'][$h['action']]) ?></span><span class="texte-xs texte-doux flex-1"><?= e(mb_substr((string) $h['details'], 0, 110)) ?></span><span class="texte-xs nowrap"><?= e(date_fr($h['cree_le'], true)) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <aside class="missions-carte">
      <div class="carte-cadre">
        <div id="carte-missions" class="carte-leaflet"></div>
        <div class="carte-surcouche haut"><span class="badge badge-blanc"><span class="material-symbols-outlined">radar</span>Zones de validation : rayon <?= $rayon ?> m</span></div>
        <div class="carte-surcouche bas">
          <span class="badge badge-blanc"><span class="point" style="color:var(--zk-info)"></span>Votre position</span>
          <span class="badge badge-blanc"><span class="point texte-danger"></span>Urgent</span>
        </div>
      </div>
    </aside>
  </div>
</div>

<script type="application/json" id="donnees-missions"><?= json_encode(['rayon' => $rayon, 'missions' => $carte], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
