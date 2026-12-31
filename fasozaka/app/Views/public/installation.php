<?php
declare(strict_types=1);

/**
 * FasoZaka — Installation initiale (plateforme vierge)
 * app/Views/public/installation.php
 *
 * Accessible uniquement tant que storage/installation.verrou n'existe pas.
 * Crée le premier compte administrateur, puis disparaît définitivement.
 */

$baseOk = base_disponible();
$adresseConsole = rtrim(config('APP_URL'), '/') . '/index.php?page=' . config('ADMIN_CHEMIN');
?>
<section class="auth">
  <div class="container" style="max-width:640px">
    <div class="card card-pad">
      <span class="surtitre"><span class="material-symbols-outlined icone-sm">rocket_launch</span>Première mise en service</span>
      <h1 class="titre-lg">Installation de FasoZaka</h1>
      <p class="texte-doux mt-sm mb-md">La plateforme est vierge. Créez le compte administrateur : c’est lui qui accréditera les agents et modérera les annonces.</p>

      <?php if (!$baseOk): ?>
        <div class="alerte alerte-danger mb-md">
          <span class="material-symbols-outlined">database</span>
          <div><strong>Base de données introuvable</strong>Créez la base <code><?= e(config('DB_NAME')) ?></code>, importez <code>database/fasozaka_schema.sql</code> puis <code>database/fasozaka_triggers.sql</code>, et vérifiez les paramètres DB_* du fichier <code>.env</code>.</div>
        </div>
      <?php elseif (config('ADMIN_CHEMIN') === '' || config('ADMIN_CHEMIN') === 'console-a-personnaliser'): ?>
        <div class="alerte alerte-danger mb-md">
          <span class="material-symbols-outlined">key</span>
          <div><strong>Chemin d’administration non défini</strong>Renseignez une valeur secrète pour <code>ADMIN_CHEMIN</code> dans le fichier <code>.env</code>.</div>
        </div>
      <?php else: ?>
        <div class="alerte alerte-sequestre mb-md">
          <span class="material-symbols-outlined">visibility_off</span>
          <div><strong>Adresse secrète de la console</strong><code style="word-break:break-all"><?= e($adresseConsole) ?></code><br>Aucun lien ne mène à cette adresse depuis le site. Conservez-la précieusement.</div>
        </div>

        <form method="post" action="index.php" data-valider>
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="installation">
          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="i-prenom">Prénom <span class="requis">*</span></label>
              <input id="i-prenom" name="prenom" class="form-control<?= classe_erreur('prenom') ?>" value="<?= e(ancien('prenom')) ?>" required minlength="2">
              <?= erreur_champ('prenom') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="i-nom">Nom <span class="requis">*</span></label>
              <input id="i-nom" name="nom" class="form-control<?= classe_erreur('nom') ?>" value="<?= e(ancien('nom')) ?>" required minlength="2">
              <?= erreur_champ('nom') ?>
            </div>
          </div>
          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="i-email">E-mail <span class="requis">*</span></label>
              <input id="i-email" type="email" name="email" class="form-control<?= classe_erreur('email') ?>" value="<?= e(ancien('email')) ?>" required>
              <?= erreur_champ('email') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="i-tel">Téléphone <span class="requis">*</span></label>
              <div class="input-groupe"><span class="input-prefixe">+226</span><input id="i-tel" type="tel" name="telephone" class="form-control<?= classe_erreur('telephone') ?>" value="<?= e(ancien('telephone')) ?>" required pattern="^[0-9 ]{8,11}$"></div>
              <?= erreur_champ('telephone') ?>
            </div>
          </div>
          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="i-mdp">Mot de passe <span class="requis">*</span></label>
              <input id="i-mdp" type="password" name="mot_de_passe" class="form-control<?= classe_erreur('mot_de_passe') ?>" required minlength="12" autocomplete="new-password">
              <p class="form-aide">12 caractères minimum, lettres et chiffres.</p>
              <?= erreur_champ('mot_de_passe') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="i-mdp2">Confirmation <span class="requis">*</span></label>
              <input id="i-mdp2" type="password" name="mot_de_passe_confirmation" class="form-control<?= classe_erreur('mot_de_passe_confirmation') ?>" required data-identique="#i-mdp" autocomplete="new-password">
              <?= erreur_champ('mot_de_passe_confirmation') ?>
            </div>
          </div>
          <button type="submit" class="btn btn-vert btn-lg btn-full"><span class="material-symbols-outlined">admin_panel_settings</span>Créer l’administrateur et terminer</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
