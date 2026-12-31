<?php
declare(strict_types=1);

/**
 * FasoZaka — Page introuvable (404)
 * app/Views/public/404.php
 */
?>
<section class="section">
  <div class="container texte-centre" style="max-width:560px">
    <span class="material-symbols-outlined" style="font-size:4rem;color:var(--zk-menthe)">wrong_location</span>
    <h1 class="titre-lg mt-sm">Page introuvable</h1>
    <p class="texte-intro mt-sm">L’adresse demandée n’existe pas ou n’est plus disponible.</p>
    <div class="flex flex-wrap justify-center gap-sm mt-md">
      <a href="<?= e(lien('accueil')) ?>" class="btn btn-vert">Retour à l’accueil</a>
      <a href="<?= e(lien('catalogue')) ?>" class="btn btn-outline">Voir le catalogue</a>
    </div>
  </div>
</section>
