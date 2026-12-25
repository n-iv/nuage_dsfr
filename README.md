# nuage_dsfr

Habillage [DSFR](https://www.systeme-de-design.gouv.fr/) (thèmes clair et sombre) et en-tête institutionnel à deux rangées pour Nextcloud, développé pour **Nuage**, le service de stockage et de partage de fichiers du ministère de l'Éducation nationale ([nuage.apps.education.fr](https://nuage.apps.education.fr)).

Application Nextcloud minimale : un manifeste, un listener, deux feuilles de style, un script. Aucun build, aucune dépendance, aucun état. Rien n'y est propre à Nuage, une autre administration la règle dans son `config.php`.

- Dépôt canonique : <https://gitlab.mim-libre.fr/varlotnicolas/nuage_dsfr>
- Miroir : <https://github.com/n-iv/nuage_dsfr>
- Licence : AGPL-3.0-or-later (voir `COPYING`)

## Aperçu

Nextcloud 33 sur nuage21 (septembre 2026) : bloc-marque, intitulé de service, actions libellées, barre de recherche DSFR et navigation textuelle des applications.

![Fichiers sur nuage21, thème clair, panneau latéral ouvert](docs/fichiers-nuage21.webp)

Les actions groupées reprennent le style DSFR (ici le bouton « Prolonger à 365 jours » sur les partages par lien) :

![Partages par lien, sélection multiple](docs/partages-par-lien-nuage21.webp)

Les previews servies dans Apparence et accessibilité sont de vraies captures de l'interface. Celle du thème système montre les deux thèmes d'un coup :

![Preview du thème système : clair et sombre séparés par une diagonale](img/theme-default.webp)

<table>
  <tr>
    <td><img src="img/theme-light.webp" alt="Thème clair"></td>
    <td><img src="img/theme-dark.webp" alt="Thème sombre"></td>
  </tr>
  <tr>
    <td><img src="img/theme-light-highcontrast.webp" alt="Thème clair à contraste élevé"></td>
    <td><img src="img/theme-dark-highcontrast.webp" alt="Thème sombre à contraste élevé"></td>
  </tr>
</table>

## Ce que fait l'app

- **Tokens DSFR** clair/sombre (et contrastes élevés) appliqués par-dessus les variables CSS de Nextcloud : couleurs, rayons, typographie Marianne.
- **Mire de connexion** et pages guest (flow client, mot de passe perdu, 2FA, erreurs) habillées.
- **En-tête à deux rangées** : rangée 1 = bloc-marque officiel (construit en HTML/CSS, comme le `fr-logo` du DSFR, à l'intitulé de l'administration) + intitulé de service (nom de l'instance, slogan) + actions ; rangée 2 = navigation textuelle des applications, à la manière du `fr-header` (cf. impots.gouv.fr). La barre de recherche DSFR prend la colonne droite de la rangée 1.
- **Pages publiques** (partages) : bloc-marque et intitulé, sans navigation.
- **Previews de thèmes** réels dans Apparence et accessibilité.
- **Masquages d'interface**, en option (`css/functional.css`) : ceux de l'exploitation de Nuage (sections de paramètres, menu contacts…), chargés en session uniquement. Cycle de vie distinct de l'habillage : ces sélecteurs, souvent positionnels, sont les premiers à casser aux montées de version.

La transformation de l'en-tête est **fail-open** : si le script ne peut pas s'appliquer, l'interface Nextcloud standard, habillée CSS, est conservée. Désactivation instantanée et sans reste : `occ app:disable nuage_dsfr`.

## Prérequis

- Être un service de l'État : le DSFR, la Marianne et le bloc-marque lui sont [réservés](https://www.systeme-de-design.gouv.fr/).
- Nextcloud 33 ou 34 (`min-version` et `max-version` dans `appinfo/info.xml`).
- **Fontes Marianne** servies par le serveur sous `/themes/<theme>/fonts/Marianne-{Regular,Medium,Bold}.woff2`, `<theme>` étant la clef `theme` de `config.php`. Elles ne sont **pas** dans ce dépôt : la Marianne est exclue de la licence MIT du DSFR (usage réservé à l'État). Ne jamais la commiter, seulement la référencer.
- Valeurs `theming` de l'instance, lues par le script (`occ theming:config …`) : `name` (intitulé de service), `slogan` (sous-titre, repli sur le nom d'hôte), `url` (cible du bloc-marque ; sur un nœud Global Scale, l'adresse du maître), `primary_color` (#000091), `background_color` (#F5F5FE), `productName`.
- Recommandé : `theming_customcss` désactivée (les règles DSFR y feraient doublon) et `firstrunwizard` désactivée.

## Réglages

Dans `config.php`, tous facultatifs. Sans eux, l'application habille Nextcloud, garde le logo du theming et ne masque rien.

```php
'theme' => 'monservice',                       // dossier des fontes Marianne
'nuage_dsfr.intitule' => ['Ministère', 'de l’Éducation', 'nationale'],
'nuage_dsfr.navigation_exclue' => ['photos'],
'nuage_dsfr.masquages' => true,
'nuage_dsfr.force_idp' => false,
'nuage_dsfr.force_dsfr' => false,
```

- `nuage_dsfr.intitule` : les lignes du bloc-marque, telles que les fixe la charte de l'administration. Vide, le logo du theming reste.
- `nuage_dsfr.navigation_exclue` : identifiants des applications qui restent actives sans figurer au menu.
- `nuage_dsfr.masquages` : charge `css/functional.css`. Ce sont les choix de Nuage, à relire avant de les reprendre.
- `nuage_dsfr.force_idp` : pour une instance où l'on entre par un fournisseur d'identité. La connexion sans mot de passe (WebAuthn) disparaît de la page de connexion et des paramètres, et le serveur la refuse (403), comme l'enregistrement d'une nouvelle clef. Les clefs déjà enregistrées restent en base et resservent si le réglage est retiré. Le formulaire par mot de passe ne change pas, `hide_login_form` le masque.
- `nuage_dsfr.force_dsfr` : retire des paramètres le choix de la couleur et de l'arrière-plan, sans l'avis que Nextcloud affiche à la place. Les couleurs DSFR recouvrent déjà ce choix dans l'interface web, mais les clients mobiles et de bureau lisent encore la couleur de l'usager : `occ theming:config disable-user-theming yes` la leur retire.

Nextcloud sait déjà faire une partie de ces retraits, et plusieurs de ses réglages ferment aussi l’action côté serveur, ce qu’une feuille de style ne fait pas. À préférer :

| À retirer | Réglage de Nextcloud |
|---|---|
| Suppression définitive dans la corbeille | `'files.trash.delete' => false` |
| Profil, organisation, fonction, titre | `'profile.enabled' => false` |
| Choix de la langue et de la région | `force_language`, `force_locale` |
| Modification du nom et de l'adresse | `'allow_user_to_change_display_name' => false` |
| Authentification sans mot de passe | `'auth.webauthn.enabled' => false`, qui retire l'interface sans fermer les routes : `nuage_dsfr.force_idp` fait les deux |
| Flux personnels | `occ config:app:set workflowengine user_scope_disabled --value true --type boolean` |
| Couleur et arrière-plan de l'usager | `occ theming:config disable-user-theming yes` |

« Prolonger », dans les partages par lien, suit la durée par défaut de l'instance (`shareapi_default_expire_date` et `shareapi_expire_after_n_days`) et n'apparaît pas sans elle.

## Installation

Chaque version a sa release, avec l'archive à installer et son empreinte, sur [mim-libre](https://gitlab.mim-libre.fr/varlotnicolas/nuage_dsfr/-/releases) et sur [GitHub](https://github.com/n-iv/nuage_dsfr/releases). Le numéro suit la version de Nextcloud visée. Les archives « Source code » que les forges ajoutent d'elles-mêmes ne s'installent pas telles quelles.

```bash
tar -xzf nuage_dsfr-v<version>.tar.gz -C /chemin/nextcloud/apps/
chown -R www-data:www-data /chemin/nextcloud/apps/nuage_dsfr
sudo -u www-data php occ app:enable nuage_dsfr
```

Kill-switch : `occ app:disable nuage_dsfr` (retour instantané à l'interface standard, ou à `theming_customcss` si elle est encore active).

Le numéro de version de `appinfo/info.xml` sert de cache-busting des URL css/js : le bumper à chaque changement visible.

## Architecture

- `lib/` : enregistre un listener sur `BeforeTemplateRenderedEvent` (pages en session et pages publiques) et `BeforeLoginTemplateRenderedEvent` (mire). Le script d'en-tête est injecté en `<script async>` depuis le `<head>` avec le nonce CSP (la file `addScript` s'exécute après les bundles Vue, trop tard pour éviter un en-tête à moitié vide entre deux pages) ; repli fail-open sur `addScript` si le gestionnaire de nonce (classe privée) change.
- `css/dsfr.css` : tokens clair/sombre, mire (Section 3), en-tête rangée 1 (Section 4), en-tête deux rangées et barre de recherche (Section 4bis, gardée par la classe body `dsfr-header-ready`), pages publiques (4ter), previews de thèmes (Section 11).
- `css/functional.css` : masquages d'interface, en session et sur réglage (`nuage_dsfr.masquages`).
- `img/` : previews de thèmes `theme-{id}.webp`, captures réelles de l'interface à régénérer à chaque évolution visible (elles servent aussi d'illustration au README). Servies avec un `?v=` manuel à incrémenter (pas de cache-busting par version d'app sur ces URL).
- `docs/` : captures pour le README, exclues de l'archive.
- `js/dsfr-header.js` : construit le bloc-marque et l'intitulé de service (`OC.theming.name`, `window._theme.slogan`), puis la navigation textuelle en **lisant** l'état initial serveur (`#initial-state-core-apps`, repli sur le menu Vue) sans jamais modifier le menu d'applications. Les libellés d'actions (« Notifications », « Mon compte »…) sont du contenu généré CSS : aucun nœud inséré dans le DOM Vue. Exception assumée : `projectSearch()` **déplace** (sans cloner) le champ de recherche local de la sidebar (`NcAppNavigationSearch`) dans la colonne droite de l'en-tête ; le nœud reste réactif pour Vue, un jalon marque l'origine pour restitution (mobile, ou re-rendu Vue qui recrée un champ côté sidebar), observateur sur `body`. Un `position:fixed` depuis la sidebar n'est pas peint au-dessus du header (confinement d'empilement) : le déplacement est le seul chemin. Sans champ local, la barre unifiée, habillée pareil, sert de repli.

## Recette à chaque montée de version Nextcloud

1. Relever `max-version` dans `appinfo/info.xml`, bumper la version.
2. Dérouler : en-tête deux rangées (offset du contenu, libellés de nav), libellés des actions (hover/focus, popovers notifications/compte ancrés), barre de recherche DSFR (modale globale au clic ; sur Fichiers la recherche locale s'ouvre dans la sidebar), marges du conteneur (en-tête, nav et contenu alignés ; « Aide en ligne », iframe `app-external`, reste pleine largeur via la classe `app-<id>` du conteneur), trois populations de thème (clair explicite, sombre explicite, système + OS sombre) plus les deux contrastes élevés, mire, modales, états des boutons ; page Apparence : cinq previews non déformés, section « Paramètres de la barre de navigation » absente, sections voisines intactes.
3. Points de fragilité connus, marqués `[VERIF]` dans les sources :
   - le placement du contenu suit `--header-height`, publiée à la hauteur totale du chrome (rangées 1+2) quand le bandeau est actif ; la rangée 1 se dimensionne via `--dsfr-row1-height` ; la bascule `:root` repose sur `:has()` ;
   - l'extraction des libellés du menu (`.app-menu-entry__label`, repli `aria-label`/`title`) ;
   - le seuil mobile (bandeau retiré < 1024 px) ;
   - le z-index du bandeau (1999) sous le header et ses popovers ;
   - les crochets des libellés d'actions : `#assistant button` (Vue 3 monte le bouton dans le div créé par assistant.js), `#notifications`/`#user-menu` + `.header-menu__trigger` ; la syntaxe `content: "…" / ""` ;
   - la barre de recherche : `#unified-search` est le div `.header-menu` ; barres posées en absolu dans le header-end (jamais en `flex-basis: 100%`) ; le carré Bleu France de la barre unifiée repose sur `.button-vue__wrapper` ; le champ local projeté repose sur `.app-navigation__search` ;
   - les masquages de `functional.css` (« Check this still works at every upgrade! ») ;
   - les previews de thèmes : `.theming__preview--{id}` et `background-image` inline posé par `ThemePreviewItem.vue` (l'override `!important` est le seul mécanisme qui le bat).

## Sécurité

Le code de la version 34.0.6 est passé à l'analyse statique (Checkmarx, décembre 2026), sans vulnérabilité. Le seul signalement, l'absence d'en-tête HSTS, ne concerne pas l'application, car cet en-tête est posé par le serveur web et Nextcloud contrôle lui-même sa présence dans les avertissements de la Vue d'ensemble.

## Développement

```bash
make lint          # php -l, forme des feuilles CSS
make dist          # archive au format appstore et son empreinte, dans build/
make deploy-local  # copie l'archive dans ../appli/apps/ (déploiement Ansible de Nuage)
```

Pour publier : bumper `appinfo/info.xml` et `publiccode.yml`, remplir `CHANGELOG.md`, commiter, puis poser et pousser le tag `v<version>` sur mim-libre. La release de mim-libre se fait seule (`.gitlab-ci.yml`). Le miroir GitHub reçoit le commit et le tag, mais pas la release, que crée `make release`.

Un commit par correctif, `CHANGELOG.md` tenu à jour, version bumpée dans `appinfo/info.xml` uniquement.
