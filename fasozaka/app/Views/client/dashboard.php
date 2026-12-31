<?php
declare(strict_types=1);

/**
 * FasoZaka — E07 : Espace client
 * app/Views/client/dashboard.php
 */

$u = utilisateur();
$reservations = lignes('SELECT r.*, b.titre, b.code_zaka, b.operation, b.prix_xof, b.caution_xof, q.nom AS quartier,
      (SELECT p.chemin FROM photos_biens p WHERE p.bien_id = b.id ORDER BY p.est_couverture DESC, p.ordre LIMIT 1) AS photo_chemin
    FROM reservations r JOIN biens b ON b.id = r.bien_id JOIN quartiers q ON q.id = b.quartier_id
    WHERE r.client_id = ? AND r.statut <> \'annulee\' ORDER BY r.creee_le DESC', [$u['id']]);
$visites = lignes(sql_visites() . " WHERE v.client_id = ? AND v.statut <> 'annulee' ORDER BY v.demandee_le DESC", [$u['id']]);

$actives = array_filter($reservations, static fn (array $r): bool => in_array($r['statut'], ['en_attente_paiement', 'sequestre'], true));
$sequestre = array_sum(array_map(static fn (array $r): int => $r['statut'] === 'sequestre' ? (int) $r['montant_xof'] : 0, $reservations));
$visitesEnCours = array_filter($visites, static fn (array $v): bool => in_array($v['statut'], ['demandee', 'acceptee', 'realisee'], true));

$espace = [
    'titre'      => 'Bienvenue, ' . $u['prenom'],
    'sous_titre' => 'Compte client créé le ' . date_fr($u['cree_le']),
    'actions'    => '<a href="' . e(lien('catalogue')) . '" class="btn btn-primary"><span class="material-symbols-outlined">travel_explore</span>Trouver un bien</a>',
];
?>

<div class="container espace-corps">
  <div class="kpis">
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Réservations actives</span><span class="icone-carre sm"><span class="material-symbols-outlined">event_available</span></span></div><div class="kpi-valeur"><?= count($actives) ?></div></div>
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Visites vidéo en cours</span><span class="icone-carre sm"><span class="material-symbols-outlined">videocam</span></span></div><div class="kpi-valeur"><?= count($visitesEnCours) ?></div></div>
    <div class="kpi sombre"><div class="kpi-haut"><span class="kpi-libelle">Montant sous séquestre</span><span class="icone-carre sm"><span class="material-symbols-outlined">lock</span></span></div><div class="kpi-valeur"><?= fcfa($sequestre) ?> <small>FCFA</small></div><span class="kpi-tendance">Bloqué jusqu'à la remise des clés</span></div>
  </div>

  <div class="tdb-grille">
    <div class="pile">
      <!-- Réservations -->
      <section class="card">
        <div class="card-entete"><h2><span class="material-symbols-outlined">receipt_long</span>Mes réservations</h2></div>
        <?php if ($reservations): ?>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>Référence</th><th>Bien</th><th data-tri="nombre">Montant</th><th>Statut</th><th data-tri="date">Date</th><th><span class="sr-only">Actions</span></th></tr></thead>
              <tbody>
                <?php foreach ($reservations as $r): ?>
                  <?php [$libS, $classeS, $iconeS] = STATUTS_RESERVATION[$r['statut']]; ?>
                  <tr>
                    <td class="nowrap mono texte-xs gras"><?= e(reference_sequestre($r)) ?></td>
                    <td><div class="cellule-bien"><?= image_bien(url_media('biens', $r['photo_chemin']), '') ?><div><a class="gras texte-sm" href="<?= e(lien('fiche_bien', ['id' => $r['bien_id']])) ?>"><?= e($r['titre']) ?></a><div class="texte-xs texte-doux"><?= e($r['code_zaka'] . ' · ' . $r['quartier']) ?></div></div></div></td>
                    <td class="nowrap gras" data-valeur="<?= (int) $r['montant_xof'] ?>"><?= fcfa($r['montant_xof']) ?> FCFA</td>
                    <td><span class="badge <?= $classeS ?>"><span class="material-symbols-outlined"><?= $iconeS ?></span><?= e($libS) ?></span></td>
                    <td class="nowrap" data-valeur="<?= e($r['creee_le']) ?>"><?= e(date_fr($r['creee_le'])) ?></td>
                    <td>
                      <div class="actions">
                        <?php if ($r['statut'] === 'en_attente_paiement'): ?>
                          <a href="<?= e(lien('client_reservation', ['id' => $r['bien_id'], 'reservation' => $r['id']])) ?>" class="btn btn-vert btn-xs">Finaliser le paiement</a>
                          <form method="post" action="index.php" data-confirmer="Annuler cette réservation ?"><?= csrf_champ() ?><input type="hidden" name="action" value="reservation_annuler"><input type="hidden" name="reservation_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-light btn-xs">Annuler</button></form>
                        <?php elseif ($r['statut'] === 'sequestre'): ?>
                          <a href="<?= e(lien('client_recu', ['id' => $r['id']])) ?>" class="btn btn-light btn-xs">Attestation</a>
                          <button type="button" class="btn btn-primary btn-xs" data-modale-ouvrir="modale-cles" data-contexte="<?= e($r['titre']) ?>" data-champs='<?= e(json_encode(['reservation_id' => (string) $r['id']])) ?>'>Clés reçues</button>
                        <?php else: ?>
                          <a href="<?= e(lien('client_recu', ['id' => $r['id']])) ?>" class="btn btn-light btn-xs">Reçu</a>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="card-corps"><?= etat_vide('receipt_long', 'Aucune réservation', 'Demandez d’abord une visite vidéo depuis la fiche d’un bien, puis réservez sous séquestre.', '<a class="btn btn-vert btn-sm" href="' . e(lien('catalogue')) . '">Parcourir le catalogue</a>') ?></div>
        <?php endif; ?>
      </section>

      <!-- Visites vidéo -->
      <section class="card">
        <div class="card-entete">
          <h2><span class="material-symbols-outlined">videocam</span>Mes visites vidéo</h2>
          <span class="badge badge-alerte"><span class="material-symbols-outlined">timer</span>Validation sous 72 h</span>
        </div>
        <?php if ($visites): ?>
          <ul class="visites">
            <?php foreach ($visites as $v): ?>
              <?php [$libV, $classeV] = STATUTS_VISITE[$v['statut']]; $reste = $v['statut'] === 'realisee' ? heures_restantes_validation($v['realisee_le']) : null; ?>
              <li class="visite">
                <div class="media visite-media"><?= image_bien(url_media('biens', $v['photo_chemin']), '') ?></div>
                <div class="flex-1">
                  <div class="flex flex-wrap items-center gap-sm"><span class="gras texte-sm"><?= e($v['titre']) ?></span><span class="badge <?= $classeV ?>"><?= e($libV) ?></span></div>
                  <p class="texte-xs texte-doux mt-xs"><?= e($v['code_zaka']) ?> · Souhaitée le <?= e(date_fr($v['date_souhaitee'])) ?><?= $v['agent_prenom'] ? ' · Agent : ' . e($v['agent_prenom'] . ' ' . mb_substr($v['agent_nom'], 0, 1) . '.') : '' ?></p>
                  <?php if ($reste !== null): ?>
                    <div class="visite-delai"><div class="jauge score-moyen"><span style="width: <?= (int) round((72 - $reste) / 72 * 100) ?>%"></span></div><span class="texte-xs texte-alerte gras"><?= $reste ?> h restantes</span></div>
                  <?php endif; ?>
                </div>
                <?php if ($v['statut'] === 'validee'): ?>
                  <div class="flex gap-xs flex-wrap">
                    <button type="button" class="btn btn-light btn-sm" data-modale-ouvrir="modale-video-<?= (int) $v['id'] ?>"><span class="material-symbols-outlined">play_arrow</span>Regarder</button>
                    <a href="<?= e(lien('client_reservation', ['id' => $v['bien_id']])) ?>" class="btn btn-vert btn-sm">Réserver</a>
                  </div>
                <?php elseif (in_array($v['statut'], ['demandee', 'acceptee'], true)): ?>
                  <form method="post" action="index.php" data-confirmer="Annuler cette demande de visite ?"><?= csrf_champ() ?><input type="hidden" name="action" value="visite_annuler"><input type="hidden" name="visite_id" value="<?= (int) $v['id'] ?>"><button class="btn btn-light btn-sm">Annuler</button></form>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="card-corps"><?= etat_vide('videocam', 'Aucune visite vidéo', 'Sur la fiche d’un bien, cliquez sur « Demander une visite vidéo ».') ?></div>
        <?php endif; ?>
      </section>
    </div>

    <aside class="pile">
      <div class="alerte alerte-sequestre">
        <span class="material-symbols-outlined">gpp_good</span>
        <div><strong>Vos fonds sont protégés</strong>Le premier loyer n'est versé au propriétaire qu'après votre confirmation de remise des clés. La caution reste bloquée jusqu'à la sortie.</div>
      </div>
      <section class="card card-pad">
        <h2 class="titre-sm mb-sm">Mon compte</h2>
        <dl class="liste-cles">
          <div><dt>Nom</dt><dd><?= e($u['prenom'] . ' ' . $u['nom']) ?></dd></div>
          <div><dt>Téléphone</dt><dd><?= e($u['telephone']) ?></dd></div>
          <div><dt>E-mail</dt><dd><?= e($u['email'] ?? '—') ?></dd></div>
          <div><dt>Ville</dt><dd><?= e($u['ville']) ?></dd></div>
        </dl>
      </section>
    </aside>
  </div>
</div>

<!-- Confirmation de remise des clés -->
<div class="modale" id="modale-cles" role="dialog" aria-modal="true" aria-labelledby="titre-cles" aria-hidden="true">
  <form class="modale-boite" method="post" action="index.php">
    <?= csrf_champ() ?>
    <input type="hidden" name="action" value="cles_confirmer">
    <input type="hidden" name="reservation_id" value="">
    <div class="modale-entete">
      <h2 id="titre-cles">Confirmer la remise des clés</h2>
      <button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="modale-corps">
      <p class="mb-md">Bien : <strong data-contexte-cible>—</strong></p>
      <div class="alerte alerte-alerte"><span class="material-symbols-outlined">warning</span><div><strong>Action irréversible</strong>Ne confirmez qu’après avoir reçu les clés et vérifié le logement. Le loyer sera alors reversé au propriétaire.</div></div>
    </div>
    <div class="modale-pied">
      <button type="button" class="btn btn-light" data-modale-fermer>Pas encore</button>
      <button type="submit" class="btn btn-vert"><span class="material-symbols-outlined">key</span>J’ai reçu les clés</button>
    </div>
  </form>
</div>

<?php foreach ($visites as $v): ?>
  <?php if ($v['statut'] === 'validee' && $v['video_chemin']): ?>
    <div class="modale" id="modale-video-<?= (int) $v['id'] ?>" role="dialog" aria-modal="true" aria-hidden="true">
      <div class="modale-boite" style="max-width:760px">
        <div class="modale-entete"><h2><?= e($v['titre']) ?></h2><button type="button" class="modale-fermer" data-modale-fermer aria-label="Fermer"><span class="material-symbols-outlined">close</span></button></div>
        <div class="modale-corps">
          <video class="lecteur" controls preload="metadata" src="<?= e(url_media('videos', $v['video_chemin'])) ?>"></video>
          <p class="texte-xs texte-doux mt-sm flex items-center gap-xs"><span class="material-symbols-outlined icone-sm texte-succes">my_location</span>Filmée le <?= e(date_fr($v['realisee_le'], true)) ?> sur place (position contrôlée par GPS)</p>
          <?php if ($v['commentaire_agent']): ?><p class="texte-sm mt-sm"><strong>Commentaire de l’agent :</strong> <?= e($v['commentaire_agent']) ?></p><?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>
