<?php
declare(strict_types=1);

/**
 * FasoZaka — E15 : Journal d'audit immuable & leads
 * app/Views/admin/audit-leads.php
 *
 * Filtres côté serveur (GET) sur le journal ; export CSV réel via ?export=journal|leads.
 */

$onglet = entree('onglet', 'get') === 'leads' ? 'leads' : 'journal';
$f = [
    'action' => mb_substr(entree('action_type', 'get'), 0, 100),
    'role'   => entree_choix('role', ['client', 'proprietaire', 'agent', 'admin', 'systeme'], 'get') ?? '',
    'du'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', entree('du', 'get')) ? entree('du', 'get') : '',
    'au'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', entree('au', 'get')) ? entree('au', 'get') : '',
    'q'      => mb_substr(entree('q', 'get'), 0, 100),
];

$conditions = [];
$params = [];
if ($f['action'] !== '') { $conditions[] = 'j.action = ?'; $params[] = $f['action']; }
if ($f['role'] === 'systeme') { $conditions[] = 'j.utilisateur_id IS NULL'; }
elseif ($f['role'] !== '') { $conditions[] = 'u.role = ?'; $params[] = $f['role']; }
if ($f['du'] !== '') { $conditions[] = 'j.cree_le >= ?'; $params[] = $f['du'] . ' 00:00:00'; }
if ($f['au'] !== '') { $conditions[] = 'j.cree_le <= ?'; $params[] = $f['au'] . ' 23:59:59'; }
if ($f['q'] !== '') {
    $conditions[] = '(j.details LIKE ? OR j.adresse_ip LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
    array_push($params, ...array_fill(0, 5, '%' . $f['q'] . '%'));
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$sqlJournal = 'SELECT j.*, u.prenom, u.nom, u.role FROM journal_actions j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id' . $where . ' ORDER BY j.id DESC';
$sqlLeads = 'SELECT l.*, b.code_zaka, (SELECT COUNT(*) FROM relances r WHERE r.lead_id = l.id) AS nb_relances FROM leads l LEFT JOIN biens b ON b.id = l.dernier_bien_id ORDER BY l.cree_le DESC';

// Export CSV (séparateur ; pour Excel en français)
$export = entree('export', 'get');
if (in_array($export, ['journal', 'leads'], true)) {
    $donnees = $export === 'journal' ? lignes($sqlJournal . ' LIMIT 50000', $params) : lignes($sqlLeads);
    journaliser('export_' . $export, $export === 'journal' ? 'journal_actions' : 'leads', null, count($donnees) . ' ligne(s) exportée(s)');
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="fasozaka-' . $export . '-' . date('Ymd-His') . '.csv"');
    $sortie = fopen('php://output', 'wb');
    fwrite($sortie, "\xEF\xBB\xBF");
    $entetes = $export === 'journal'
        ? ['id', 'horodatage', 'action', 'objet', 'objet_id', 'utilisateur', 'role', 'adresse_ip', 'details']
        : ['id', 'email', 'source', 'statut', 'bien', 'relances', 'cree_le', 'derniere_relance_le'];
    fputcsv($sortie, $entetes, ';', '"', '');
    foreach ($donnees as $d) {
        fputcsv($sortie, $export === 'journal'
            ? [$d['id'], $d['cree_le'], $d['action'], $d['objet'], $d['objet_id'], trim(($d['prenom'] ?? 'Système') . ' ' . ($d['nom'] ?? '')), $d['role'] ?? 'systeme', $d['adresse_ip'], $d['details']]
            : [$d['id'], $d['email'], $d['source'], $d['statut'], $d['code_zaka'], $d['nb_relances'], $d['cree_le'], $d['derniere_relance_le']], ';', '"', '');
    }
    fclose($sortie);
    exit;
}

$journal = lignes($sqlJournal . ' LIMIT 200', $params);
$totalJournal = (int) valeur('SELECT COUNT(*) FROM journal_actions');
$typesActions = array_column(lignes('SELECT DISTINCT action FROM journal_actions ORDER BY action'), 'action');
$leads = lignes($sqlLeads);
$statsLeads = array_count_values(array_column($leads, 'statut'));
$lienExport = static fn (string $type): string => lien(config('ADMIN_CHEMIN'), array_filter(['vue' => 'journal', 'export' => $type, 'action_type' => $f['action'], 'role' => $f['role'], 'du' => $f['du'], 'au' => $f['au'], 'q' => $f['q']]));

$espace = ['titre' => "Journal d'audit & leads", 'sous_titre' => 'Traçabilité SEC-01 : les entrées du journal ne peuvent être ni modifiées ni supprimées'];
?>

<div class="container espace-corps">
  <div class="alerte alerte-sequestre mb-lg"><span class="material-symbols-outlined">lock</span><div><strong>Journal immuable</strong>Toute tentative de modification ou de suppression est rejetée par la base (triggers <code>trg_journal_no_update</code> et <code>trg_journal_no_delete</code>).</div></div>

  <div class="card" data-onglets>
    <div class="onglets" role="tablist" style="padding:0 1rem">
      <button type="button" class="onglet <?= $onglet === 'journal' ? 'active' : '' ?>" data-panneau="#p-journal"><span class="material-symbols-outlined">history</span>Journal <span class="badge badge-neutre"><?= fcfa($totalJournal) ?></span></button>
      <button type="button" class="onglet <?= $onglet === 'leads' ? 'active' : '' ?>" data-panneau="#p-leads"><span class="material-symbols-outlined">contact_mail</span>Leads <span class="badge badge-info"><?= count($leads) ?></span></button>
    </div>

    <div class="panneau <?= $onglet === 'journal' ? 'active' : '' ?>" id="p-journal">
      <form class="barre-outils" method="get" action="index.php">
        <input type="hidden" name="page" value="<?= e(config('ADMIN_CHEMIN')) ?>"><input type="hidden" name="vue" value="journal">
        <div class="champ-icone"><span class="material-symbols-outlined">search</span><input type="search" name="q" class="form-control" value="<?= e($f['q']) ?>" placeholder="Utilisateur, IP, détail…" aria-label="Rechercher"></div>
        <select name="action_type" class="form-select" aria-label="Action"><option value="">Toutes les actions</option><?php foreach ($typesActions as $t): ?><option <?= $f['action'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
        <select name="role" class="form-select" aria-label="Profil"><option value="">Tous les profils</option><?php foreach (['admin', 'agent', 'proprietaire', 'client', 'systeme'] as $r): ?><option value="<?= $r ?>" <?= $f['role'] === $r ? 'selected' : '' ?>><?= e($r === 'systeme' ? 'Système / anonyme' : libelle_role($r)) ?></option><?php endforeach; ?></select>
        <div class="flex items-center gap-xs"><input type="date" name="du" class="form-control" value="<?= e($f['du']) ?>" aria-label="Du"><span class="texte-doux">→</span><input type="date" name="au" class="form-control" value="<?= e($f['au']) ?>" aria-label="Au"></div>
        <button class="btn btn-vert btn-sm">Filtrer</button>
        <a class="btn btn-light btn-sm" href="<?= e($lienExport('journal')) ?>"><span class="material-symbols-outlined">download</span>CSV</a>
      </form>
      <?php if ($journal): ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Horodatage (UTC)</th><th>Action</th><th>Utilisateur</th><th>Adresse IP</th><th>Objet</th><th>Détails</th></tr></thead>
            <tbody>
              <?php foreach ($journal as $j): ?>
                <tr>
                  <td class="nowrap mono texte-xs"><?= e(date('d/m/Y H:i:s', strtotime($j['cree_le']))) ?></td>
                  <td><span class="badge <?= preg_match('/sec01|verrouille|hors_zone|refusee|invalide|suspendu|rejete/', $j['action']) ? 'badge-danger' : (preg_match('/paiement|sequestre|cles/', $j['action']) ? 'badge-menthe' : 'badge-neutre') ?>"><?= e($j['action']) ?></span></td>
                  <td class="nowrap texte-sm"><?= $j['prenom'] ? e($j['prenom'] . ' ' . $j['nom']) . '<br><span class="texte-xs texte-doux">' . e(libelle_role($j['role'])) . '</span>' : '<span class="texte-doux">Système / anonyme</span>' ?></td>
                  <td class="nowrap mono texte-xs"><?= e($j['adresse_ip']) ?></td>
                  <td class="nowrap mono texte-xs"><?= e($j['objet'] . ($j['objet_id'] ? ' #' . $j['objet_id'] : '')) ?></td>
                  <td class="texte-sm" style="min-width:260px"><?= e((string) $j['details']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="card-corps texte-xs texte-doux"><?= count($journal) ?> entrée(s) affichée(s) (200 au maximum) — utilisez l’export CSV pour l’intégralité.</p>
      <?php else: ?>
        <div class="card-corps"><?= etat_vide('history', 'Aucune entrée pour ces filtres') ?></div>
      <?php endif; ?>
    </div>

    <div class="panneau <?= $onglet === 'leads' ? 'active' : '' ?>" id="p-leads">
      <div class="kpis leads-kpis">
        <div class="kpi"><span class="kpi-libelle">Nouveaux</span><div class="kpi-valeur"><?= $statsLeads['nouveau'] ?? 0 ?></div></div>
        <div class="kpi"><span class="kpi-libelle">Relancés</span><div class="kpi-valeur"><?= $statsLeads['relance'] ?? 0 ?></div></div>
        <div class="kpi"><span class="kpi-libelle">Intéressés</span><div class="kpi-valeur"><?= $statsLeads['interesse'] ?? 0 ?></div></div>
        <div class="kpi"><span class="kpi-libelle">Désabonnés</span><div class="kpi-valeur"><?= $statsLeads['desabonne'] ?? 0 ?></div></div>
      </div>
      <?php if ($leads): ?>
        <div class="barre-outils">
          <select class="form-select" data-filtre-table="#corps-leads" data-colonne="statut" aria-label="Statut"><option value="">Tous les statuts</option><?php foreach (STATUTS_LEAD as $cle => [$lib]): ?><option value="<?= $cle ?>"><?= e($lib) ?></option><?php endforeach; ?></select>
          <div class="champ-icone"><span class="material-symbols-outlined">search</span><input type="search" class="form-control" placeholder="E-mail…" data-recherche-table="#corps-leads" aria-label="Rechercher"></div>
          <a class="btn btn-light btn-sm" href="<?= e($lienExport('leads')) ?>"><span class="material-symbols-outlined">download</span>CSV</a>
        </div>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Contact</th><th>Source</th><th>Bien</th><th>Statut</th><th data-tri="date">Reçu le</th><th>Relances</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody id="corps-leads">
              <?php foreach ($leads as $l): ?>
                <tr data-statut="<?= e($l['statut']) ?>">
                  <td class="nowrap texte-sm gras"><?= e($l['email']) ?></td>
                  <td class="nowrap texte-sm"><span class="flex items-center gap-xs"><span class="material-symbols-outlined icone-sm texte-doux"><?= SOURCES_LEAD[$l['source']][1] ?></span><?= e(SOURCES_LEAD[$l['source']][0]) ?></span></td>
                  <td class="mono texte-xs"><?= e($l['code_zaka'] ?? '—') ?></td>
                  <td><span class="badge <?= STATUTS_LEAD[$l['statut']][1] ?>"><?= e(STATUTS_LEAD[$l['statut']][0]) ?></span></td>
                  <td class="nowrap texte-sm" data-valeur="<?= e($l['cree_le']) ?>"><?= e(date_fr($l['cree_le'], true)) ?></td>
                  <td class="texte-sm"><?= (int) $l['nb_relances'] ?><?= $l['derniere_relance_le'] ? '<br><span class="texte-xs texte-doux">' . e(date_fr($l['derniere_relance_le'])) . '</span>' : '' ?></td>
                  <td>
                    <div class="actions">
                      <?php if (in_array($l['statut'], ['nouveau', 'relance', 'interesse'], true)): ?>
                        <form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="lead_relancer"><input type="hidden" name="lead_id" value="<?= (int) $l['id'] ?>"><button class="btn btn-light btn-xs"><span class="material-symbols-outlined">send</span>Relancer</button></form>
                      <?php endif; ?>
                      <form method="post" action="index.php" class="flex gap-xs"><?= csrf_champ() ?><input type="hidden" name="action" value="lead_statut"><input type="hidden" name="lead_id" value="<?= (int) $l['id'] ?>">
                        <select name="statut" class="form-select" style="min-height:30px;font-size:.76rem;width:auto" aria-label="Changer le statut"><option value="interesse">Intéressé</option><option value="non_interesse">Non intéressé</option><option value="desabonne">Désabonné</option></select>
                        <button class="btn btn-ghost btn-xs">OK</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="card-corps"><?= etat_vide('contact_mail', 'Aucun lead', 'Les inscriptions aux alertes (accueil, actualités, fiches) apparaîtront ici.') ?></div>
      <?php endif; ?>
    </div>
  </div>
</div>
