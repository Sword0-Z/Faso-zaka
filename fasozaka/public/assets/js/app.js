/**
 * FasoZaka — Interactions côté client
 * app.js (JavaScript natif, aucune bibliothèque)
 *
 * Amélioration progressive : toutes les actions passent par de vrais
 * formulaires envoyés au serveur. Le JavaScript ne fait qu'aider la saisie.
 */

document.addEventListener('DOMContentLoaded', () => {
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* ===========================================================================
     1. TIROIR DE NAVIGATION MOBILE
     =========================================================================== */
  const tiroir = $('#tiroir');
  const boutonBurger = $('[data-tiroir-ouvrir]');
  const basculerTiroir = (ouvrir) => {
    document.body.classList.toggle('tiroir-ouvert', ouvrir);
    document.body.classList.toggle('scroll-verrouille', ouvrir);
    if (tiroir) tiroir.setAttribute('aria-hidden', String(!ouvrir));
    if (boutonBurger) boutonBurger.setAttribute('aria-expanded', String(ouvrir));
  };
  if (boutonBurger) boutonBurger.addEventListener('click', () => basculerTiroir(true));
  $$('[data-tiroir-fermer]').forEach((el) => el.addEventListener('click', () => basculerTiroir(false)));

  /* ===========================================================================
     2. FENÊTRES MODALES
     <button data-modale-ouvrir="id" data-champs='{"bien_id":"12"}' data-contexte="Texte">
     Les valeurs de data-champs remplissent les champs cachés de même nom dans la modale.
     =========================================================================== */
  const ouvrirModale = (id) => {
    const modale = document.getElementById(id);
    if (!modale) return;
    modale.classList.add('ouverte');
    modale.setAttribute('aria-hidden', 'false');
    document.body.classList.add('scroll-verrouille');
    const champ = modale.querySelector('input:not([type=hidden]), select, textarea');
    if (champ) setTimeout(() => champ.focus(), 60);
  };
  const fermerModale = (modale) => {
    if (!modale) return;
    modale.classList.remove('ouverte');
    modale.setAttribute('aria-hidden', 'true');
    if (!$('.modale.ouverte')) document.body.classList.remove('scroll-verrouille');
  };
  window.ouvrirModale = ouvrirModale;

  document.addEventListener('click', (e) => {
    const declencheur = e.target.closest('[data-modale-ouvrir]');
    if (declencheur) {
      e.preventDefault();
      const modale = document.getElementById(declencheur.dataset.modaleOuvrir);
      if (!modale) return;
      if (declencheur.dataset.contexte) {
        $$('[data-contexte-cible]', modale).forEach((c) => { c.textContent = declencheur.dataset.contexte; });
      }
      if (declencheur.dataset.champs) {
        try {
          Object.entries(JSON.parse(declencheur.dataset.champs)).forEach(([nom, valeur]) => {
            const champ = modale.querySelector(`[name="${nom}"]`);
            if (champ) champ.value = valeur;
          });
        } catch (err) { /* données invalides ignorées */ }
      }
      ouvrirModale(modale.id);
      return;
    }
    if (e.target.closest('[data-modale-fermer]') || e.target.classList.contains('modale')) {
      fermerModale(e.target.closest('.modale'));
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    fermerModale($('.modale.ouverte'));
    basculerTiroir(false);
  });

  /* ===========================================================================
     3. ONGLETS : <div data-onglets> .onglet[data-panneau="#id"] + .panneau
     =========================================================================== */
  const activerOnglet = (bouton) => {
    const groupe = bouton.closest('[data-onglets]');
    if (!groupe) return;
    $$('.onglet', groupe).forEach((o) => {
      o.classList.toggle('active', o === bouton);
      o.setAttribute('aria-selected', String(o === bouton));
    });
    $$('.panneau', groupe).forEach((p) => p.classList.toggle('active', '#' + p.id === bouton.dataset.panneau));
  };
  $$('[data-onglets] .onglet').forEach((b) => b.addEventListener('click', () => activerOnglet(b)));
  $$('[data-vers-onglet]').forEach((l) => l.addEventListener('click', (e) => {
    e.preventDefault();
    const cible = $(`.onglet[data-panneau="${l.dataset.versOnglet}"]`);
    if (cible) activerOnglet(cible);
  }));
  if (location.hash) {
    const depuisAncre = $(`.onglet[data-panneau="${location.hash}"]`);
    if (depuisAncre) activerOnglet(depuisAncre);
  }

  /* ===========================================================================
     4. CONFIRMATION AVANT ACTION SENSIBLE : <form data-confirmer="Message">
     =========================================================================== */
  $$('form[data-confirmer]').forEach((f) => f.addEventListener('submit', (e) => {
    if (!window.confirm(f.dataset.confirmer)) e.preventDefault();
  }));

  // Afficher / masquer un mot de passe
  $$('.bouton-oeil').forEach((oeil) => oeil.addEventListener('click', () => {
    const champ = oeil.parentElement.querySelector('input');
    const visible = champ.type === 'text';
    champ.type = visible ? 'password' : 'text';
    oeil.querySelector('.material-symbols-outlined').textContent = visible ? 'visibility' : 'visibility_off';
  }));

  // Envoi automatique d'un formulaire de filtres : <form data-auto-envoi>
  $$('form[data-auto-envoi]').forEach((f) => {
    let minuteur;
    f.addEventListener('change', (e) => {
      if (e.target.matches('input[type=search], input[type=number]')) return;
      f.requestSubmit();
    });
    $$('input[type=search], input[type=number]', f).forEach((c) => c.addEventListener('input', () => {
      clearTimeout(minuteur);
      minuteur = setTimeout(() => f.requestSubmit(), 700);
    }));
  });

  /* ===========================================================================
     5. FILTRES LOCAUX (puces et tableaux déjà chargés depuis la base)
     =========================================================================== */
  $$('[data-filtre-liste]').forEach((barre) => {
    const cible = $(barre.dataset.filtreListe);
    if (!cible) return;
    barre.addEventListener('click', (e) => {
      const puce = e.target.closest('[data-filtre]');
      if (!puce) return;
      $$('[data-filtre]', barre).forEach((p) => p.classList.toggle('active', p === puce));
      $$('[data-type]', cible).forEach((el) => {
        el.hidden = !(puce.dataset.filtre === 'tous' || el.dataset.type.split(' ').includes(puce.dataset.filtre));
      });
    });
  });

  $$('[data-recherche-table]').forEach((champ) => {
    const corps = $(champ.dataset.rechercheTable);
    if (!corps) return;
    champ.addEventListener('input', () => {
      const q = champ.value.trim().toLowerCase();
      $$('tr', corps).forEach((l) => l.classList.toggle('masque-recherche', q !== '' && !l.textContent.toLowerCase().includes(q)));
    });
  });

  $$('[data-filtre-table]').forEach((select) => {
    const corps = $(select.dataset.filtreTable);
    if (!corps) return;
    select.addEventListener('change', () => {
      const attribut = select.dataset.colonne;
      $$('tr', corps).forEach((l) => l.classList.toggle('masque-' + attribut, select.value !== '' && (l.dataset[attribut] || '') !== select.value));
    });
  });

  /* ===========================================================================
     6. TRI DES TABLEAUX : <th data-tri="texte|nombre|date"> (+ data-valeur sur td)
     =========================================================================== */
  $$('table th[data-tri]').forEach((entete) => {
    entete.setAttribute('role', 'button');
    entete.tabIndex = 0;
    const trier = () => {
      const table = entete.closest('table');
      const corps = table.tBodies[0];
      const index = Array.from(entete.parentElement.children).indexOf(entete);
      const asc = !entete.classList.contains('asc');
      $$('th[data-tri]', table).forEach((t) => t.classList.remove('asc', 'desc'));
      entete.classList.add(asc ? 'asc' : 'desc');
      const valeur = (ligne) => {
        const cellule = ligne.children[index];
        const brut = cellule.dataset.valeur ?? cellule.textContent.trim();
        if (entete.dataset.tri === 'nombre') return parseFloat(String(brut).replace(/[^\d.-]/g, '')) || 0;
        if (entete.dataset.tri === 'date') return new Date(brut).getTime() || 0;
        return String(brut).toLowerCase();
      };
      Array.from(corps.rows).sort((a, b) => {
        const va = valeur(a); const vb = valeur(b);
        return va < vb ? (asc ? -1 : 1) : va > vb ? (asc ? 1 : -1) : 0;
      }).forEach((l) => corps.appendChild(l));
    };
    entete.addEventListener('click', trier);
    entete.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); trier(); } });
  });

  /* ===========================================================================
     7. VALIDATION AVANT ENVOI (HTML5 + messages en français)
     Le formulaire est ensuite réellement envoyé ; le serveur revalide tout.
     =========================================================================== */
  const messageErreur = (champ) => {
    const v = champ.validity;
    if (v.valueMissing) return champ.type === 'checkbox' ? 'Cette case doit être cochée.' : 'Ce champ est obligatoire.';
    if (v.typeMismatch && champ.type === 'email') return 'Adresse e-mail invalide (ex. nom@exemple.bf).';
    if (v.patternMismatch) return champ.dataset.messageFormat || 'Format invalide.';
    if (v.tooShort) return `Minimum ${champ.minLength} caractères.`;
    if (v.rangeUnderflow) return `Valeur minimale : ${Number(champ.min).toLocaleString('fr-FR')}.`;
    if (v.rangeOverflow) return `Valeur maximale : ${Number(champ.max).toLocaleString('fr-FR')}.`;
    if (v.customError) return champ.validationMessage;
    return 'Valeur invalide.';
  };

  const verifierChamp = (champ) => {
    const groupe = champ.closest('.form-group');
    const valide = champ.checkValidity();
    champ.classList.toggle('invalide', !valide);
    champ.setAttribute('aria-invalid', String(!valide));
    if (groupe) {
      groupe.classList.toggle('en-erreur', !valide);
      let erreur = groupe.querySelector('.form-erreur[data-client]');
      if (!erreur) {
        erreur = document.createElement('p');
        erreur.className = 'form-erreur';
        erreur.dataset.client = '';
        groupe.appendChild(erreur);
      }
      erreur.textContent = valide ? '' : messageErreur(champ);
    }
    return valide;
  };
  window.verifierChamp = verifierChamp;

  $$('[data-identique]').forEach((confirmation) => {
    const original = $(confirmation.dataset.identique);
    const controler = () => confirmation.setCustomValidity(
      confirmation.value && confirmation.value !== original.value ? 'Les deux mots de passe ne correspondent pas.' : '');
    confirmation.addEventListener('input', controler);
    original.addEventListener('input', controler);
  });

  $$('form[data-valider]').forEach((formulaire) => {
    formulaire.noValidate = true;
    const champs = () => $$('input, select, textarea', formulaire)
      .filter((c) => !c.disabled && c.type !== 'hidden' && !c.closest('[hidden]'));

    champs().forEach((champ) => {
      champ.addEventListener('blur', () => { if (champ.value !== '' || champ.classList.contains('invalide')) verifierChamp(champ); });
      champ.addEventListener('input', () => { if (champ.classList.contains('invalide')) verifierChamp(champ); });
    });

    formulaire.addEventListener('submit', (e) => {
      const invalides = champs().filter((c) => !verifierChamp(c));
      if (invalides.length) {
        e.preventDefault();
        invalides[0].focus();
        window.afficherToast(`Veuillez corriger ${invalides.length} champ${invalides.length > 1 ? 's' : ''}.`, 'danger');
        return;
      }
      // Empêche le double envoi
      const bouton = e.submitter || formulaire.querySelector('[type="submit"]');
      if (bouton) {
        setTimeout(() => {
          bouton.disabled = true;
          bouton.innerHTML = '<span class="material-symbols-outlined">progress_activity</span> Envoi…';
        }, 0);
      }
    });
  });

  /* ===========================================================================
     8. SÉLECTION DE FICHIERS AVEC APERÇU (les fichiers restent dans le champ)
     <input type="file" data-apercu="#grille" data-max="8">
     =========================================================================== */
  $$('input[type="file"][data-apercu]').forEach((entree) => {
    const grille = $(entree.dataset.apercu);
    const zone = entree.closest('.zone-depot');
    const max = parseInt(entree.dataset.max || '8', 10);
    const deja = parseInt(entree.dataset.existants || '0', 10);
    let selection = new DataTransfer();

    const rendre = () => {
      grille.innerHTML = '';
      Array.from(selection.files).forEach((fichier, i) => {
        const vignette = document.createElement('div');
        vignette.className = 'apercu';
        if (fichier.type.startsWith('image/')) {
          const img = document.createElement('img');
          img.alt = fichier.name;
          img.src = URL.createObjectURL(fichier);
          vignette.appendChild(img);
        } else {
          const bloc = document.createElement('div');
          bloc.className = 'apercu-fichier';
          bloc.innerHTML = '<span class="material-symbols-outlined">movie</span>';
          bloc.append(fichier.name.slice(0, 22));
          vignette.appendChild(bloc);
        }
        const retirer = document.createElement('button');
        retirer.type = 'button';
        retirer.setAttribute('aria-label', 'Retirer ' + fichier.name);
        retirer.innerHTML = '<span class="material-symbols-outlined">close</span>';
        retirer.addEventListener('click', () => {
          const nouvelle = new DataTransfer();
          Array.from(selection.files).forEach((f, j) => { if (j !== i) nouvelle.items.add(f); });
          selection = nouvelle;
          entree.files = selection.files;
          rendre();
        });
        vignette.appendChild(retirer);
        grille.appendChild(vignette);
      });
      grille.dispatchEvent(new Event('change'));
    };

    const ajouter = (fichiers) => {
      Array.from(fichiers).forEach((f) => {
        if (deja + selection.files.length >= max) {
          window.afficherToast(`Maximum ${max} fichier(s).`, 'danger');
          return;
        }
        selection.items.add(f);
      });
      entree.files = selection.files;
      rendre();
    };

    entree.addEventListener('change', () => {
      const nouveaux = Array.from(entree.files).filter((f) => !Array.from(selection.files).some((s) => s.name === f.name && s.size === f.size));
      entree.files = selection.files; // restaure la sélection précédente avant ajout
      ajouter(nouveaux);
    });

    if (zone) {
      ['dragenter', 'dragover'].forEach((t) => zone.addEventListener(t, (e) => { e.preventDefault(); zone.classList.add('survol'); }));
      ['dragleave', 'drop'].forEach((t) => zone.addEventListener(t, (e) => { e.preventDefault(); zone.classList.remove('survol'); }));
      zone.addEventListener('drop', (e) => { if (e.dataTransfer.files.length) ajouter(e.dataTransfer.files); });
    }
  });

  /* ===========================================================================
     9. GALERIE DE LA FICHE BIEN
     =========================================================================== */
  const galerie = $('[data-galerie]');
  if (galerie) {
    const principale = $('[data-galerie-principale]', galerie);
    const vignettes = $$('[data-galerie-vignette]', galerie);
    const compteur = $('[data-galerie-compteur]', galerie);
    let index = 0;
    const afficher = (i) => {
      if (!vignettes.length) return;
      index = (i + vignettes.length) % vignettes.length;
      principale.src = vignettes[index].dataset.grande;
      vignettes.forEach((v, j) => v.classList.toggle('active', j === index));
      if (compteur) compteur.textContent = `${index + 1} / ${vignettes.length}`;
    };
    vignettes.forEach((v, i) => v.addEventListener('click', () => afficher(i)));
    const prec = $('[data-galerie-precedent]', galerie);
    const suiv = $('[data-galerie-suivant]', galerie);
    if (prec) prec.addEventListener('click', () => afficher(index - 1));
    if (suiv) suiv.addEventListener('click', () => afficher(index + 1));
    galerie.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') afficher(index - 1);
      if (e.key === 'ArrowRight') afficher(index + 1);
    });
  }

  /* ===========================================================================
     10. CAPTATION GPS RÉELLE (agent terrain)
     <div data-gps data-lat="…" data-lng="…" data-rayon="300"> avec champs
     latitude_agent / longitude_agent, bouton [data-gps-capter], affichage [data-gps-*]
     =========================================================================== */
  $$('[data-gps]').forEach((bloc) => {
    const cible = { lat: parseFloat(bloc.dataset.lat), lng: parseFloat(bloc.dataset.lng) };
    const rayon = parseInt(bloc.dataset.rayon, 10);
    const form = bloc.closest('form');
    const champLat = $('[name="latitude_agent"]', form);
    const champLng = $('[name="longitude_agent"]', form);
    const cadran = $('[data-gps-cadran]', bloc);
    const distanceEl = $('[data-gps-distance]', bloc);
    const statut = $('[data-gps-statut]', bloc);
    const soumettre = $('[type="submit"]', form);

    const rad = (d) => (d * Math.PI) / 180;
    const distance = (a, b) => {
      const h = Math.sin(rad(b.lat - a.lat) / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(rad(b.lng - a.lng) / 2) ** 2;
      return Math.round(2 * 6371000 * Math.asin(Math.sqrt(h)));
    };

    const afficherStatut = (classe, icone, titre, texte) => {
      statut.className = 'alerte ' + classe;
      statut.innerHTML = `<span class="material-symbols-outlined">${icone}</span><div><strong>${titre}</strong>${texte}</div>`;
    };

    const capter = () => {
      if (!('geolocation' in navigator)) {
        afficherStatut('alerte-danger', 'location_off', 'Géolocalisation indisponible', 'Votre navigateur ne permet pas de capter la position.');
        return;
      }
      afficherStatut('alerte-info', 'satellite_alt', 'Acquisition du signal GPS…', 'Restez immobile quelques secondes.');
      navigator.geolocation.getCurrentPosition((pos) => {
        const ici = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        const d = distance(ici, cible);
        const ok = d <= rayon;
        champLat.value = ici.lat.toFixed(8);
        champLng.value = ici.lng.toFixed(8);
        distanceEl.textContent = d.toLocaleString('fr-FR') + ' m';
        cadran.className = 'gps-cadran ' + (ok ? 'ok' : 'ko');
        soumettre.disabled = !ok;
        afficherStatut(ok ? 'alerte-succes' : 'alerte-danger', ok ? 'check_circle' : 'wrong_location',
          ok ? 'Dans la zone de validation' : `Hors zone (> ${rayon} m)`,
          `Précision ± ${Math.round(pos.coords.accuracy)} m. ` + (ok ? 'Le rapport peut être soumis.' : 'Rapprochez-vous du bien puis recaptez.'));
      }, (err) => {
        const raisons = { 1: 'Autorisation refusée : autorisez la localisation pour ce site.', 2: 'Position indisponible.', 3: 'Délai dépassé, réessayez.' };
        afficherStatut('alerte-danger', 'location_off', 'Échec de la captation', raisons[err.code] || 'Erreur inconnue.');
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    };

    soumettre.disabled = true;
    $('[data-gps-capter]', bloc).addEventListener('click', capter);
  });
});
