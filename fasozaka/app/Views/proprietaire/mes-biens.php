<?php
declare(strict_types=1);

/**
 * FasoZaka — E12 : Gestion des biens du propriétaire
 * app/Views/proprietaire/mes-biens.php
 */

$u = utilisateur();
$mesBiens = biens_proprietaire((int) $u['id']);
$compte = array_count_values(array_column($mesBiens, 'statut'));

// Dernier motif de rejet par bien (journal de modération)
$rejets = [];
foreach (lignes("SELECT objet_id, details FROM journal_actions WHERE action = 'bien_rejete' AND objet = 'biens'
                 AND objet_id IN (SELECT id FROM biens WHERE proprietaire_id = ?) ORDER BY id", [$u['id']]) as $j) {
    $rejets[(int) $j['objet_id']] = preg_replace('/^ZK-[A-Z]+-\d+ — /', '', (string) $j['details']);
}

// Suivi des loyers et ventes : réservations sur les biens du propriétaire
$transactions = lignes("SELECT r.*, b.titre, b.code_zaka, b.operation, b.prix_xof, b.caution_xof, c.prenom, c.nom
    FROM reservations r JOIN biens b ON b.id = r.bien_id JOIN utilisateurs c ON c.id = r.client_id
    WHERE b.proprietaire_id = ? AND r.statut IN ('sequestre','finalisee','remboursee') ORDER BY r.creee_le DESC", [$u['id']]);
$verse = 0;
$enSequestre = 0;
foreach ($transactions as $t) {
    $m = montants_reservation(['operation' => $t['operation'], 'prix_xof' => (int) $t['prix_xof'], 'caution_xof' => (int) $t['caution_xof']]);
    if ($t['statut'] === 'finalisee') {
        $verse += $t['operation'] === 'location' ? $m['transfere'] : $m['total'];
    } elseif ($t['statut'] === 'sequestre') {
        $enSequestre += $t['montant_xof'];
    }
}
$vues = array_sum(array_column($mesBiens, 'vues'));

$espace = [
    'titre'      => $u['prenom'] . ' ' . $u['nom'],
    'sous_titre' => count($mesBiens) . ' bien(s) enregistré(s) · ' . ($compte['publie'] ?? 0) . ' publié(s)',
    'actions'    => '<a href="' . e(lien('proprietaire_formulaire')) . '" class="btn btn-primary"><span class="material-symbols-outlined">add_home</span>Déposer un nouveau bien</a>',
];
?>

<div class="container espace-corps">
  <div class="kpis">
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Biens publiés</span><span class="icone-carre sm"><span class="material-symbols-outlined">public</span></span></div><div class="kpi-valeur"><?= $compte['publie'] ?? 0 ?></div><span class="kpi-tendance"><?= $compte['en_attente'] ?? 0 ?> en attente d’audit</span></div>
    <div class="kpi sombre"><div class="kpi-haut"><span class="kpi-libelle">Montants reversés</span><span class="icone-carre sm"><span class="material-symbols-outlined">payments</span></span></div><div class="kpi-valeur"><?= fcfa($verse) ?> <small>FCFA</small></div><span class="kpi-tendance"><?= fcfa($enSequestre) ?> FCFA encore sous séquestre</span></div>
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Biens réservés ou conclus</span><span class="icone-carre sm"><span class="material-symbols-outlined">key</span></span></div><div class="kpi-valeur"><?= ($compte['reserve'] ?? 0) + ($compte['conclu'] ?? 0) ?></div></div>
    <div class="kpi"><div class="kpi-haut"><span class="kpi-libelle">Consultations</span><span class="icone-carre sm"><span class="material-symbols-outlined">visibility</span></span></div><div class="kpi-valeur"><?= fcfa($vues) ?></div><span class="kpi-tendance">Visiteurs uniques par jour</span></div>
  </div>

  <section class="mb-lg">
    <div class="flex flex-wrap items-center justify-between gap-sm mb-md">
      <h2 class="titre-md">Mes biens</h2>
      <?php if ($mesBiens): ?>
        <div class="puces" data-filtre-liste="#grille-biens" role="toolbar" aria-label="Filtrer par statut">
          <button type="button" class="puce active" data-filtre="tous">Tous (<?= count($mesBiens) ?>)</button>
          <?php foreach (['publie', 'en_attente', 'brouillon', 'reserve', 'conclu', 'archive'] as $s): ?>
            <?php if (!empty($compte[$s])): ?><button type="button" class="puce" data-filtre="<?= $s ?>"><?= e(libelle_statut($s)) ?> (<?= $compte[$s] ?>)</button><?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="grille grille-3" id="grille-biens">
      <?php foreach ($mesBiens as $b): ?>
        <?php $estVente = $b['operation'] === 'vente'; $modifiable = !in_array($b['statut'], ['reserve', 'conclu'], true); ?>
        <article class="bien-card bien-proprio statut-carte-<?= e($b['statut']) ?>" data-type="<?= e($b['statut']) ?>">
          <div class="media">
            <?= image_bien($b['photo'], $b['titre']) ?>
            <span class="bien-card-badges">
              <span class="badge statut-<?= e($b['statut']) ?>"><?= e(libelle_statut($b['statut'])) ?></span>
              <?php if ($b['score_confiance'] > 0): ?><span class="score plein <?= classe_score($b['score_confiance']) ?>"><span class="material-symbols-outlined">verified</span><?= $b['score_confiance'] ?>/100</span><?php endif; ?>
            </span>
          </div>
          <div class="bien-card-corps">
            <div class="bien-card-meta">
              <span class="code-zaka"><?= e($b['code_zaka']) ?></span>
              <span class="texte-xs texte-doux flex items-center gap-xs"><span class="material-symbols-outlined icone-sm">photo_library</span><?= (int) $b['nb_photos'] ?> · <span class="material-symbols-outlined icone-sm">visibility</span><?= (int) $b['vues'] ?></span>
            </div>
            <h3 class="bien-card-titre"><?= e($b['titre']) ?></h3>
            <p class="bien-card-lieu"><span class="material-symbols-outlined">location_on</span><?= e($b['quartier'] . ', ' . $b['ville']) ?></p>
            <?php if ($b['statut'] === 'en_attente'): ?>
              <div class="alerte alerte-alerte mb-sm texte-xs"><span class="material-symbols-outlined">schedule</span><div>Un agent va vérifier votre bien sur place, puis la modération statuera.</div></div>
            <?php elseif ($b['statut'] === 'brouillon' && isset($rejets[$b['id']])): ?>
              <div class="alerte alerte-danger mb-sm texte-xs"><span class="material-symbols-outlined">report</span><div><strong>Annonce refusée</strong><?= e($rejets[$b['id']]) ?></div></div>
            <?php elseif ($b['statut'] === 'brouillon'): ?>
              <div class="alerte alerte-info mb-sm texte-xs"><span class="material-symbols-outlined">edit_note</span><div>Brouillon : soumettez-le pour commander l’audit terrain.</div></div>
            <?php endif; ?>
            <div class="bien-card-pied"><div class="prix"><?= fcfa($b['prix_xof']) ?> <small><?= $estVente ? 'FCFA' : 'FCFA / mois' ?></small></div></div>
            <div class="bien-proprio-actions">
              <?php if ($modifiable): ?>
                <a href="<?= e(lien('proprietaire_formulaire', ['id' => $b['id']])) ?>" class="btn btn-light btn-xs"><span class="material-symbols-outlined">edit</span>Modifier</a>
              <?php endif; ?>
              <a href="<?= e(lien('fiche_bien', ['id' => $b['id']])) ?>" class="btn btn-light btn-xs"><span class="material-symbols-outlined">open_in_new</span><?= in_array($b['statut'], ['publie', 'reserve', 'conclu'], true) ? 'Voir la fiche' : 'Aperçu' ?></a>
              <?php if (in_array($b['statut'], ['brouillon', 'en_attente', 'publie'], true)): ?>
                <form method="post" action="index.php" data-confirmer="Archiver cette annonce ? Elle sera retirée du catalogue."><?= csrf_champ() ?><input type="hidden" name="action" value="bien_archiver"><input type="hidden" name="bien_id" value="<?= $b['id'] ?>"><button class="btn btn-light btn-xs"><span class="material-symbols-outlined">archive</span>Archiver</button></form>
              <?php elseif ($b['statut'] === 'archive'): ?>
                <form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="bien_republier"><input type="hidden" name="bien_id" value="<?= $b['id'] ?>"><button class="btn btn-light btn-xs"><span class="material-symbols-outlined">unarchive</span>Republier</button></form>
              <?php endif; ?>
              <?php if ($b['statut'] === 'brouillon'): ?>
                <form method="post" action="index.php" data-confirmer="Supprimer définitivement ce brouillon et ses photos ?"><?= csrf_champ() ?><input type="hidden" name="action" value="bien_supprimer"><input type="hidden" name="bien_id" value="<?= $b['id'] ?>"><button class="btn btn-ghost btn-xs texte-danger"><span class="material-symbols-outlined">delete</span>Supprimer</button></form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>

      <a href="<?= e(lien('proprietaire_formulaire')) ?>" class="bien-ajout">
        <span class="material-symbols-outlined">add_home</span>
        <strong>Déposer un nouveau bien</strong>
        <span class="texte-xs">Publication gratuite · Audit terrain avant publication</span>
      </a>
    </div>
  </section>

  <section class="card">
    <div class="card-entete"><h2><span class="material-symbols-outlined">account_balance_wallet</span>Suivi des loyers et ventes</h2></div>
    <?php if ($transactions): ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th data-tri="date">Date</th><th>Bien</th><th>Client</th><th data-tri="nombre" style="text-align:right">Montant pour vous</th><th>Statut</th></tr></thead>
          <tbody>
            <?php foreach ($transactions as $t): ?>
              <?php $m = montants_reservation(['operation' => $t['operation'], 'prix_xof' => (int) $t['prix_xof'], 'caution_xof' => (int) $t['caution_xof']]); $pourVous = $t['operation'] === 'location' ? $m['transfere'] : $m['total']; ?>
              <tr>
                <td class="nowrap" data-valeur="<?= e($t['creee_le']) ?>"><?= e(date_fr($t['creee_le'])) ?></td>
                <td><div class="gras texte-sm"><?= e($t['titre']) ?></div><div class="mono texte-xs texte-doux"><?= e($t['code_zaka']) ?></div></td>
                <td class="nowrap"><?= e($t['prenom'] . ' ' . mb_substr($t['nom'], 0, 1) . '.') ?></td>
                <td class="gras nowrap" style="text-align:right" data-valeur="<?= $pourVous ?>"><?= fcfa($pourVous) ?> FCFA</td>
                <td><span class="badge <?= ['sequestre' => 'badge-info', 'finalisee' => 'badge-succes', 'remboursee' => 'badge-neutre'][$t['statut']] ?>"><?= ['sequestre' => 'En séquestre', 'finalisee' => 'Versé', 'remboursee' => 'Remboursé au client'][$t['statut']] ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="card-corps"><?= etat_vide('payments', 'Aucune transaction pour le moment', 'Les loyers apparaissent ici dès qu’un client consigne les fonds sous séquestre.') ?></div>
    <?php endif; ?>
  </section>
</div>
