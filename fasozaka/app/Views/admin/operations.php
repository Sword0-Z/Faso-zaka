<?php
declare(strict_types=1);

/**
 * FasoZaka — Console : visites vidéo et séquestre
 * app/Views/admin/operations.php
 */

$onglet = entree('onglet', 'get') === 'sequestre' ? 'sequestre' : 'visites';
$agents = lignes("SELECT id, prenom, nom, ville FROM utilisateurs WHERE role = 'agent' AND est_actif = 1 ORDER BY prenom");
$visites = lignes(sql_visites() . " WHERE v.statut IN ('demandee','acceptee','realisee') ORDER BY FIELD(v.statut, 'realisee', 'demandee', 'acceptee'), v.demandee_le");
$recentes = lignes(sql_visites() . " WHERE v.statut IN ('validee','refusee','annulee') ORDER BY v.id DESC LIMIT 10");
$reservations = lignes("SELECT r.*, b.titre, b.code_zaka, u.prenom, u.nom, u.telephone,
      (SELECT CONCAT(p.operateur, '|', p.reference, '|', p.statut) FROM paiements p WHERE p.reservation_id = r.id ORDER BY p.id DESC LIMIT 1) AS paiement
    FROM reservations r JOIN biens b ON b.id = r.bien_id JOIN utilisateurs u ON u.id = r.client_id
    ORDER BY FIELD(r.statut, 'sequestre', 'en_attente_paiement', 'finalisee', 'remboursee', 'annulee'), r.creee_le DESC LIMIT 100");

$espace = ['titre' => 'Visites vidéo & séquestre', 'sous_titre' => 'Assignation des agents, validation des vidéos sous 72 h, suivi des fonds consignés'];
?>

<div class="container espace-corps">
  <div class="card" data-onglets>
    <div class="onglets" role="tablist" style="padding:0 1rem">
      <button type="button" class="onglet <?= $onglet === 'visites' ? 'active' : '' ?>" data-panneau="#p-visites"><span class="material-symbols-outlined">videocam</span>Visites vidéo <span class="badge badge-alerte"><?= count($visites) ?></span></button>
      <button type="button" class="onglet <?= $onglet === 'sequestre' ? 'active' : '' ?>" data-panneau="#p-sequestre"><span class="material-symbols-outlined">lock</span>Réservations &amp; séquestre</button>
    </div>

    <!-- VISITES -->
    <div class="panneau <?= $onglet === 'visites' ? 'active' : '' ?>" id="p-visites">
      <?php if (!$agents): ?>
        <div class="card-corps"><div class="alerte alerte-alerte"><span class="material-symbols-outlined">badge</span><div><strong>Aucun agent actif</strong>Créez un compte agent dans <a class="gras" href="<?= e(lien_admin('gestion')) ?>">Utilisateurs &amp; contenus</a> pour pouvoir assigner les visites.</div></div></div>
      <?php endif; ?>
      <?php if ($visites): ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Bien</th><th>Client</th><th>Date souhaitée</th><th>Statut</th><th style="min-width:280px">Action</th></tr></thead>
            <tbody>
              <?php foreach ($visites as $v): ?>
                <?php $reste = $v['statut'] === 'realisee' ? heures_restantes_validation($v['realisee_le']) : null; ?>
                <tr>
                  <td><div class="gras texte-sm"><?= e($v['titre']) ?></div><div class="mono texte-xs texte-doux"><?= e($v['code_zaka'] . ' · ' . $v['quartier']) ?></div></td>
                  <td class="nowrap texte-sm"><?= e($v['client_prenom'] . ' ' . $v['client_nom']) ?><br><span class="texte-xs texte-doux"><?= e($v['client_telephone']) ?></span></td>
                  <td class="nowrap"><?= e(date_fr($v['date_souhaitee'])) ?></td>
                  <td>
                    <span class="badge <?= STATUTS_VISITE[$v['statut']][1] ?>"><?= e(STATUTS_VISITE[$v['statut']][0]) ?></span>
                    <?php if ($v['agent_prenom']): ?><div class="texte-xs texte-doux mt-xs">Agent : <?= e($v['agent_prenom'] . ' ' . $v['agent_nom']) ?></div><?php endif; ?>
                    <?php if ($reste !== null): ?><div class="texte-xs mt-xs <?= $reste <= 12 ? 'texte-danger' : 'texte-alerte' ?> gras"><?= $reste ?> h pour valider</div><?php endif; ?>
                  </td>
                  <td>
                    <?php if ($v['statut'] === 'realisee'): ?>
                      <div class="flex flex-wrap gap-xs">
                        <button type="button" class="btn btn-light btn-xs" data-modale-ouvrir="video-<?= (int) $v['id'] ?>"><span class="material-symbols-outlined">play_arrow</span>Visionner</button>
                        <form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="visite_decider"><input type="hidden" name="visite_id" value="<?= (int) $v['id'] ?>"><input type="hidden" name="decision" value="validee"><button class="btn btn-succes btn-xs">Valider</button></form>
                        <form method="post" action="index.php" data-confirmer="Refuser cette vidéo ?"><?= csrf_champ() ?><input type="hidden" name="action" value="visite_decider"><input type="hidden" name="visite_id" value="<?= (int) $v['id'] ?>"><input type="hidden" name="decision" value="refusee"><button class="btn btn-light btn-xs">Refuser</button></form>
                      </div>
                    <?php elseif ($agents): ?>
                      <form method="post" action="index.php" class="flex gap-xs">
                        <?= csrf_champ() ?><input type="hidden" name="action" value="visite_assigner"><input type="hidden" name="visite_id" value="<?= (int) $v['id'] ?>">
                        <label class="sr-only" for="agent-<?= (int) $v['id'] ?>">Agent</label>
                        <select id="agent-<?= (int) $v['id'] ?>" name="agent_id" class="form-select" style="min-height:34px;font-size:.8rem" required>
                          <option value="">Choisir un agent…</option>
                          <?php foreach ($agents as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (int) $v['agent_id'] === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['prenom'] . ' ' . $a['nom'] . ' (' . $a['ville'] . ')') ?></option><?php endforeach; ?>
                        </select>
                        <button class="btn btn-vert btn-xs"><?= $v['agent_id'] ? 'Réassigner' : 'Assigner' ?></button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="card-corps"><?= etat_vide('videocam', 'Aucune visite à traiter') ?></div>
      <?php endif; ?>
      <?php if ($recentes): ?>
        <div class="card-corps texte-xs texte-doux">Dernières décisions : <?php foreach ($recentes as $r): ?><span class="badge <?= STATUTS_VISITE[$r['statut']][1] ?>"><?= e($r['code_zaka']) ?> · <?= e(STATUTS_VISITE[$r['statut']][0]) ?></span> <?php endforeach; ?></div>
      <?php endif; ?>
    </div>

    <!-- SÉQUESTRE -->
    <div class="panneau <?= $onglet === 'sequestre' ? 'active' : '' ?>" id="p-sequestre">
      <?php if ($reservations): ?>
        <div class="barre-outils">
          <label class="sr-only" for="filtre-statut-res">Statut</label>
          <select id="filtre-statut-res" class="form-select" data-filtre-table="#corps-reservations" data-colonne="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (STATUTS_RESERVATION as $cle => [$lib]): ?><option value="<?= $cle ?>"><?= e($lib) ?></option><?php endforeach; ?>
          </select>
          <div class="champ-icone"><span class="material-symbols-outlined">search</span><input type="search" class="form-control" placeholder="Client, bien, référence…" data-recherche-table="#corps-reservations" aria-label="Rechercher"></div>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Référence</th><th>Bien</th><th>Client</th><th data-tri="nombre" style="text-align:right">Montant</th><th>Paiement</th><th>Statut</th><th></th></tr></thead>
            <tbody id="corps-reservations">
              <?php foreach ($reservations as $r): ?>
                <?php [$op, $ref, $statutP] = array_pad(explode('|', (string) $r['paiement']), 3, ''); ?>
                <tr data-statut="<?= e($r['statut']) ?>">
                  <td class="nowrap mono texte-xs gras"><?= e(reference_sequestre($r)) ?><br><span class="texte-pale"><?= e(date_fr($r['creee_le'], true)) ?></span></td>
                  <td><div class="gras texte-sm"><?= e($r['titre']) ?></div><div class="mono texte-xs texte-doux"><?= e($r['code_zaka']) ?></div></td>
                  <td class="nowrap texte-sm"><?= e($r['prenom'] . ' ' . $r['nom']) ?><br><span class="texte-xs texte-doux"><?= e($r['telephone']) ?></span></td>
                  <td class="gras nowrap" style="text-align:right" data-valeur="<?= (int) $r['montant_xof'] ?>"><?= fcfa($r['montant_xof']) ?> FCFA</td>
                  <td class="texte-xs"><?= $op ? e(OPERATEURS[$op] ?? $op) . '<br><span class="mono">' . e($ref) . '</span>' : '—' ?><?php if ($statutP): ?><br><span class="badge <?= STATUTS_PAIEMENT[$statutP][1] ?? '' ?>"><?= e(STATUTS_PAIEMENT[$statutP][0] ?? $statutP) ?></span><?php endif; ?></td>
                  <td><span class="badge <?= STATUTS_RESERVATION[$r['statut']][1] ?>"><?= e(STATUTS_RESERVATION[$r['statut']][0]) ?></span></td>
                  <td><?php if ($r['statut'] === 'sequestre'): ?><button type="button" class="btn btn-light btn-xs" data-modale-ouvrir="modale-remboursement" data-contexte="<?= e(reference_sequestre($r) . ' — ' . fcfa($r['montant_xof']) . ' FCFA') ?>" data-champs='<?= e(json_encode(['reservation_id' => (string) $r['id']])) ?>'>Rembourser</button><?php endif; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="card-corps"><?= etat_vide('lock', 'Aucune réservation') ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php foreach ($visites as $v): ?>
  <?php if ($v['statut'] === 'realisee' && $v['video_chemin']): ?>
    <div class="modale" id="video-<?= (int) $v['id'] ?>" role="dialog" aria-modal="true" aria-hidden="true">
      <div class="modale-boite" style="max-width:760px">
        <div class="modale-entete"><h2><?= e($v['code_zaka'] . ' — ' . $v['titre']) ?></h2><button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button></div>
        <div class="modale-corps">
          <video class="lecteur" controls preload="metadata" src="<?= e(url_media('videos', $v['video_chemin'])) ?>"></video>
          <p class="texte-xs texte-doux mt-sm">Filmée le <?= e(date_fr($v['realisee_le'], true)) ?> par <?= e($v['agent_prenom'] . ' ' . $v['agent_nom']) ?> à <?= distance_metres((float) $v['latitude_agent'], (float) $v['longitude_agent'], (float) $v['latitude'], (float) $v['longitude']) ?> m du bien.</p>
          <?php if ($v['commentaire_agent']): ?><p class="texte-sm mt-sm"><strong>Commentaire :</strong> <?= e($v['commentaire_agent']) ?></p><?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<div class="modale" id="modale-remboursement" role="dialog" aria-modal="true" aria-labelledby="titre-remb" aria-hidden="true">
  <form class="modale-boite" method="post" action="index.php" data-valider>
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="reservation_rembourser">
    <input type="hidden" name="reservation_id" value="">
    <div class="modale-entete"><h2 id="titre-remb">Restituer les fonds au client</h2><button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button></div>
    <div class="modale-corps">
      <p class="mb-md"><strong data-contexte-cible>—</strong></p>
      <div class="form-group"><label class="form-label" for="motif-remb">Motif (litige, désistement…) <span class="requis">*</span></label><input id="motif-remb" name="motif" class="form-control" required minlength="5" maxlength="255"></div>
      <div class="alerte alerte-alerte"><span class="material-symbols-outlined">warning</span><div>Le bien sera remis au catalogue. Le reversement vers le Mobile Money du client se fait depuis le compte marchand de l’opérateur.</div></div>
    </div>
    <div class="modale-pied"><button type="button" class="btn btn-light" data-modale-fermer>Annuler</button><button type="submit" class="btn btn-danger">Confirmer le remboursement</button></div>
  </form>
</div>
