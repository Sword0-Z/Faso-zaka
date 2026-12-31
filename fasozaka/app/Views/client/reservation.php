<?php
declare(strict_types=1);

/**
 * FasoZaka — E08 : Consignation sous séquestre
 * app/Views/client/reservation.php
 *
 * Étape 1 (sans paramètre reservation) : montants, opérateur, numéro → action reservation_creer.
 * Étape 2 (?reservation=ID) : saisie du code de validation → action paiement_confirmer.
 */

$u = utilisateur();
$bien = bien_public(entree_entier('id', 'get') ?? 0);
if (!$bien) {
    page_introuvable();
}
$idReservation = entree_entier('reservation', 'get');
$reservation = $idReservation ? reservation_par_id($idReservation) : null;
if ($reservation && ((int) $reservation['client_id'] !== (int) $u['id'] || (int) $reservation['bien_id'] !== $bien['id'])) {
    page_introuvable();
}
if ($reservation && $reservation['statut'] !== 'en_attente_paiement') {
    rediriger(lien('client_recu', ['id' => $reservation['id']]));
}
$paiement = $reservation ? ligne("SELECT * FROM paiements WHERE reservation_id = ? AND statut = 'initie' ORDER BY id DESC LIMIT 1", [$reservation['id']]) : null;

$estVente = $bien['operation'] === 'vente';
$m = montants_reservation($bien);
$visite = visite_validee_disponible((int) $u['id'], $bien['id']);

$espace = [
    'titre'      => 'Consignation sous séquestre',
    'sous_titre' => $reservation ? 'Étape 2 sur 2 · Validez le paiement' : 'Étape 1 sur 2 · Vos fonds restent bloqués jusqu’à la remise effective des clés',
];
?>

<div class="container espace-corps">
  <ol class="etapes mb-lg" aria-label="Progression">
    <li class="etape <?= $reservation ? 'faite' : 'active' ?>"><span class="etape-num"><?= $reservation ? '<span class="material-symbols-outlined icone-sm">check</span>' : '1' ?></span>Montants et paiement</li>
    <li class="etape-trait" aria-hidden="true"></li>
    <li class="etape <?= $reservation ? 'active' : '' ?>"><span class="etape-num">2</span>Code de validation</li>
    <li class="etape-trait" aria-hidden="true"></li>
    <li class="etape"><span class="etape-num">3</span>Attestation</li>
  </ol>

  <?php if ($bien['statut'] !== 'publie' && !$reservation): ?>
    <?= etat_vide('lock', 'Ce bien n’est plus disponible', 'Il vient d’être réservé ou retiré du catalogue.', '<a class="btn btn-vert btn-sm" href="' . e(lien('catalogue')) . '">Voir d’autres biens</a>') ?>
  <?php else: ?>
  <div class="tdb-grille">
    <div class="pile">
      <section class="card card-pad resume-bien">
        <div class="media resume-bien-media"><?= image_bien($bien['photo'], $bien['titre']) ?></div>
        <div class="flex-1">
          <div class="flex flex-wrap items-center gap-sm mb-xs"><span class="code-zaka"><?= e($bien['code_zaka']) ?></span><span class="score plein <?= classe_score($bien['score_confiance']) ?>"><span class="material-symbols-outlined">verified</span><?= $bien['score_confiance'] ?>/100</span></div>
          <h2 class="titre-sm"><?= e($bien['titre']) ?></h2>
          <p class="bien-card-lieu mt-xs"><span class="material-symbols-outlined">location_on</span><?= e($bien['quartier'] . ', ' . $bien['ville']) ?></p>
          <div class="prix"><?= fcfa($bien['prix_xof']) ?> <small><?= $estVente ? 'FCFA' : 'FCFA / mois' ?></small></div>
        </div>
      </section>

      <section class="card card-pad">
        <h2 class="titre-md mb-xs">Détail des montants consignés</h2>
        <p class="texte-sm texte-doux mb-md">Les sommes sont versées sur le compte séquestre mais suivent des règles différentes.</p>
        <div class="montants">
          <div class="montant montant-bloque">
            <div class="montant-tete"><span class="icone-carre sombre sm"><span class="material-symbols-outlined">lock</span></span><div><strong><?= $estVente ? 'Acompte de réservation (10 %)' : 'Caution (dépôt de garantie)' ?></strong><span class="badge badge-info mt-xs">Remboursable</span></div></div>
            <div class="montant-valeur"><?= fcfa($m['bloque']) ?> <small>FCFA</small></div>
            <p class="texte-xs texte-doux"><?= $estVente ? 'Bloqué jusqu’à la signature de l’acte notarié.' : 'Reste bloquée pendant le bail ; restituée après l’état des lieux de sortie.' ?></p>
          </div>
          <?php if (!$estVente): ?>
            <div class="montant montant-transfere">
              <div class="montant-tete"><span class="icone-carre sm"><span class="material-symbols-outlined">key</span></span><div><strong>Premier loyer</strong><span class="badge badge-succes mt-xs">Versé à la remise des clés</span></div></div>
              <div class="montant-valeur"><?= fcfa($m['transfere']) ?> <small>FCFA</small></div>
              <p class="texte-xs texte-doux">Versé au propriétaire uniquement quand vous confirmez la remise des clés.</p>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <?php if (!$reservation): ?>
        <!-- ÉTAPE 1 -->
        <form class="card card-pad" method="post" action="index.php" data-valider id="form-sequestre">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="reservation_creer">
          <input type="hidden" name="bien_id" value="<?= $bien['id'] ?>">

          <h2 class="titre-md mb-md">Visite préalable</h2>
          <?php if ($visite): ?>
            <div class="alerte alerte-succes mb-md"><span class="material-symbols-outlined">verified</span><div><strong>Visite vidéo validée</strong>Elle sera rattachée à cette réservation.</div></div>
          <?php else: ?>
            <div class="alerte alerte-alerte mb-sm"><span class="material-symbols-outlined">videocam_off</span><div><strong>Aucune visite vidéo validée pour ce bien</strong>Vous pouvez <a class="gras" href="<?= e(lien('fiche_bien', ['id' => $bien['id']])) ?>">en demander une</a>, ou déclarer avoir visité le bien en personne.</div></div>
            <label class="form-group form-check">
              <input type="checkbox" name="visite_physique" value="1" required <?= ancien('visite_physique') ? 'checked' : '' ?>>
              <span>J’ai visité ce bien physiquement et je l’accepte en l’état.</span>
            </label>
            <?= erreur_champ('visite_physique') ?>
          <?php endif; ?>

          <div class="form-group">
            <label class="form-label" for="date-entree">Date d'entrée souhaitée <span class="requis">*</span></label>
            <input type="date" id="date-entree" name="date_entree_souhaitee" class="form-control<?= classe_erreur('date_entree_souhaitee') ?>" required min="<?= date('Y-m-d') ?>" value="<?= e(ancien('date_entree_souhaitee', date('Y-m-d', strtotime('+3 days')))) ?>">
            <?= erreur_champ('date_entree_souhaitee') ?>
          </div>

          <h2 class="titre-md mb-md mt-md">Moyen de paiement mobile</h2>
          <fieldset class="form-group">
            <legend class="sr-only">Opérateur</legend>
            <div class="choix-tuiles operateurs">
              <?php foreach (OPERATEURS as $cle => $lib): ?>
                <label class="choix-tuile">
                  <input type="radio" name="operateur" value="<?= $cle ?>" required <?= ancien('operateur', 'orange_money') === $cle ? 'checked' : '' ?>>
                  <span class="choix-tuile-contenu"><span class="logo-operateur <?= $cle === 'orange_money' ? 'orange' : 'moov' ?>" aria-hidden="true"><?= $cle === 'orange_money' ? 'OM' : 'MM' ?></span><strong><?= e($lib) ?></strong></span>
                </label>
              <?php endforeach; ?>
            </div>
            <?= erreur_champ('operateur') ?>
          </fieldset>
          <div class="form-group">
            <label class="form-label" for="numero-payeur">Numéro du compte Mobile Money <span class="requis">*</span></label>
            <div class="input-groupe"><span class="input-prefixe">+226</span><input type="tel" id="numero-payeur" name="numero_payeur" class="form-control<?= classe_erreur('numero_payeur') ?>" required pattern="^[0-9 ]{8,11}$" data-message-format="8 chiffres attendus." value="<?= e(ancien('numero_payeur', ltrim(str_replace('+226', '', $u['telephone']), ' '))) ?>"></div>
            <?= erreur_champ('numero_payeur') ?>
          </div>
          <label class="form-group form-check">
            <input type="checkbox" name="consentement" value="1" required>
            <span>J'ai compris que la <strong><?= $estVente ? 'somme consignée' : 'caution' ?></strong> reste bloquée et que <?= $estVente ? 'les fonds ne sont libérés qu’à la signature' : 'le <strong>premier loyer</strong> n’est versé qu’à la remise des clés' ?>.</span>
          </label>
          <?= erreur_champ('consentement') ?>
          <button type="submit" class="btn btn-vert btn-lg btn-full"><span class="material-symbols-outlined">send_to_mobile</span>Envoyer la demande de paiement (<?= fcfa($m['total']) ?> FCFA)</button>
        </form>
      <?php else: ?>
        <!-- ÉTAPE 2 -->
        <form class="card card-pad texte-centre" method="post" action="index.php" data-valider>
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="paiement_confirmer">
          <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
          <span class="icone-carre sombre" style="width:64px;height:64px;border-radius:50%"><span class="material-symbols-outlined icone-lg">sms</span></span>
          <h2 class="titre-md mt-sm">Saisissez le code de validation</h2>
          <p class="texte-doux mt-xs">Demande envoyée au <strong><?= e($paiement['numero_payeur'] ?? '') ?></strong> (<?= e(OPERATEURS[$paiement['operateur'] ?? 'orange_money']) ?>) pour <strong><?= fcfa($reservation['montant_xof']) ?> FCFA</strong>.</p>
          <p class="mono texte-xs texte-pale mt-xs">Réf. <?= e($paiement['reference'] ?? '') ?></p>
          <div class="form-group mt-md">
            <label class="sr-only" for="code-otp">Code de validation</label>
            <input type="text" id="code-otp" name="code" class="form-control champ-otp<?= classe_erreur('code') ?>" inputmode="numeric" maxlength="8" required autocomplete="one-time-code">
            <?= erreur_champ('code') ?>
            <?php if (passerelle_mode() === 'test'): ?>
              <p class="form-aide">Passerelle en mode test : utilisez le code défini par <code>PASSERELLE_CODE_TEST</code> dans le fichier .env.</p>
            <?php endif; ?>
          </div>
          <button type="submit" class="btn btn-vert btn-lg"><span class="material-symbols-outlined">verified</span>Confirmer et bloquer les fonds</button>
        </form>
        <form method="post" action="index.php" class="texte-centre" data-confirmer="Abandonner cette réservation ?">
          <?= csrf_champ() ?><input type="hidden" name="action" value="reservation_annuler"><input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
          <button class="btn btn-ghost btn-sm">Abandonner la réservation</button>
        </form>
      <?php endif; ?>
    </div>

    <aside class="pile recap-sequestre">
      <section class="card card-pad">
        <h2 class="titre-sm mb-md">Récapitulatif</h2>
        <dl class="liste-cles">
          <div><dt><?= $estVente ? 'Acompte (bloqué)' : 'Caution (bloquée)' ?></dt><dd><?= fcfa($m['bloque']) ?> FCFA</dd></div>
          <?php if (!$estVente): ?><div><dt>Premier loyer (versé aux clés)</dt><dd><?= fcfa($m['transfere']) ?> FCFA</dd></div><?php endif; ?>
        </dl>
        <hr class="separateur">
        <div class="flex justify-between items-end"><span class="gras">Total à consigner</span><span class="prix"><?= fcfa($m['total']) ?> <small>FCFA</small></span></div>
      </section>
      <div class="alerte alerte-sequestre"><span class="material-symbols-outlined">balance</span><div><strong>Séquestre</strong>Aucun décaissement sans l'événement prévu (remise des clés, état des lieux, décision en cas de litige). Chaque opération est inscrite au journal d'audit.</div></div>
    </aside>
  </div>
  <?php endif; ?>
</div>
