# 🏗️ PROMPT CLAUDE — Refonte Front-End Complète de FasoZaka

> **Objectif :** Transformer les maquettes Stitch en un front-end PHP/CSS/JS natif, responsive, esthétique et fidèle aux maquettes. AUCUN backend.

---

## 1. PRÉSENTATION DU PROJET

**FasoZaka** est une plateforme immobilière et cadastrale certifiée du Burkina Faso (villes de Ouagadougou et Bobo-Dioulasso). C'est un projet académique d'examen d'ingénierie web PHP/MySQL.

### Concept clé
- Plateforme de publication et de consultation de biens immobiliers certifiés
- Système anti-courtage frauduleux (SEC-01 « Zéro Soupçon »)
- Vérification terrain par agents GPS (rayon max 300m)
- Visites vidéo des biens (validation sous 72h)
- Paiement sous séquestre inviolable (caution séparée du loyer)
- 5 profils utilisateurs : Visiteur, Client, Propriétaire, Agent terrain, Super-Admin

### Identité visuelle : « Sahel Modernism »
- Inspiration sahélienne avec modernisme numérique
- Palette : tons verts profonds, menthe, crème sable
- Typographie : **Plus Jakarta Sans** (titres) + **Inter** (corps)
- Design épuré avec cartes blanches, ombres subtiles, coins arrondis

---

## 2. STACK TECHNIQUE OBLIGATOIRE

> [!CAUTION]
> **RESPECTER STRICTEMENT cette stack. Aucune déviation autorisée.**

| Technologie | Usage |
|---|---|
| **PHP 8.2+** | Vues (templates), routage, `declare(strict_types=1)` |
| **CSS3 natif** | Styles, variables CSS custom, media queries, flexbox, grid |
| **JavaScript vanilla** | Interactions, navigation, modales, filtres |
| **Leaflet / OpenStreetMap** | Cartes (catalogue, fiche bien, missions agent, formulaire) |
| **Google Fonts** | Plus Jakarta Sans + Inter |
| **Material Symbols Outlined** | Icônes (Google Material) |

### ❌ INTERDIT
- **Aucun framework CSS** : pas de Bootstrap, Tailwind, Bulma, Foundation…
- **Aucun framework JS** : pas de React, Vue, Angular, jQuery, Alpine…
- **Aucune bibliothèque supplémentaire** (sauf Leaflet pour les cartes)
- Les maquettes Stitch utilisent Tailwind → les ignorer pour le code, s'en inspirer uniquement visuellement

---

## 3. STRUCTURE DU PROJET

```
c:\wamp64\www\fasozaka\
├── index.php                        ← Redirection → public/index.php
├── .env                             ← Config (NE PAS MODIFIER)
├── database/
│   └── fasozaka_schema.sql          ← Schéma BDD (LECTURE SEULE, référence)
├── public/
│   ├── index.php                    ← ROUTEUR PRINCIPAL (front-end)
│   └── assets/
│       ├── css/
│       │   ├── tokens.css           ← Variables globales (couleurs, typo, ombres)
│       │   ├── composants.css       ← Boutons, badges, cartes, formulaires
│       │   └── layout.css           ← Header, footer, grille, responsive
│       ├── js/
│       │   ├── app.js               ← Logique globale, navigation
│       │   ├── animations.js        ← Animations d'entrée, scroll
│       │   └── carte.js             ← Carte Leaflet/OSM
│       └── img/
│           ├── maquettes/           ← Screenshots PNG des maquettes Stitch
│           │   └── html/            ← Code HTML des maquettes Stitch
│           └── (images du site)
├── app/
│   └── Views/
│       ├── layouts/
│       │   └── base.php             ← Layout commun (header, footer, nav)
│       ├── public/
│       │   ├── accueil.php          ← E01 : Page d'accueil
│       │   ├── catalogue.php        ← E02 : Catalogue des biens
│       │   ├── fiche-bien.php       ← E03 : Fiche détaillée d'un bien
│       │   ├── actualites.php       ← E04 : Actualités foncières
│       │   ├── equipe.php           ← E05 : Équipe fondatrice
│       │   └── auth.php             ← E06 : Connexion / Inscription
│       ├── client/
│       │   ├── dashboard.php        ← E07 : Espace Client
│       │   ├── reservation.php      ← E08 : Consignation séquestre
│       │   └── recu.php             ← E09 : Reçu / Attestation séquestre
│       ├── agent/
│       │   ├── missions.php         ← E10 : Missions terrain
│       │   └── rapport.php          ← E11 : Rapport d'audit
│       ├── proprietaire/
│       │   ├── mes-biens.php        ← E12 : Gestion de mes biens
│       │   └── formulaire.php       ← E13 : Déposer une annonce
│       └── admin/
│           ├── dashboard.php        ← E14 : Console Super-Admin
│           └── audit-leads.php      ← E15 : Journal d'audit & leads
```

---

## 4. ROUTEUR (`public/index.php`)

Le routeur utilise `$_GET['page']` pour déterminer la vue et `$_GET['role']` pour le profil actif.

### Routes définies :

| Clé `page` | Vue PHP | Profil par défaut | Carte ? |
|---|---|---|---|
| `accueil` | `public/accueil.php` | visiteur | Non |
| `catalogue` | `public/catalogue.php` | visiteur | **Oui** |
| `fiche_bien` | `public/fiche-bien.php` | visiteur | **Oui** |
| `actualites` | `public/actualites.php` | visiteur | Non |
| `equipe` | `public/equipe.php` | visiteur | Non |
| `auth` | `public/auth.php` | visiteur | Non |
| `client_dashboard` | `client/dashboard.php` | client | Non |
| `client_reservation` | `client/reservation.php` | client | Non |
| `client_recu` | `client/recu.php` | client | Non |
| `agent_missions` | `agent/missions.php` | agent | **Oui** |
| `agent_rapport` | `agent/rapport.php` | agent | Non |
| `proprietaire_biens` | `proprietaire/mes-biens.php` | proprietaire | Non |
| `proprietaire_formulaire` | `proprietaire/formulaire.php` | proprietaire | **Oui** |
| `admin_dashboard` | `admin/dashboard.php` | admin | Non |
| `admin_audit` | `admin/audit-leads.php` | admin | Non |

### Liens internes
Tous les liens doivent suivre le format :
```
index.php?page=XXXX&role=YYYY
```

---

## 5. DESIGN SYSTEM — TOKENS CSS

### Palette chromatique sahélienne

| Variable CSS | Valeur | Usage |
|---|---|---|
| `--zk-vert-profond` | `#062B28` | Navbar, titres majeurs |
| `--zk-vert` | `#0B3B36` | Vert forêt, encadrements |
| `--zk-vert-survol` | `#0F4F48` | Survol surfaces sombres |
| `--zk-menthe` | `#8FC1B0` | Boutons d'action, accents |
| `--zk-menthe-survol` | `#7BB3A0` | Survol bouton menthe |
| `--zk-menthe-clair` | `#E4F1EC` | Pastilles, réassurance |
| `--zk-creme` | `#FBF8F3` | Fond de page (sable sahélien) |
| `--zk-blanc` | `#FFFFFF` | Cartes, conteneurs |
| `--zk-texte` | `#1B2B29` | Texte principal |
| `--zk-texte-doux` | `#5B6B68` | Sous-titres, secondaire |
| `--zk-succes` | `#2E7D5B` | Validé, actif |
| `--zk-danger` | `#B3382C` | Alerte, rejet |
| `--zk-alerte` | `#D9822B` | En attente |
| `--zk-info` | `#1D6F8A` | En cours |
| `--zk-etoile` | `#E0A526` | Notes et étoiles |
| `--zk-orange-money` | `#FF6600` | Orange Money |
| `--zk-moov-money` | `#0070BA` | Moov Money |

### Typographie
```css
/* Ajouter dans <head> de base.php */
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
```
```css
--zk-police: "Plus Jakarta Sans", "Inter", system-ui, sans-serif;
--zk-police-titre: "Plus Jakarta Sans", system-ui, sans-serif;
```

### Arrondis et ombres
```css
--zk-radius-sm: 6px;
--zk-radius-champ: 10px;
--zk-radius-carte: 16px;
--zk-radius-modale: 20px;
--zk-radius-pilule: 9999px;

--zk-ombre-sm: 0 2px 8px rgba(6, 43, 40, 0.04);
--zk-ombre: 0 4px 16px rgba(6, 43, 40, 0.07);
--zk-ombre-lg: 0 12px 32px rgba(6, 43, 40, 0.12);
```

---

## 6. MAQUETTES DE RÉFÉRENCE

Les maquettes Stitch sont disponibles dans le dossier `public/assets/img/maquettes/`.

### Fichiers disponibles (PNG = screenshot, HTML = code de référence Stitch)

| Écran | PNG | HTML |
|---|---|---|
| E01 — Page d'accueil | `E01_accueil.png` | `html/E01_accueil.html` |
| E02 — Catalogue | `E02_catalogue.png` | `html/E02_catalogue.html` |
| E04 — Actualités | `E04_actualites.png` | `html/E04_actualites.html` |

> **Important :** Les fichiers HTML des maquettes utilisent Tailwind CSS → ne pas copier le code tel quel. S'en inspirer pour la **structure visuelle**, les **sections**, les **couleurs** et les **composants**, puis recoder en CSS3 natif.

### Écrans dont les maquettes n'ont pas pu être téléchargées (reproduire à partir de la description)

Pour les écrans sans maquette téléchargée, s'inspirer de :
- La cohérence visuelle avec les 3 maquettes disponibles
- Les descriptions détaillées ci-dessous
- Le design system Sahel Modernism

---

## 7. DESCRIPTION DÉTAILLÉE DE CHAQUE ÉCRAN

### E01 — Page d'accueil (`public/accueil.php`)
**Maquette disponible ✅**

Sections à reproduire fidèlement :
1. **Hero section** avec titre impactant, sous-titre, barre de recherche rapide (ville, type, budget), et CTA
2. **Section « Biens vérifiés récents »** : grille de 6 cartes immobilières avec photo, badge de score, prix en XOF, localisation, typologie
3. **Section « Comment ça marche »** : 4 étapes illustrées (Publier → Vérifier → Visiter → Réserver)
4. **Section « Chiffres clés »** : statistiques (biens vérifiés, agents, quartiers, transactions)
5. **Section « Témoignages »** : 2–3 avis clients avec nom, photo, étoiles
6. **Section « Villes couvertes »** : Ouagadougou + Bobo-Dioulasso avec quartiers
7. **CTA final** : Invitation à déposer une annonce

### E02 — Catalogue des biens (`public/catalogue.php`)
**Maquette disponible ✅**

1. **Barre de filtres** : catégorie (appartement neuf/ancien, terrain), opération (location/vente), ville, quartier, budget min/max, standing, typologie
2. **Compteur de résultats** et tri (prix croissant/décroissant, date, score)
3. **Grille de cartes** : photo, badge statut, prix XOF, localisation, surface, typologie, score confiance
4. **Bouton flottant « Voir la carte »** : bascule entre vue liste et vue carte Leaflet
5. **Pagination**

### E03 — Fiche détaillée d'un bien (`public/fiche-bien.php`)
**Pas de maquette téléchargée — recréer à partir de la description**

1. **Galerie photos** : carousel avec vignettes, photo principale grande
2. **En-tête** : titre du bien, code ZK-XXXX, badge statut, score confiance
3. **Informations principales** : prix, surface, typologie, standing, quartier, ville
4. **Description complète** du bien
5. **Caractéristiques** : nombre de chambres, salles de bain, cuisine, parking, etc. (données JSON)
6. **Carte de localisation** : Leaflet avec marqueur GPS
7. **Section « Repères »** : points d'intérêt à proximité
8. **CTA** : « Réserver ce bien » (lien vers E08), « Demander une visite vidéo »
9. **Section agent vérificateur** : nom, date de vérification, rapport

### E04 — Actualités foncières (`public/actualites.php`)
**Maquette disponible ✅**

1. **Article épinglé** : grande carte avec image, badge type (communiqué/nouveau bien/alerte), titre, extrait
2. **Grille d'articles** : cartes avec miniatures, type, titre, date, auteur
3. **Filtres** : par type d'actualité
4. **Pagination**

### E05 — Équipe fondatrice (`public/equipe.php`)
**Pas de maquette téléchargée**

1. **Titre et mission** de FasoZaka
2. **Grille de membres** : photo (placeholder), nom, poste, biographie courte
3. **Section valeurs** : intégrité, transparence, inclusion
4. **Section gouvernance** : structure et organigramme simplifié

### E06 — Authentification (`public/auth.php`)
**Pas de maquette téléchargée**

1. **Formulaire double** : onglets Connexion / Inscription
2. **Connexion** : email, mot de passe, « Mot de passe oublié ? », bouton Connexion
3. **Inscription** : nom, prénom, email, téléphone, mot de passe, profil (client/propriétaire), checkbox CGU, bouton Inscription
4. **Design épuré** avec le logo FasoZaka
5. **Comportement démo** : simulation côté client (pas de vraie auth)

### E07 — Espace Client (`client/dashboard.php`)
**Pas de maquette téléchargée**

1. **En-tête personnalisé** : « Bienvenue, Amadou » avec avatar
2. **Cartes KPI** : réservations actives, visites vidéo en attente, montant séquestré
3. **Tableau « Mes réservations »** : code réservation, bien, montant, statut, date, actions
4. **Section « Visites vidéo »** : liste des visites planifiées/terminées avec statut validation (72h)
5. **Liens rapides** : vers catalogue, vers séquestre

### E08 — Consignation Séquestre (`client/reservation.php`)
**Pas de maquette téléchargée**

1. **Résumé du bien** : titre, code ZK, prix, photo miniature
2. **Formulaire de consignation** :
   - Montant de la caution (refundable)
   - Montant du premier loyer (transféré au propriétaire à la remise des clés)
   - **Distinction explicite caution ≠ loyer**
3. **Choix du moyen de paiement** : Orange Money / Moov Money (logos couleurs officielles)
4. **Numéro de téléphone** pour validation
5. **Bouton « Consigner sous séquestre »**
6. **Note légale** sur le séquestre inviolable

### E09 — Reçu Séquestre (`client/recu.php`)
**Pas de maquette téléchargée**

1. **Attestation officielle** style document imprimable
2. **Référence** : SEQ-2026-BF-XXXXX
3. **Détails** : montant caution, montant loyer, moyen de paiement, date, bien concerné
4. **Statut** : « Fonds bloqués en séquestre »
5. **Bouton « Télécharger PDF »** (simulé)
6. **QR Code** (placeholder)

### E10 — Missions Terrain Agent (`agent/missions.php`)
**Pas de maquette téléchargée**

1. **Tableau de bord agent** : missions assignées, missions en cours, missions terminées
2. **Liste des missions** : avec bien à vérifier, quartier, propriétaire, date limite
3. **Carte GPS** : Leaflet avec positions des biens à vérifier (marqueurs)
4. **Rayon GPS 300m** : cercle sur la carte indiquant la zone de validation
5. **Bouton « Démarrer vérification »** pour chaque mission

### E11 — Rapport d'audit Agent (`agent/rapport.php`)
**Pas de maquette téléchargée**

1. **Formulaire de rapport** :
   - Bien vérifié (auto-rempli)
   - Conformité (oui/non)
   - Photos prises sur site (upload simulé)
   - Vidéo visite (upload simulé)
   - Commentaires
   - Coordonnées GPS captées
2. **Validation GPS** : indicateur vert si ≤ 300m du bien, rouge si > 300m
3. **Bouton « Soumettre le rapport »**

### E12 — Gestion des biens Propriétaire (`proprietaire/mes-biens.php`)
**Pas de maquette téléchargée**

1. **En-tête** : nom du propriétaire, nombre de biens
2. **Cartes de biens** : photo, titre, code ZK, statut (brouillon/en attente/publié/réservé), prix, quartier
3. **Actions** par bien : modifier, archiver, voir fiche
4. **Section « Suivi des loyers »** : tableau des paiements reçus
5. **Bouton « Déposer un nouveau bien »** (→ E13)

### E13 — Formulaire de dépôt d'annonce (`proprietaire/formulaire.php`)
**Pas de maquette téléchargée**

1. **Formulaire multi-étapes** ou sections :
   - Informations générales (titre, description, catégorie, opération)
   - Localisation (ville, quartier, carte Leaflet pour pointer GPS, repères)
   - Caractéristiques (surface, typologie, standing, nombre de pièces, etc.)
   - Tarification (prix, caution)
   - Photos (upload multiple simulé, aperçu)
2. **Validation côté client** (champs requis, formats)
3. **Bouton « Commander un audit terrain »**
4. **Prévisualisation** de l'annonce

### E14 — Console Super-Admin (`admin/dashboard.php`)
**Pas de maquette téléchargée**

1. **Dashboard avec KPI** :
   - Total biens, biens en attente de modération, utilisateurs, agents actifs
   - Montant total séquestré, transactions du mois
2. **Graphiques** (simulés en CSS/SVG) : activité mensuelle, répartition par quartier
3. **Tableau « Biens en attente de validation »** : actions approuver/rejeter
4. **Tableau « Dernières inscriptions »**
5. **Section « Alertes SEC-01 »** : tentatives de courtage détectées

### E15 — Journal d'audit & Leads (`admin/audit-leads.php`)
**Pas de maquette téléchargée**

1. **Journal d'audit immuable** : tableau avec horodatage, action, utilisateur, IP, détails
2. **Section Leads** : contacts entrants, source, statut (nouveau/contacté/converti), actions
3. **Filtres** : par date, par type d'action, par utilisateur
4. **Export** (bouton simulé)

---

## 8. BASE DE DONNÉES (RÉFÉRENCE LECTURE SEULE)

Les 15 tables de la BDD FasoZaka — **NE PAS MODIFIER, NE PAS CONNECTER** :

| Table | Description |
|---|---|
| `utilisateurs` | Comptes (client, propriétaire, agent, admin) |
| `biens` | Biens immobiliers (titre, prix, GPS, statut, score) |
| `photos_biens` | Photos associées aux biens |
| `quartiers` | Quartiers (Ouagadougou, Bobo-Dioulasso) |
| `reservations` | Réservations séquestre |
| `paiements` | Paiements Mobile Money |
| `visites_video` | Visites vidéo planifiées/réalisées |
| `verifications` | Vérifications terrain par agents |
| `leads` | Contacts / prospects |
| `actualites` | Articles d'actualités |
| `membres_equipe` | Membres de l'équipe fondatrice |
| `consultations_biens` | Statistiques de consultation |
| `signalements` | Signalements anti-courtage |
| `relances` | Relances automatiques |
| `journal_actions` | Journal d'audit (SEC-01) |

**Utiliser ces noms de champs pour les données fictives** afin de faciliter l'intégration future du backend.

---

## 9. DONNÉES FICTIVES

Créer des données de démonstration **réalistes et cohérentes** pour le contexte burkinabè :

### Biens immobiliers (au moins 8–10)
```
- Villa Duplex R+1 Ouaga 2000 — 85 000 000 XOF — F4 — Haut Standing
- Appartement F3 Koulouba — 150 000 XOF/mois — Moyen Standing
- Terrain loti 600m² Zogona — 25 000 000 XOF — Terrain vide
- Studio meublé Gounghin — 75 000 XOF/mois — Économique
- Villa F5 Bindougousso Bobo — 55 000 000 XOF — Haut Standing
- Appartement F2 Patte d'Oie — 100 000 XOF/mois — Moyen Standing
- Terrain 400m² Tanghin — 18 000 000 XOF — Terrain vide
- Duplex F4 Somgandé — 200 000 XOF/mois — Haut Standing
```

### Utilisateurs fictifs
```
- Amadou Ouédraogo (Client)
- Fatimata Traoré (Propriétaire)
- Ibrahim Kaboré (Agent terrain)
- Mariam Sanou (Super-Admin)
```

### Quartiers
```
Ouagadougou: Ouaga 2000, Koulouba, Zogona, Gounghin, Patte d'Oie, Tanghin, Somgandé, Dassasgho
Bobo-Dioulasso: Bindougousso, Sarfalao, Konsa
```

### Images
Utiliser des placeholders de qualité :
- `https://picsum.photos/seed/fasozaka-1/800/500` (varier le seed : fasozaka-1, fasozaka-2, etc.)
- Ou des blocs CSS colorés en gradient comme placeholders
- Pour les avatars : `https://i.pravatar.cc/150?img=1` (varier img=1 à img=70)

---

## 10. EXIGENCES TECHNIQUES FRONT-END

### Responsive Design
- **Desktop** : ≥ 1024px — Grilles multi-colonnes, sidebar, tableaux complets
- **Tablette** : 768px – 1023px — Grilles 2 colonnes, menus adaptés
- **Mobile** : < 768px — 1 colonne, menu hamburger/tiroir, tableaux scrollables

### Navigation
- **Desktop** : navbar horizontale avec liens
- **Mobile** : menu tiroir (drawer) avec bouton hamburger
- **Barre de démo du jury** : barre fixe en haut permettant de basculer entre les 5 rôles

### Interactions à implémenter
- [x] Navigation entre toutes les pages
- [x] Menu hamburger mobile (ouvrir/fermer le drawer)
- [x] Onglets (Connexion/Inscription sur E06)
- [x] Filtres visuels sur le catalogue (E02)
- [x] Bouton flottant bascule carte/liste (E02)
- [x] Modales (confirmations, détails)
- [x] Formulaires avec validation HTML5 + JS
- [x] Tableaux de données avec tri visuel
- [x] Badges de statut colorés
- [x] Score de confiance visuel (barres, étoiles)
- [x] Bouton « Données réduites » (mode Sahel)
- [x] Animations d'entrée au scroll (subtiles)

### Images et visuels
- Utiliser des images de qualité (picsum.photos, pravatar.cc)
- Icônes : Material Symbols Outlined (Google Fonts)
- Pas de SVG inline complexe — utiliser des icônes Google
- Prévoir des placeholders pour les futures vraies photos

### Polices de caractères
```html
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
```
- **Plus Jakarta Sans** : titres, marque, éléments d'accroche (font-weight 600–800)
- **Inter** : corps de texte, paragraphes, tableaux (font-weight 400–600)

---

## 11. RÈGLES MÉTIER À REPRÉSENTER VISUELLEMENT

| Règle | Représentation |
|---|---|
| **Score de confiance** | Badge coloré 0–100 sur chaque bien (vert > 70, orange 40–70, rouge < 40) |
| **SEC-01 Anti-courtage** | Badge « ZK-SOUPÇON-ZÉRO » dans le footer, alertes dans l'admin |
| **Rayon GPS 300m** | Cercle sur la carte des missions agent |
| **Validation vidéo 72h** | Compteur ou indication « Sous validation (72h max) » |
| **Séquestre** | Icône cadenas, distinction visuelle caution ≠ loyer |
| **Code ZK-XXXX** | Code unique affiché sur chaque bien |
| **Mobile Money** | Logos Orange Money (#FF6600) et Moov Money (#0070BA) |
| **Statuts des biens** | Badges : brouillon, en_attente, publié, réservé, conclu, archivé |

---

## 12. CONTRAINTES ABSOLUES

> [!WARNING]
> **NE PAS FAIRE :**
> - ❌ Connexion à MySQL
> - ❌ Requêtes SQL
> - ❌ Code PHP serveur (APIs, authentification réelle, sessions serveur)
> - ❌ Modifier la base de données
> - ❌ Créer de nouvelles tables
> - ❌ Utiliser Bootstrap, Tailwind, jQuery, React, Vue…
> - ❌ Créer des fichiers hors de la structure existante
> - ❌ Modifier `.env` ou `database/`

> [!TIP]
> **À FAIRE :**
> - ✅ CSS3 natif avec variables custom (tokens.css)
> - ✅ Vanilla JS pour toutes les interactions
> - ✅ `declare(strict_types=1)` dans chaque fichier PHP
> - ✅ Données fictives en dur dans les vues PHP
> - ✅ Responsive (mobile-first recommandé)
> - ✅ Commentaires en français
> - ✅ Code propre, structuré, maintenable
> - ✅ Préparer le code pour l'intégration future du backend

---

## 13. MÉTHODE D'EXÉCUTION

1. **Lire** les fichiers `tokens.css`, `composants.css`, `layout.css` existants
2. **Lire** le fichier `base.php` (layout commun)
3. **Lire** les maquettes HTML dans `public/assets/img/maquettes/html/`
4. **Consulter** les screenshots PNG dans `public/assets/img/maquettes/`
5. **Implémenter** chaque page une par une, en commençant par :
   - E01 Accueil (maquette disponible)
   - E02 Catalogue (maquette disponible)
   - E06 Auth
   - E03 Fiche bien
   - E04 Actualités (maquette disponible)
   - E05 Équipe
   - E07 → E09 (Client)
   - E10 → E11 (Agent)
   - E12 → E13 (Propriétaire)
   - E14 → E15 (Admin)
6. **Tester** chaque page dans le navigateur
7. **Vérifier** le responsive sur mobile
8. **Corriger** les erreurs

---

## 14. LANCEMENT ET TEST

```
URL de base : http://localhost/fasozaka/public/index.php
Page d'accueil : http://localhost/fasozaka/public/index.php?page=accueil&role=visiteur
Catalogue : http://localhost/fasozaka/public/index.php?page=catalogue&role=visiteur
Client : http://localhost/fasozaka/public/index.php?page=client_dashboard&role=client
Admin : http://localhost/fasozaka/public/index.php?page=admin_dashboard&role=admin
```

Chaque page doit :
- Se charger sans erreur PHP
- Afficher le contenu conforme à la maquette
- Être navigable (liens fonctionnels)
- Être responsive (desktop, tablette, mobile)
- Avoir des interactions JS fonctionnelles

---

## 15. RÉSULTAT ATTENDU

À la fin de l'implémentation, je veux pouvoir :

1. ✅ Lancer `http://localhost/fasozaka/public/index.php` et voir une page d'accueil belle et professionnelle
2. ✅ Naviguer entre les 15 pages via le menu et la barre de rôles
3. ✅ Voir des données fictives réalistes sur chaque page
4. ✅ Tester les filtres, formulaires, modales, onglets
5. ✅ Vérifier le rendu sur smartphone (responsive)
6. ✅ Constater des polices élégantes (Plus Jakarta Sans + Inter)
7. ✅ Voir des images de qualité (placeholders)
8. ✅ Trouver un code propre, commenté, structuré et prêt pour le backend

**Commence maintenant par analyser les fichiers existants, puis implémente chaque page fidèlement aux maquettes et au design system Sahel Modernism.**
