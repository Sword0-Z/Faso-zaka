<?php
declare(strict_types=1);

/**
 * FasoZaka — E09 : Attestation de séquestre (document imprimable)
 * app/Views/client/recu.php
 *
 * Paramètre GET : id (réservation). Seul le client concerné peut l'afficher.
 * Le bouton « Imprimer / PDF » utilise l'impression du navigateur (« Enregistrer en PDF »).
 */

$u = utilisateur();
$r = reservation_par_id(entree_entier('id', 'get') ?? 0);
if (!$r || (int) $r['client_id'] !== (int) $u['id']) {
    page_introuvable();
}
$paiement = ligne("SELECT * FROM paiements WHERE reservation_id = ? ORDER BY (statut IN ('reussi','rembourse')) DESC, id DESC LIMIT 1", [$r['id']]);
$reference = reference_sequestre($r);
$estVente = $r['operation'] === 'vente';
$m = montants_reservation(['operation' => $r['operation'], 'prix_xof' => (int) $r['prix_xof'], 'caution_xof' => (int) $r['caution_xof']]);
[$libStatut, $classeStatut] = STATUTS_RESERVATION[$r['statut']];
$titre = 'Attestation ' . $reference . ' — FasoZaka';

$espace = [
    'titre'      => 'Attestation de séquestre',
    'sous_titre' => 'Document officiel à conserver · Référence ' . $reference,
    'actions'    => '<button type="button" class="btn btn-primary" onclick="window.print()"><span class="material-symbols-outlined">print</span>Imprimer / PDF</button>',
];
?>

<div class="container espace-corps">
  <div class="recu-grille">
    <article class="recu" aria-label="Attestation <?= e($reference) ?>">
      <header class="recu-entete">
        <div class="zk-marque">
          <span class="zk-logo"><span class="material-symbols-outlined">roofing</span></span>
          <span class="zk-marque-texte"><span class="zk-marque-nom">FasoZaka</span><span class="zk-marque-sous">Cadastre &amp; Habitat BF</span></span>
        </div>
        <div class="recu-ref">
          <span class="texte-xs texte-doux">Référence</span>
          <strong class="mono"><?= e($reference) ?></strong>
          <span class="texte-xs texte-doux">Émise le <?= e(date_fr($r['creee_le'], true)) ?></span>
        </div>
      </header>

      <div class="recu-titre">
        <p class="surtitre">Burkina Faso · Unité – Progrès – Justice</p>
        <h2 class="titre-lg">Attestation de consignation sous séquestre</h2>
      </div>

      <div class="recu-statut statut-<?= e($r['statut']) ?>">
        <span class="material-symbols-outlined"><?= e(STATUTS_RESERVATION[$r['statut']][2]) ?></span>
        <div><strong><?= e($libStatut) ?></strong>
          <span><?= match ($r['statut']) {
              'sequestre' => 'Aucun décaissement possible sans l’événement déclencheur prévu.',
              'finalisee' => 'Remise des clés confirmée le ' . e(date_fr($r['finalisee_le'], true)) . '.',
              'remboursee' => 'Fonds restitués au déposant le ' . e(date_fr($r['finalisee_le'], true)) . '.',
              default => 'Paiement non confirmé : ce document n’a pas valeur d’attestation.',
          } ?></span>
        </div>
      </div>

      <div class="recu-colonnes">
        <section>
          <h3 class="recu-rubrique">Déposant</h3>
          <dl class="liste-cles">
            <div><dt>Nom</dt><dd><?= e($r['client_prenom'] . ' ' . $r['client_nom']) ?></dd></div>
            <div><dt>Téléphone</dt><dd><?= e($r['client_telephone']) ?></dd></div>
            <div><dt>Date d’entrée souhaitée</dt><dd><?= e(date_fr($r['date_entree_souhaitee'])) ?></dd></div>
          </dl>
        </section>
        <section>
          <h3 class="recu-rubrique">Bien concerné</h3>
          <dl class="liste-cles">
            <div><dt>Code Zaka</dt><dd class="mono"><?= e($r['code_zaka']) ?></dd></div>
            <div><dt>Désignation</dt><dd><?= e($r['titre']) ?></dd></div>
            <div><dt>Localisation</dt><dd><?= e($r['quartier'] . ', ' . $r['ville']) ?></dd></div>
          </dl>
        </section>
      </div>

      <section>
        <h3 class="recu-rubrique">Détail des montants</h3>
        <div class="table-wrap">
          <table class="table recu-table">
            <thead><tr><th>Nature</th><th>Règle de libération</th><th style="text-align:right">Montant</th></tr></thead>
            <tbody>
              <tr>
                <td><span class="badge badge-info"><span class="material-symbols-outlined">lock</span><?= $estVente ? 'Acompte' : 'Caution' ?></span></td>
                <td class="texte-sm"><?= $estVente ? 'Libéré à la signature de l’acte notarié' : 'Restituée après l’état des lieux de sortie' ?></td>
                <td class="gras nowrap" style="text-align:right"><?= fcfa($m['bloque']) ?> FCFA</td>
              </tr>
              <?php if (!$estVente): ?>
                <tr>
                  <td><span class="badge badge-succes"><span class="material-symbols-outlined">key</span>Premier loyer</span></td>
                  <td class="texte-sm">Versé au propriétaire à la remise des clés</td>
                  <td class="gras nowrap" style="text-align:right"><?= fcfa($m['transfere']) ?> FCFA</td>
                </tr>
              <?php endif; ?>
            </tbody>
            <tfoot><tr><td colspan="2" class="gras">Total consigné</td><td class="recu-total nowrap"><?= fcfa($r['montant_xof']) ?> FCFA</td></tr></tfoot>
          </table>
        </div>
      </section>

      <?php if ($paiement): ?>
        <section>
          <h3 class="recu-rubrique">Paiement</h3>
          <dl class="liste-cles">
            <div><dt>Opérateur</dt><dd><?= e(OPERATEURS[$paiement['operateur']] ?? $paiement['operateur']) ?></dd></div>
            <div><dt>Numéro payeur</dt><dd><?= e($paiement['numero_payeur']) ?></dd></div>
            <div><dt>Référence de transaction</dt><dd class="mono"><?= e($paiement['reference']) ?></dd></div>
            <div><dt>Date</dt><dd><?= e(date_fr($paiement['cree_le'], true)) ?></dd></div>
            <div><dt>Statut</dt><dd><span class="badge <?= STATUTS_PAIEMENT[$paiement['statut']][1] ?>"><?= e(STATUTS_PAIEMENT[$paiement['statut']][0]) ?></span></dd></div>
          </dl>
        </section>
      <?php endif; ?>

      <footer class="recu-pied">
        <div class="recu-sceau"><span class="material-symbols-outlined">verified</span>FasoZaka</div>
        <p class="texte-xs texte-doux">Ce document atteste la consignation des fonds ci-dessus sur le compte séquestre FasoZaka. Chaque opération est inscrite au journal d'audit immuable (SEC-01). Document généré électroniquement le <?= date('d/m/Y à H:i') ?>.</p>
      </footer>
    </article>

    <aside class="pile non-imprimable">
      <a href="<?= e(lien('client_dashboard')) ?>" class="btn btn-vert btn-full"><span class="material-symbols-outlined">dashboard</span>Retour à mon espace</a>
      <div class="alerte alerte-info"><span class="material-symbols-outlined">picture_as_pdf</span><div>Pour obtenir un PDF, cliquez sur « Imprimer / PDF » puis choisissez « Enregistrer au format PDF ».</div></div>
    </aside>
  </div>
</div>
