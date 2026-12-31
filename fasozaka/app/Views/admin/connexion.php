<?php
declare(strict_types=1);

/**
 * FasoZaka — Connexion à la console cachée
 * app/Views/admin/connexion.php
 *
 * Seule l'adresse secrète (ADMIN_CHEMIN) affiche ce formulaire ; il n'accepte
 * que les comptes administrateurs.
 */
?>
<section class="auth">
  <div class="container" style="max-width:440px">
    <div class="card card-pad">
      <div class="texte-centre mb-md">
        <span class="icone-carre sombre" style="width:56px;height:56px;border-radius:16px"><span class="material-symbols-outlined icone-lg">admin_panel_settings</span></span>
        <h1 class="titre-md mt-sm">Accès restreint</h1>
      </div>
      <form method="post" action="index.php" data-valider>
        <?= csrf_champ() ?>
        <input type="hidden" name="action" value="admin_connexion">
        <div class="form-group">
          <label class="form-label" for="a-id">Identifiant</label>
          <input id="a-id" name="identifiant" class="form-control<?= classe_erreur('identifiant') ?>" value="<?= e(ancien('identifiant')) ?>" required autocomplete="username">
          <?= erreur_champ('identifiant') ?>
        </div>
        <div class="form-group">
          <label class="form-label" for="a-mdp">Mot de passe</label>
          <input id="a-mdp" type="password" name="mot_de_passe" class="form-control" required autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-vert btn-full"><span class="material-symbols-outlined">lock_open</span>Ouvrir la console</button>
      </form>
    </div>
  </div>
</section>
