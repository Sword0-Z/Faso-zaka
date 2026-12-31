<?php
declare(strict_types=1);

/**
 * FasoZaka — Console : utilisateurs, quartiers, actualités, équipe
 * app/Views/admin/gestion.php
 */

$onglet = entree_choix('onglet', ['utilisateurs', 'quartiers', 'actualites', 'equipe'], 'get') ?? 'utilisateurs';
$moi = utilisateur();
$utilisateurs = lignes("SELECT id, prenom, nom, email, telephone, role, ville, est_actif, verrouille_jusqu_a, cree_le FROM utilisateurs ORDER BY FIELD(role, 'admin', 'agent', 'proprietaire', 'client'), cree_le DESC");
$quartiers = lignes('SELECT q.*, (SELECT COUNT(*) FROM biens b WHERE b.quartier_id = q.id) AS nb FROM quartiers q ORDER BY q.ville, q.nom');
$actualites = lignes('SELECT a.*, b.code_zaka FROM actualites a LEFT JOIN biens b ON b.id = a.bien_id ORDER BY a.publie_le DESC LIMIT 50');
$membres = lignes('SELECT * FROM membres_equipe ORDER BY ordre, id');
$erreurOnglet = $GLOBALS['ERREURS'] ?? [];

$espace = ['titre' => 'Utilisateurs & contenus', 'sous_titre' => 'Comptes, agents accrédités, quartiers couverts, actualités et page Équipe'];
$actif = static fn (string $o): string => $onglet === $o ? 'active' : '';
?>

<div class="container espace-corps">
  <div class="card" data-onglets>
    <div class="onglets" role="tablist" style="padding:0 1rem">
      <button type="button" class="onglet <?= $actif('utilisateurs') ?>" data-panneau="#g-utilisateurs"><span class="material-symbols-outlined">group</span>Utilisateurs <span class="badge badge-neutre"><?= count($utilisateurs) ?></span></button>
      <button type="button" class="onglet <?= $actif('quartiers') ?>" data-panneau="#g-quartiers"><span class="material-symbols-outlined">map</span>Quartiers</button>
      <button type="button" class="onglet <?= $actif('actualites') ?>" data-panneau="#g-actualites"><span class="material-symbols-outlined">newspaper</span>Actualités</button>
      <button type="button" class="onglet <?= $actif('equipe') ?>" data-panneau="#g-equipe"><span class="material-symbols-outlined">groups</span>Équipe</button>
    </div>

    <!-- UTILISATEURS -->
    <div class="panneau <?= $actif('utilisateurs') ?>" id="g-utilisateurs">
      <div class="gestion-grille">
        <form class="card-corps gestion-form" method="post" action="index.php" data-valider>
          <?= csrf_champ() ?><input type="hidden" name="action" value="utilisateur_creer">
          <h3 class="titre-sm mb-sm">Créer un compte</h3>
          <p class="texte-xs texte-doux mb-md">Les agents terrain ne peuvent pas s’inscrire eux-mêmes : créez leur compte après accréditation.</p>
          <div class="form-group"><label class="form-label" for="u-role">Rôle</label>
            <select id="u-role" name="role" class="form-select" required>
              <?php foreach (['agent', 'admin', 'proprietaire', 'client'] as $r): ?><option value="<?= $r ?>" <?= ancien('role', 'agent') === $r ? 'selected' : '' ?>><?= e(libelle_role($r)) ?></option><?php endforeach; ?>
            </select></div>
          <div class="form-grille deux">
            <div class="form-group"><label class="form-label" for="u-prenom">Prénom</label><input id="u-prenom" name="prenom" class="form-control" value="<?= e(ancien('prenom')) ?>" required minlength="2"></div>
            <div class="form-group"><label class="form-label" for="u-nom">Nom</label><input id="u-nom" name="nom" class="form-control<?= classe_erreur('nom') ?>" value="<?= e(ancien('nom')) ?>" required minlength="2"><?= erreur_champ('nom') ?></div>
          </div>
          <div class="form-group"><label class="form-label" for="u-email">E-mail</label><input id="u-email" type="email" name="email" class="form-control<?= classe_erreur('email') ?>" value="<?= e(ancien('email')) ?>" required><?= erreur_champ('email') ?></div>
          <div class="form-grille deux">
            <div class="form-group"><label class="form-label" for="u-tel">Téléphone</label><input id="u-tel" type="tel" name="telephone" class="form-control<?= classe_erreur('telephone') ?>" value="<?= e(ancien('telephone')) ?>" required pattern="^[0-9 +]{8,14}$"><?= erreur_champ('telephone') ?></div>
            <div class="form-group"><label class="form-label" for="u-ville">Ville</label><select id="u-ville" name="ville" class="form-select"><option>Ouagadougou</option><option>Bobo-Dioulasso</option></select></div>
          </div>
          <div class="form-group"><label class="form-label" for="u-mdp">Mot de passe initial</label><input id="u-mdp" type="text" name="mot_de_passe" class="form-control<?= classe_erreur('mot_de_passe') ?>" required minlength="8" autocomplete="off" value="<?= e(substr(strtr(base64_encode(random_bytes(9)), '+/', 'kZ'), 0, 10) . random_int(10, 99)) ?>"><p class="form-aide">Transmettez-le à la personne par un canal sûr.</p><?= erreur_champ('mot_de_passe') ?></div>
          <button type="submit" class="btn btn-vert btn-full"><span class="material-symbols-outlined">person_add</span>Créer le compte</button>
        </form>
        <div class="gestion-liste">
          <div class="barre-outils">
            <select class="form-select" data-filtre-table="#corps-utilisateurs" data-colonne="role" aria-label="Filtrer par rôle"><option value="">Tous les rôles</option><?php foreach (['client', 'proprietaire', 'agent', 'admin'] as $r): ?><option value="<?= $r ?>"><?= e(libelle_role($r)) ?></option><?php endforeach; ?></select>
            <div class="champ-icone"><span class="material-symbols-outlined">search</span><input type="search" class="form-control" placeholder="Nom, e-mail, téléphone…" data-recherche-table="#corps-utilisateurs" aria-label="Rechercher"></div>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th data-tri="texte">Utilisateur</th><th>Contact</th><th data-tri="texte">Rôle</th><th data-tri="date">Inscrit</th><th>État</th></tr></thead>
              <tbody id="corps-utilisateurs">
                <?php foreach ($utilisateurs as $x): ?>
                  <?php $verrou = $x['verrouille_jusqu_a'] && strtotime($x['verrouille_jusqu_a'] . ' UTC') > time(); ?>
                  <tr data-role="<?= e($x['role']) ?>">
                    <td><div class="personne"><?= avatar($x, 'avatar-sm') ?><span class="personne-nom texte-sm"><?= e($x['prenom'] . ' ' . $x['nom']) ?></span></div></td>
                    <td class="texte-xs"><?= e($x['email'] ?? '') ?><br><?= e($x['telephone']) ?></td>
                    <td><span class="badge badge-neutre"><?= e(libelle_role($x['role'])) ?></span></td>
                    <td class="nowrap texte-xs" data-valeur="<?= e($x['cree_le']) ?>"><?= e(date_fr($x['cree_le'])) ?></td>
                    <td>
                      <?php if ((int) $x['id'] === (int) $moi['id']): ?><span class="texte-xs texte-doux">Vous</span>
                      <?php else: ?>
                        <form method="post" action="index.php" data-confirmer="<?= (int) $x['est_actif'] ? 'Suspendre ce compte ?' : 'Réactiver ce compte ?' ?>"><?= csrf_champ() ?><input type="hidden" name="action" value="utilisateur_basculer"><input type="hidden" name="utilisateur_id" value="<?= (int) $x['id'] ?>">
                          <button class="btn btn-xs <?= (int) $x['est_actif'] ? 'btn-light' : 'btn-succes' ?>"><?= (int) $x['est_actif'] ? ($verrou ? 'Verrouillé · suspendre' : 'Actif · suspendre') : 'Suspendu · réactiver' ?></button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- QUARTIERS -->
    <div class="panneau <?= $actif('quartiers') ?>" id="g-quartiers">
      <div class="gestion-grille">
        <form class="card-corps gestion-form" method="post" action="index.php" data-valider>
          <?= csrf_champ() ?><input type="hidden" name="action" value="quartier_ajouter">
          <h3 class="titre-sm mb-md">Ajouter un quartier</h3>
          <?php if (isset($erreurOnglet['quartier'])): ?><div class="alerte alerte-danger mb-sm texte-xs"><?= e($erreurOnglet['quartier']) ?></div><?php endif; ?>
          <div class="form-group"><label class="form-label" for="q-nom">Nom</label><input id="q-nom" name="nom" class="form-control" required minlength="2" maxlength="100"></div>
          <div class="form-group"><label class="form-label" for="q-ville">Ville</label><input id="q-ville" name="ville" class="form-control" required list="villes-connues" value="Ouagadougou"><datalist id="villes-connues"><option>Ouagadougou</option><option>Bobo-Dioulasso</option></datalist></div>
          <div class="form-grille deux">
            <div class="form-group"><label class="form-label" for="q-lat">Latitude</label><input id="q-lat" name="latitude" class="form-control mono" required inputmode="decimal" placeholder="12.3714"></div>
            <div class="form-group"><label class="form-label" for="q-lng">Longitude</label><input id="q-lng" name="longitude" class="form-control mono" required inputmode="decimal" placeholder="-1.5197"></div>
          </div>
          <p class="form-aide mb-sm">Centre approximatif du quartier (clic droit « Afficher l’adresse » sur openstreetmap.org).</p>
          <button type="submit" class="btn btn-vert btn-full">Ajouter</button>
        </form>
        <div class="gestion-liste table-wrap">
          <table class="table">
            <thead><tr><th>Quartier</th><th>Ville</th><th>Coordonnées</th><th>Biens</th></tr></thead>
            <tbody>
              <?php foreach ($quartiers as $q): ?>
                <tr><td class="gras texte-sm"><?= e($q['nom']) ?></td><td class="texte-sm"><?= e($q['ville']) ?></td><td class="mono texte-xs"><?= e(round((float) $q['latitude'], 4) . ', ' . round((float) $q['longitude'], 4)) ?></td><td><?= (int) $q['nb'] ?></td></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ACTUALITÉS -->
    <div class="panneau <?= $actif('actualites') ?>" id="g-actualites">
      <div class="gestion-grille">
        <form class="card-corps gestion-form" method="post" action="index.php" data-valider>
          <?= csrf_champ() ?><input type="hidden" name="action" value="actualite_creer">
          <h3 class="titre-sm mb-md">Publier une actualité</h3>
          <?php if (isset($erreurOnglet['actualite'])): ?><div class="alerte alerte-danger mb-sm texte-xs"><?= e($erreurOnglet['actualite']) ?></div><?php endif; ?>
          <div class="form-group"><label class="form-label" for="a-type">Type</label><select id="a-type" name="type_actualite" class="form-select"><option value="communique">Communiqué</option><option value="alerte">Alerte</option></select></div>
          <div class="form-group"><label class="form-label" for="a-titre">Titre</label><input id="a-titre" name="titre" class="form-control" required minlength="5" maxlength="255" value="<?= e(ancien('titre')) ?>"></div>
          <div class="form-group"><label class="form-label" for="a-contenu">Contenu</label><textarea id="a-contenu" name="contenu" class="form-control" rows="7" required minlength="20"><?= e(ancien('contenu')) ?></textarea></div>
          <label class="form-group form-check"><input type="checkbox" name="est_epingle" value="1"> Épingler « À la une »</label>
          <button type="submit" class="btn btn-vert btn-full">Publier</button>
          <p class="form-aide mt-sm">Les actualités « Nouveau bien » sont créées automatiquement à chaque publication d’annonce.</p>
        </form>
        <div class="gestion-liste table-wrap">
          <?php if ($actualites): ?>
            <table class="table">
              <thead><tr><th>Titre</th><th>Type</th><th>Date</th><th>Visibilité</th></tr></thead>
              <tbody>
                <?php foreach ($actualites as $a): ?>
                  <tr>
                    <td class="texte-sm"><?= (int) $a['est_epingle'] ? '<span class="material-symbols-outlined icone-sm texte-succes" title="À la une">push_pin</span> ' : '' ?><?= e($a['titre']) ?></td>
                    <td><span class="badge <?= TYPES_ACTUALITE[$a['type_actualite']][1] ?>"><?= e(TYPES_ACTUALITE[$a['type_actualite']][0]) ?></span></td>
                    <td class="nowrap texte-xs"><?= e(date_fr($a['publie_le'])) ?></td>
                    <td><form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="actualite_basculer"><input type="hidden" name="actualite_id" value="<?= (int) $a['id'] ?>"><button class="btn btn-xs <?= (int) $a['est_publie'] ? 'btn-light' : 'btn-succes' ?>"><?= (int) $a['est_publie'] ? 'Publiée · masquer' : 'Masquée · publier' ?></button></form></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="card-corps"><?= etat_vide('newspaper', 'Aucune actualité') ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ÉQUIPE -->
    <div class="panneau <?= $actif('equipe') ?>" id="g-equipe">
      <div class="gestion-grille">
        <form class="card-corps gestion-form" method="post" action="index.php" enctype="multipart/form-data" data-valider>
          <?= csrf_champ() ?><input type="hidden" name="action" value="membre_ajouter">
          <h3 class="titre-sm mb-md">Ajouter un membre</h3>
          <?php if (isset($erreurOnglet['equipe'])): ?><div class="alerte alerte-danger mb-sm texte-xs"><?= e($erreurOnglet['equipe']) ?></div><?php endif; ?>
          <div class="form-grille deux">
            <div class="form-group"><label class="form-label" for="m-prenom">Prénom</label><input id="m-prenom" name="prenom" class="form-control" required minlength="2"></div>
            <div class="form-group"><label class="form-label" for="m-nom">Nom</label><input id="m-nom" name="nom" class="form-control" required minlength="2"></div>
          </div>
          <div class="form-group"><label class="form-label" for="m-role">Rôle dans le projet</label><input id="m-role" name="role_projet" class="form-control" required maxlength="150"></div>
          <div class="form-group"><label class="form-label" for="m-bio">Biographie courte</label><textarea id="m-bio" name="bio" class="form-control" maxlength="1000"></textarea></div>
          <div class="form-group"><label class="form-label" for="m-photo">Photo</label><input id="m-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
          <div class="form-group"><label class="form-label" for="m-portfolio">Portfolio (https://…)</label><input id="m-portfolio" type="url" name="lien_portfolio" class="form-control"></div>
          <div class="form-group"><label class="form-label" for="m-github">GitHub (https://…)</label><input id="m-github" type="url" name="lien_github" class="form-control"></div>
          <button type="submit" class="btn btn-vert btn-full">Ajouter</button>
        </form>
        <div class="gestion-liste table-wrap">
          <?php if ($membres): ?>
            <table class="table">
              <thead><tr><th>Membre</th><th>Rôle</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($membres as $m): ?>
                  <tr>
                    <td><div class="personne"><?php if ($m['photo']): ?><img class="avatar avatar-sm" src="<?= e(url_media('equipe', $m['photo'])) ?>" alt=""><?php else: ?><?= avatar($m, 'avatar-sm') ?><?php endif; ?><span class="personne-nom texte-sm"><?= e($m['prenom'] . ' ' . $m['nom']) ?></span></div></td>
                    <td class="texte-sm"><?= e($m['role_projet']) ?></td>
                    <td><div class="actions" style="justify-content:flex-start">
                      <form method="post" action="index.php"><?= csrf_champ() ?><input type="hidden" name="action" value="membre_basculer"><input type="hidden" name="membre_id" value="<?= (int) $m['id'] ?>"><button class="btn btn-xs <?= (int) $m['est_visible'] ? 'btn-light' : 'btn-succes' ?>"><?= (int) $m['est_visible'] ? 'Visible · masquer' : 'Masqué · afficher' ?></button></form>
                      <form method="post" action="index.php" data-confirmer="Retirer ce membre ?"><?= csrf_champ() ?><input type="hidden" name="action" value="membre_supprimer"><input type="hidden" name="membre_id" value="<?= (int) $m['id'] ?>"><button class="btn btn-ghost btn-xs texte-danger">Retirer</button></form>
                    </div></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else: ?>
            <div class="card-corps"><?= etat_vide('groups', 'Aucun membre', 'La page Équipe affiche un message d’attente tant qu’aucun membre n’est ajouté.') ?></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
