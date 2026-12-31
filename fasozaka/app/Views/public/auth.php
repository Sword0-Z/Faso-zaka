<?php
declare(strict_types=1);

/**
 * FasoZaka — E06 : Connexion / Inscription
 * app/Views/public/auth.php
 *
 * Authentification réelle (mots de passe hachés, verrouillage après 5 échecs).
 * Les comptes administrateurs ne peuvent pas se connecter ici.
 */
?>

<section class="auth">
  <div class="container auth-grille">
    <aside class="auth-visuel motif-topo">
      <a href="<?= e(lien('accueil')) ?>" class="zk-marque">
        <span class="zk-logo"><span class="material-symbols-outlined">roofing</span></span>
        <span class="zk-marque-texte"><span class="zk-marque-nom">FasoZaka</span><span class="zk-marque-sous">Cadastre &amp; Habitat BF</span></span>
      </a>
      <h1 class="titre-lg">Votre espace sécurisé pour louer, acheter et vendre en confiance.</h1>
      <ul class="auth-atouts">
        <li><span class="icone-carre sm"><span class="material-symbols-outlined">verified</span></span><div><strong>Biens vérifiés sur place</strong><span>Agents accrédités, GPS contrôlé à 300 m</span></div></li>
        <li><span class="icone-carre sm"><span class="material-symbols-outlined">shield_lock</span></span><div><strong>Séquestre</strong><span>Fonds bloqués jusqu'à la remise des clés</span></div></li>
        <li><span class="icone-carre sm"><span class="material-symbols-outlined">phone_iphone</span></span><div><strong>Orange Money &amp; Moov Money</strong><span>Paiement mobile et attestation officielle</span></div></li>
      </ul>
    </aside>

    <div class="card auth-carte" data-onglets>
      <div class="onglets auth-onglets" role="tablist" aria-label="Connexion ou inscription">
        <button type="button" class="onglet <?= ancien('nom') === '' ? 'active' : '' ?>" role="tab" data-panneau="#connexion"><span class="material-symbols-outlined">login</span>Connexion</button>
        <button type="button" class="onglet <?= ancien('nom') !== '' ? 'active' : '' ?>" role="tab" data-panneau="#inscription"><span class="material-symbols-outlined">person_add</span>Inscription</button>
      </div>

      <!-- CONNEXION -->
      <div class="panneau <?= ancien('nom') === '' ? 'active' : '' ?>" id="connexion" role="tabpanel">
        <h2 class="titre-md">Bon retour parmi nous</h2>
        <p class="texte-sm texte-doux mb-md">Connectez-vous avec votre e-mail ou votre numéro de téléphone.</p>
        <form method="post" action="index.php" data-valider>
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="connexion">
          <div class="form-group">
            <label class="form-label" for="cx-identifiant">E-mail ou téléphone <span class="requis">*</span></label>
            <div class="champ-icone">
              <span class="material-symbols-outlined">alternate_email</span>
              <input type="text" id="cx-identifiant" name="identifiant" class="form-control<?= classe_erreur('identifiant') ?>" value="<?= e(ancien('identifiant')) ?>" required autocomplete="username">
            </div>
            <?= erreur_champ('identifiant') ?>
          </div>
          <div class="form-group">
            <label class="form-label" for="cx-mdp">Mot de passe <span class="requis">*</span></label>
            <div class="champ-icone">
              <span class="material-symbols-outlined">lock</span>
              <input type="password" id="cx-mdp" name="mot_de_passe" class="form-control" required autocomplete="current-password">
              <button type="button" class="bouton-oeil" aria-label="Afficher le mot de passe"><span class="material-symbols-outlined">visibility</span></button>
            </div>
          </div>
          <button type="submit" class="btn btn-vert btn-lg btn-full"><span class="material-symbols-outlined">login</span>Se connecter</button>
        </form>
        <p class="texte-xs texte-doux texte-centre mt-md">Mot de passe oublié ? Écrivez à <a class="gras texte-succes" href="mailto:<?= e(config('MAILER_FROM')) ?>"><?= e(config('MAILER_FROM')) ?></a> depuis l’adresse de votre compte.</p>
        <p class="texte-sm texte-centre mt-sm texte-doux">Pas encore de compte ? <a href="#" class="gras texte-succes" data-vers-onglet="#inscription">Créer un compte</a></p>
      </div>

      <!-- INSCRIPTION -->
      <div class="panneau <?= ancien('nom') !== '' ? 'active' : '' ?>" id="inscription" role="tabpanel">
        <h2 class="titre-md">Créer mon compte FasoZaka</h2>
        <p class="texte-sm texte-doux mb-md">Inscription gratuite. Vos données sont protégées (Loi N°001-2021/AN).</p>
        <form method="post" action="index.php" data-valider>
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="inscription">
          <fieldset class="form-group">
            <legend class="form-label">Je souhaite <span class="requis">*</span></legend>
            <div class="choix-tuiles">
              <label class="choix-tuile">
                <input type="radio" name="role" value="client" required <?= ancien('role', 'client') === 'client' ? 'checked' : '' ?>>
                <span class="choix-tuile-contenu"><span class="icone-carre sm"><span class="material-symbols-outlined">key</span></span><span><strong class="texte-sm">Louer ou acheter</strong><br><span class="texte-xs texte-doux">Compte client</span></span></span>
              </label>
              <label class="choix-tuile">
                <input type="radio" name="role" value="proprietaire" required <?= ancien('role') === 'proprietaire' ? 'checked' : '' ?>>
                <span class="choix-tuile-contenu"><span class="icone-carre sm"><span class="material-symbols-outlined">home_work</span></span><span><strong class="texte-sm">Publier mes biens</strong><br><span class="texte-xs texte-doux">Compte propriétaire</span></span></span>
              </label>
            </div>
          </fieldset>

          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="in-nom">Nom <span class="requis">*</span></label>
              <input type="text" id="in-nom" name="nom" class="form-control<?= classe_erreur('nom') ?>" value="<?= e(ancien('nom')) ?>" required minlength="2" maxlength="100" autocomplete="family-name">
              <?= erreur_champ('nom') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="in-prenom">Prénom <span class="requis">*</span></label>
              <input type="text" id="in-prenom" name="prenom" class="form-control<?= classe_erreur('prenom') ?>" value="<?= e(ancien('prenom')) ?>" required minlength="2" maxlength="100" autocomplete="given-name">
              <?= erreur_champ('prenom') ?>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="in-email">E-mail <span class="requis">*</span></label>
            <input type="email" id="in-email" name="email" class="form-control<?= classe_erreur('email') ?>" value="<?= e(ancien('email')) ?>" required maxlength="191" autocomplete="email">
            <?= erreur_champ('email') ?>
          </div>
          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="in-tel">Téléphone <span class="requis">*</span></label>
              <div class="input-groupe">
                <span class="input-prefixe">+226</span>
                <input type="tel" id="in-tel" name="telephone" class="form-control<?= classe_erreur('telephone') ?>" value="<?= e(ancien('telephone')) ?>" placeholder="70 12 34 56" required pattern="^[0-9 ]{8,11}$" data-message-format="8 chiffres attendus." autocomplete="tel-national">
              </div>
              <?= erreur_champ('telephone') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="in-ville">Ville</label>
              <select id="in-ville" name="ville" class="form-select">
                <?php foreach (['Ouagadougou', 'Bobo-Dioulasso', 'Autre'] as $v): ?><option <?= ancien('ville') === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="form-grille deux">
            <div class="form-group">
              <label class="form-label" for="in-mdp">Mot de passe <span class="requis">*</span></label>
              <div class="champ-icone">
                <span class="material-symbols-outlined">lock</span>
                <input type="password" id="in-mdp" name="mot_de_passe" class="form-control<?= classe_erreur('mot_de_passe') ?>" required minlength="8" pattern="^(?=.*[A-Za-z])(?=.*\d).{8,}$" data-message-format="8 caractères minimum, dont une lettre et un chiffre." autocomplete="new-password">
                <button type="button" class="bouton-oeil" aria-label="Afficher le mot de passe"><span class="material-symbols-outlined">visibility</span></button>
              </div>
              <?= erreur_champ('mot_de_passe') ?>
            </div>
            <div class="form-group">
              <label class="form-label" for="in-mdp2">Confirmation <span class="requis">*</span></label>
              <div class="champ-icone">
                <span class="material-symbols-outlined">lock_reset</span>
                <input type="password" id="in-mdp2" name="mot_de_passe_confirmation" class="form-control<?= classe_erreur('mot_de_passe_confirmation') ?>" required data-identique="#in-mdp" autocomplete="new-password">
              </div>
              <?= erreur_champ('mot_de_passe_confirmation') ?>
            </div>
          </div>
          <div class="form-group">
            <label class="form-check"><input type="checkbox" name="cgu" value="1" required> <span>J'accepte les conditions générales et la politique anti-courtage ZK-SOUPÇON-ZÉRO.</span></label>
            <?= erreur_champ('cgu') ?>
          </div>
          <button type="submit" class="btn btn-vert btn-lg btn-full"><span class="material-symbols-outlined">person_add</span>Créer mon compte</button>
        </form>
        <p class="texte-xs texte-doux texte-centre mt-md">Vous êtes agent terrain ? Votre compte est créé par FasoZaka après accréditation.</p>
      </div>
    </div>
  </div>
</section>
