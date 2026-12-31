/**
 * FasoZaka — Animations et amélioration progressive
 * animations.js (JavaScript natif, aucune bibliothèque)
 */

/* -----------------------------------------------------------------------------
   Notification toast globale (utilisée par tous les scripts)
   type : 'info' | 'succes' | 'danger'
   ----------------------------------------------------------------------------- */
window.afficherToast = function (message, type = 'info') {
  let pile = document.querySelector('.toasts');
  if (!pile) {
    pile = document.createElement('div');
    pile.className = 'toasts';
    pile.setAttribute('role', 'status');
    pile.setAttribute('aria-live', 'polite');
    document.body.appendChild(pile);
  }

  const icones = { info: 'info', succes: 'check_circle', danger: 'error' };
  const toast = document.createElement('div');
  toast.className = 'toast ' + type;

  const icone = document.createElement('span');
  icone.className = 'material-symbols-outlined';
  icone.textContent = icones[type] || 'info';

  const texte = document.createElement('span');
  texte.textContent = message;

  toast.append(icone, texte);
  pile.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('sortie');
    setTimeout(() => toast.remove(), 300);
  }, 4200);
};

document.addEventListener('DOMContentLoaded', () => {
  /* 1. Ombre de l'en-tête au défilement */
  const entete = document.querySelector('.zk-header');
  if (entete) {
    const majOmbre = () => entete.classList.toggle('defile', window.scrollY > 10);
    window.addEventListener('scroll', majOmbre, { passive: true });
    majOmbre();
  }

  /* 2. Mode « Données réduites » (mémorisé dans le navigateur) */
  const boutonDonnees = document.getElementById('btn-donnees');
  const lireMemoire = () => {
    try { return localStorage.getItem('fasozaka_donnees_reduites') === '1'; } catch (e) { return false; }
  };
  const ecrireMemoire = (actif) => {
    try { localStorage.setItem('fasozaka_donnees_reduites', actif ? '1' : '0'); } catch (e) { /* stockage indisponible */ }
  };

  const appliquerDonnees = (actif) => {
    document.body.classList.toggle('mode-donnees-reduites', actif);
    if (boutonDonnees) {
      boutonDonnees.classList.toggle('actif', actif);
      boutonDonnees.setAttribute('aria-pressed', String(actif));
    }
  };

  appliquerDonnees(lireMemoire());

  if (boutonDonnees) {
    boutonDonnees.addEventListener('click', () => {
      const actif = !document.body.classList.contains('mode-donnees-reduites');
      appliquerDonnees(actif);
      ecrireMemoire(actif);
      window.afficherToast(actif
        ? 'Mode Données réduites activé : animations désactivées.'
        : 'Mode standard rétabli.', 'succes');
    });
  }

  /* 3. Apparition douce des blocs au défilement */
  const blocs = Array.from(document.querySelectorAll('.apparait'));
  const reveler = (bloc) => bloc.classList.add('visible');
  if ('IntersectionObserver' in window) {
    const observateur = new IntersectionObserver((entrees) => {
      entrees.forEach((entree) => {
        if (entree.isIntersecting) {
          reveler(entree.target);
          observateur.unobserve(entree.target);
        }
      });
    }, { threshold: 0, rootMargin: '0px 0px 60px 0px' });

    blocs.forEach((bloc, i) => {
      // Décalage en cascade entre éléments voisins (personnalisable via data-delai)
      bloc.style.transitionDelay = (bloc.dataset.delai ?? ((i % 4) * 90)) + 'ms';
      observateur.observe(bloc);
    });
  } else {
    blocs.forEach(reveler);
  }

  // Filet de sécurité : rien ne doit rester invisible (onglet en arrière-plan,
  // impression, navigateur qui ne déclenche pas l'observateur…)
  const revelerVisibles = () => {
    blocs.forEach((bloc) => {
      if (bloc.getBoundingClientRect().top < window.innerHeight + 40) reveler(bloc);
    });
  };
  let attente = null;
  window.addEventListener('scroll', () => {
    if (attente) return;
    attente = setTimeout(() => { attente = null; revelerVisibles(); }, 150);
  }, { passive: true });
  setTimeout(revelerVisibles, 1200);
  window.addEventListener('beforeprint', () => blocs.forEach(reveler));

  /* 4. Compteurs animés (chiffres clés) : <span data-compteur="3412"> */
  const compteurs = document.querySelectorAll('[data-compteur]');
  const animerCompteur = (el) => {
    const cible = parseInt(el.dataset.compteur, 10) || 0;
    const duree = 1400;
    const debut = performance.now();
    const pas = (t) => {
      const p = Math.min((t - debut) / duree, 1);
      const valeur = Math.round(cible * (1 - Math.pow(1 - p, 3)));
      el.textContent = valeur.toLocaleString('fr-FR');
      if (p < 1) requestAnimationFrame(pas);
    };
    requestAnimationFrame(pas);
  };

  if ('IntersectionObserver' in window && compteurs.length) {
    const obsCompteurs = new IntersectionObserver((entrees) => {
      entrees.forEach((entree) => {
        if (entree.isIntersecting) {
          animerCompteur(entree.target);
          obsCompteurs.unobserve(entree.target);
        }
      });
    }, { threshold: 0.5 });
    compteurs.forEach((c) => obsCompteurs.observe(c));
  }

  /* 5. Barres d'histogramme : hauteur animée depuis 0 */
  document.querySelectorAll('.histo-barre[data-hauteur]').forEach((barre) => {
    barre.style.height = '0%';
    requestAnimationFrame(() => {
      setTimeout(() => { barre.style.height = barre.dataset.hauteur + '%'; }, 150);
    });
  });
});

/* Messages envoyés par le serveur (affichés dans le layout) : disparition automatique */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.toast[data-serveur]').forEach((toast, i) => {
    setTimeout(() => {
      toast.classList.add('sortie');
      setTimeout(() => toast.remove(), 300);
    }, 6000 + i * 800);
  });
});
