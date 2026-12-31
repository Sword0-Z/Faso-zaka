/**
 * FasoZaka — Cartographie Leaflet / OpenStreetMap
 * carte.js (chargé uniquement sur les pages avec carte)
 *
 * Les données proviennent de la base, transmises par les vues PHP dans des
 * blocs <script type="application/json">.
 */

(function () {
  'use strict';

  if (typeof L === 'undefined') return;

  const OUAGA = [12.3714, -1.5197];

  const lireJson = (id) => {
    const bloc = document.getElementById(id);
    if (!bloc) return null;
    try { return JSON.parse(bloc.textContent); } catch (e) { return null; }
  };

  const creerCarte = (id, options = {}) => {
    const carte = L.map(id, { scrollWheelZoom: false }).setView(options.centre || OUAGA, options.zoom || 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap',
    }).addTo(carte);
    // La molette n'est active qu'après un clic, pour ne pas bloquer le défilement de la page
    carte.on('click', () => carte.scrollWheelZoom.enable());
    carte.on('mouseout', () => carte.scrollWheelZoom.disable());
    return carte;
  };

  const iconeHtml = (html) => L.divIcon({ className: 'zk-icone', html, iconSize: null });
  const echapper = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /** Cadre la carte sur des points ; si Ouaga et Bobo sont mélangés, priorité à Ouagadougou. */
  const cadrer = (carte, points) => {
    let p = points.map((x) => L.latLng(x[0], x[1]));
    const ouaga = p.filter((x) => x.lng > -2.5);
    if (ouaga.length && ouaga.length < p.length) p = ouaga;
    if (p.length) carte.fitBounds(L.latLngBounds(p).pad(0.25), { maxZoom: 15 });
  };

  /* ===========================================================================
     1. CATALOGUE : marqueurs de prix des biens trouvés + bascule liste / carte
     =========================================================================== */
  const initCatalogue = () => {
    const biens = lireJson('donnees-biens');
    const conteneur = document.getElementById('carte-catalogue');
    if (!conteneur || !biens) return;

    const carte = creerCarte('carte-catalogue');
    biens.forEach((b) => {
      L.marker([b.lat, b.lng], { icon: iconeHtml(`<div class="marqueur-prix" data-marqueur="${b.id}">${echapper(b.prix_court)}</div>`), title: b.titre })
        .bindPopup(`<div class="popup-bien"><div>
            <span class="code-zaka">${echapper(b.code)}</span>
            <div class="popup-bien-titre">${echapper(b.titre)}</div>
            <div class="texte-xs texte-doux">${echapper(b.quartier)} · ${echapper(b.ville)}</div>
            <div class="popup-bien-prix">${echapper(b.prix)}</div>
            <a href="${echapper(b.url)}">Voir la fiche →</a></div></div>`, { maxWidth: 280 })
        .addTo(carte);
    });
    if (biens.length) cadrer(carte, biens.map((b) => [b.lat, b.lng]));

    // Survol d'une carte de bien → mise en avant du marqueur correspondant
    document.querySelectorAll('#catalogue-liste .bien-card').forEach((c) => {
      const marqueur = () => document.querySelector(`[data-marqueur="${c.dataset.id}"]`);
      c.addEventListener('mouseenter', () => { const m = marqueur(); if (m) m.classList.add('actif'); });
      c.addEventListener('mouseleave', () => { const m = marqueur(); if (m) m.classList.remove('actif'); });
    });

    document.querySelectorAll('[data-centrer-ville]').forEach((b) => b.addEventListener('click', () => {
      carte.flyTo(b.dataset.centrerVille.split(',').map(Number), 12);
    }));

    // Dispositions : grille, liste + carte, carte seule
    const catalogue = document.getElementById('catalogue');
    const flottant = document.getElementById('btn-bascule-carte');
    const changerVue = (vue) => {
      catalogue.dataset.vue = vue;
      document.querySelectorAll('#catalogue-vues [data-vue]').forEach((b) => b.classList.toggle('active', b.dataset.vue === vue));
      if (flottant) {
        flottant.innerHTML = vue === 'carte'
          ? '<span class="material-symbols-outlined">view_list</span> Voir la liste'
          : '<span class="material-symbols-outlined">map</span> Voir la carte';
      }
      setTimeout(() => carte.invalidateSize(), 60);
    };
    document.querySelectorAll('#catalogue-vues [data-vue]').forEach((b) => b.addEventListener('click', () => changerVue(b.dataset.vue)));
    if (flottant) {
      flottant.addEventListener('click', () => {
        changerVue(catalogue.dataset.vue === 'carte' ? (window.innerWidth >= 1024 ? 'mixte' : 'grille') : 'carte');
        window.scrollTo({ top: catalogue.offsetTop - 80, behavior: 'smooth' });
      });
    }
    changerVue(catalogue.dataset.vue || 'mixte');
  };

  /* ===========================================================================
     2. FICHE BIEN : position certifiée
     =========================================================================== */
  const initFiche = () => {
    const bien = lireJson('donnees-bien');
    if (!document.getElementById('carte-bien') || !bien) return;
    const centre = [bien.lat, bien.lng];
    const carte = creerCarte('carte-bien', { centre, zoom: 15 });
    L.circle(centre, { radius: 120, color: '#2E7D5B', weight: 1.5, fillColor: '#8FC1B0', fillOpacity: 0.18 }).addTo(carte);
    L.marker(centre, { icon: iconeHtml(`<div class="marqueur-prix actif">${echapper(bien.code)}</div>`) })
      .addTo(carte)
      .bindPopup(`<strong>${echapper(bien.titre)}</strong>`);
  };

  /* ===========================================================================
     3. MISSIONS AGENT : biens à vérifier + cercles de validation + position réelle
     =========================================================================== */
  const initMissions = () => {
    const donnees = lireJson('donnees-missions');
    if (!document.getElementById('carte-missions') || !donnees) return;
    const rayon = donnees.rayon;
    const missions = donnees.missions;
    const carte = creerCarte('carte-missions');
    const couches = {};

    missions.forEach((m, i) => {
      const centre = [m.lat, m.lng];
      L.circle(centre, { radius: rayon, color: m.urgent ? '#B3382C' : '#2E7D5B', weight: 1.5, dashArray: '6 6', fillColor: m.urgent ? '#B3382C' : '#8FC1B0', fillOpacity: 0.12 }).addTo(carte);
      const marqueur = L.marker(centre, { icon: iconeHtml(`<div class="marqueur-mission ${m.urgent ? 'urgent' : ''}"><span>${i + 1}</span></div>`) })
        .addTo(carte)
        .bindPopup(`<strong>${echapper(m.titre)}</strong><br><span class="code-zaka">${echapper(m.code)}</span><br><span class="texte-xs">Zone de validation : rayon ${rayon} m</span>`);
      couches[m.cle] = { marqueur, centre };
    });
    if (missions.length) cadrer(carte, missions.map((m) => [m.lat, m.lng]));

    // Position réelle de l'agent (si l'autorisation est accordée)
    if ('geolocation' in navigator) {
      let point = null;
      navigator.geolocation.watchPosition((pos) => {
        const ici = [pos.coords.latitude, pos.coords.longitude];
        if (!point) {
          point = L.marker(ici, { icon: iconeHtml('<div class="marqueur-agent"></div>'), zIndexOffset: 1000 }).addTo(carte).bindTooltip('Votre position');
        } else {
          point.setLatLng(ici);
        }
      }, () => { /* autorisation refusée : la carte reste utilisable */ }, { enableHighAccuracy: true, maximumAge: 30000 });
    }

    document.querySelectorAll('[data-mission-localiser]').forEach((b) => b.addEventListener('click', () => {
      const c = couches[b.dataset.missionLocaliser];
      if (!c) return;
      carte.flyTo(c.centre, 16);
      c.marqueur.openPopup();
      document.getElementById('carte-missions').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));
  };

  /* ===========================================================================
     4. FORMULAIRE PROPRIÉTAIRE : pointage GPS du bien
     =========================================================================== */
  const initFormulaire = () => {
    if (!document.getElementById('carte-formulaire')) return;
    const champLat = document.getElementById('champ-latitude');
    const champLng = document.getElementById('champ-longitude');
    const existant = champLat.value && champLng.value ? [parseFloat(champLat.value), parseFloat(champLng.value)] : null;
    const carte = creerCarte('carte-formulaire', { centre: existant || OUAGA, zoom: existant ? 16 : 13 });
    const marqueur = L.marker(existant || OUAGA, { draggable: true, icon: iconeHtml('<div class="marqueur-mission"><span>ZK</span></div>') }).addTo(carte);

    const majChamps = (latlng) => {
      champLat.value = latlng.lat.toFixed(8);
      champLng.value = latlng.lng.toFixed(8);
      champLat.dispatchEvent(new Event('change', { bubbles: true }));
    };
    const placer = (latlng, zoom) => { marqueur.setLatLng(latlng); carte.flyTo(latlng, zoom || carte.getZoom()); majChamps(L.latLng(latlng)); };

    marqueur.on('dragend', () => majChamps(marqueur.getLatLng()));
    carte.on('click', (e) => placer(e.latlng));

    const selectQuartier = document.getElementById('champ-quartier');
    if (selectQuartier) {
      selectQuartier.addEventListener('change', () => {
        const option = selectQuartier.selectedOptions[0];
        if (option && option.dataset.coord && !champLat.dataset.touche) placer(option.dataset.coord.split(',').map(Number), 15);
      });
    }
    marqueur.on('dragend', () => { champLat.dataset.touche = '1'; });
    carte.on('click', () => { champLat.dataset.touche = '1'; });

    document.addEventListener('formulaire:etape', () => setTimeout(() => carte.invalidateSize(), 80));

    const boutonPosition = document.getElementById('btn-ma-position');
    if (boutonPosition) {
      boutonPosition.addEventListener('click', () => {
        if (!('geolocation' in navigator)) { window.afficherToast('Géolocalisation indisponible sur cet appareil.', 'danger'); return; }
        boutonPosition.disabled = true;
        navigator.geolocation.getCurrentPosition((pos) => {
          boutonPosition.disabled = false;
          champLat.dataset.touche = '1';
          placer([pos.coords.latitude, pos.coords.longitude], 17);
          window.afficherToast(`Position captée (précision ± ${Math.round(pos.coords.accuracy)} m).`, 'succes');
        }, () => {
          boutonPosition.disabled = false;
          window.afficherToast('Position refusée ou indisponible : placez le repère à la main.', 'danger');
        }, { enableHighAccuracy: true, timeout: 20000 });
      });
    }
  };

  document.addEventListener('DOMContentLoaded', () => {
    initCatalogue();
    initFiche();
    initMissions();
    initFormulaire();
  });
})();
