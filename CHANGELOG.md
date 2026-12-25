# Changelog

Toutes les évolutions notables de nuage_dsfr. Le numéro de version suit la version de Nextcloud ciblée (33.0.8, 34.0.6) et sert de cache-busting des URL css/js.

## [34.0.7] - 2026-12-25

L'application ne contient plus rien de propre à Nuage : ce qui l'était se règle dans `config.php`. Sans aucun réglage, elle habille Nextcloud, garde le logo du theming et ne masque rien.

**Avant de mettre à jour une instance en 34.0.6**, poser `nuage_dsfr.intitule`, `nuage_dsfr.navigation_exclue` et `nuage_dsfr.masquages` (README, « Réglages »), que la 34.0.6 ignore. Sans elles, le bloc-marque et les masquages disparaissent.

- Bloc-marque : l'intitulé « Ministère de l'Éducation nationale » était écrit dans le script, il vient de `nuage_dsfr.intitule`. Sans intitulé, le logo du theming reste, à sa place dans l'en-tête.
- `functional.css` n'est chargée que si `nuage_dsfr.masquages` vaut `true`. Les masquages de l'organisation, de la fonction et du titre sont retirés, `profile.enabled` les couvre.
- Deux clefs nouvelles, éteintes par défaut. `nuage_dsfr.force_idp` retire et refuse la connexion sans mot de passe (WebAuthn), que `auth.webauthn.enabled` ne fait que cacher. `nuage_dsfr.force_dsfr` retire le choix de la couleur et de l'arrière-plan, sans l'avis « La personnalisation a été désactivée par votre administrateur ».
- Informations personnelles : le nom et l'adresse restent masqués quand `allow_user_to_change_display_name` les verrouille ; Nextcloud les rend alors en texte, sans l'identifiant visé jusqu'ici.
- Menu : l'exclusion de Photos vient de `nuage_dsfr.navigation_exclue` et vaut pour la navigation textuelle comme pour le menu d'origine. Celle d'Office est retirée, l'application se désactive.
- Marianne est cherchée dans le thème serveur de l'instance (clef `theme`), et non plus dans `/themes/nuage/`.
- Partages par lien : « Prolonger » reprend la durée par défaut de l'instance (`shareapi_expire_after_n_days`) au lieu de 365 jours, et n'est pas proposé si elle n'en a pas.
- Corbeille : « Supprimer définitivement » n'est plus retirée quand l'instance l'autorise.
- Menu Contacts, quand il est affiché : icône lisible et libellé, comme les autres actions.
- « Assistant Nuage » devient « Assistant » suivi du nom de l'instance.
- Nextcloud servi sous un sous-répertoire : l'avatar, l'icône de téléchargement et les vignettes de thème suivent.
- Une release avec l'archive installable accompagne chaque version, sur mim-libre et sur GitHub.

## [34.0.6] - 2026-12-01

- Informations personnelles : il ne reste que le fuseau horaire, avec l'image de profil et les détails du compte. « Langue » et « Paramètres régionaux » sont imposés par `config.php` (`force_language`, `force_locale`) et n'étaient plus que des champs vides ; le nom complet n'est pas modifiable et s'affiche dans le menu du compte ; le premier jour de la semaine suit la région. « À propos » n'est pas masqué par le thème : `'profile.enabled' => false` le retire du formulaire et ferme la page de profil. Sans `force_language` et `force_locale`, retirer le masquage des deux premiers : l'usager n'aurait plus où changer de langue.
- Corbeille : la suppression définitive par l'usager est interdite par la configuration (`'files.trash.delete' => false`, réglage natif présent en 33.0.8 et en 34) et n'est plus masquée par le thème. Le serveur la refuse (403, WebDAV et clients mobiles compris) et Fichiers retire de lui-même « Vider », « Supprimer définitivement » en lot et par ligne, et la touche Suppr ; le masquage de la 33.0.8 ne couvrait ni le menu de ligne ni la touche. Les masquages de `functional.css` sont retirés : sans ce réglage, ces entrées reviennent. Télécharger s'affiche dans la ligne, à côté de Restaurer, et le menu « … » disparaît : il ne portait plus que Télécharger et des actions sans objet sur un fichier supprimé (« Modifier avec Nextcloud Office » sur les .md et .pdf, « Convertir en » sur les documents). Dans la vue corbeille, le script ne laisse au menu que Restaurer et Télécharger (liste blanche ; l'entrée dans un dossier supprimé et les pastilles d'étiquettes ne changent pas). Les libellés ne s'affichent que si la liste fait au moins 1050px (panneau de navigation fermé) ; en dessous, et dans les navigateurs sans requêtes de conteneur, icône seule, libellé en infobulle et pour les lecteurs d'écran ; sous 512px, Nextcloud range les deux boutons dans « … ». La corbeille se reconnaît à la classe `dsfr-trashbin` que le script pose sur body tant qu'elle est la vue active : le message de purge automatique, le masquage de « Modifié » et les boutons ne dépendent plus de `:has()`, ignoré de Firefox ESR 115. Appuis privés de @nextcloud/files v4.
- Nextcloud 34 : la page Paramètres est devenue une appli Vue (`main#app-content-vue`, nav `.app-navigation` sans id) : toute la couche fonctionnelle des Paramètres de `functional.css` ne visait plus rien (profil, e-mail, téléphone, adresse, réseaux sociaux, mot de passe, 2FA, WebAuthn, entrées Assistant, Disponibilités, Flux, Office réapparaissaient). Règles réécrites sur `body#body-settings` et sur les ids stables `#account-property-*` (plus de `nth-child`), valides en 33 et en 34.
- Nextcloud 34 : le contenu des Paramètres passait sous l'en-tête (titre et bouton de dépli de la navigation cachés, barre de défilement horizontale) : le module CSS de SettingsApp annule la marge de `#content`, le parent reprend `margin-top: var(--header-height)` et `height: var(--body-height)`.
- Nextcloud 34 : la recherche unifiée a un nouveau markup (`search.unified-search-input > button.unified-search-input__button`), posé au centre de l'en-tête natif ; sans recherche locale il ne restait qu'une loupe nue. Barre fr-search-bar reconstruite sur ce markup, dans la même case que la barre 33.
- Nextcloud 34 : les panneaux d'en-tête (notifications, compte) étaient translucides (`--color-main-background-blur` sans flou) : fond plein `--dsfr-bg-default`.
- Nextcloud 34 : la navigation des Paramètres (nouveau `NcAppNavigation`) suit la même mécanique que les autres pages : repli mémorisé, tiroir dans la gouttière au-delà de 1848px (`body#body-settings` ajouté aux règles) ; son bouton de dépli était caché par le décalage de contenu corrigé ci-dessus.
- Nextcloud 34 : la colonne « Expire le » manquait au chargement direct de la vue « Partagés par lien » (l'en-tête de liste lit `activeView.columns` par un `shallowRef`, figé avant notre décoration) : la vue active est remplacée par un jumeau après décoration, ce qui force le recalcul (34 seulement).
- Nextcloud 34 (qualification de la 34.0.6) : quatre verrous des Paramètres ne tenaient plus. Notifications d'activité : le groupe « Agenda, contacts et tâches » était réapparu et « Partage » était masqué à sa place (le groupe a changé de rang, `tbody:nth-child(4)` ne le visait plus) ; il est ancré sur les ids de ses cases (`#calendar_email`…). Notifications : le réglage de son d'appel Talk était réapparu (les cases sont devenues des interrupteurs, classe `checkbox-radio-switch-switch`). Vie privée : « Qui a accès à vos données ? » était réapparu (la section ne porte plus `settings-section--limit-width`). Partage : le transfert de propriété était réapparu (le montage Vue fait disparaître `#files-personal-settings`), la section se reconnaît aux classes de module `_transferOwnership__*`. Règles valides en 33 et en 34.
- Ctrl+F : le cœur ouvre la recherche unifiée partout (écouteur global, chemins d'exception codés en dur). Dans un document ouvert (Texte, PDF, images), Ctrl+F est laissé au navigateur, qui fait sa recherche dans la page ; dans Fichiers, il met le focus dans le champ de recherche projeté dans l'en-tête, celui qui filtre la liste.
- Tutoriels et Assistance (app external) : l'iframe, laissée pleine largeur, calculait les marges de son propre fr-container sur le viewport et sa barre de défilement, son contenu dépassait d'une vingtaine de pixels de chaque côté ; elle est calée sur le conteneur DSFR élargi d'1rem, le contenu intérieur s'aligne sur le reste.
- Nav textuelle : l'app « Office » livrée par Nextcloud 34 est exclue (`/apps/office/`), comme Photos ; elle est aussi désactivée par le déploiement (`not_installed_apps_base`).
- Navigation repliée : le panneau apparaissait furtivement à chaque chargement et à chaque changement d'application (NcAppNavigation se monte toujours ouvert, notre fermeture arrivait après, animée). Le script pose `html.dsfr-nav-closed` dès son exécution quand la mémoire dit replié ; le CSS y impose l'état replié sans transition jusqu'à la fermeture réelle par NC, la première interaction ou 4 s (fail-open).
- Pages de partage public : un « Assistant Nuage » fantôme (icône + libellé, inerte) restait peint dans l'en-tête. Cause : la réservation pré-Vue de l'entrée assistant se déclenchait sur n'importe quel script de l'app (elle sert ses scripts de références de fichiers sur les pages publiques) alors que seul `assistant-main`, servi en session uniquement, crée `div#assistant`. Le test JS ne vise plus que `assistant-main` hors `body-public`, et la règle CSS est conditionnée à `dsfr-header-ready` comme les autres espaces réservés ; rien ne change en session (même instant de peinture).
- Essai : vue « Partagés par lien » avec une colonne « Expire le » triable (date la plus proche parmi les liens du fichier) et une action « Prolonger à 365 jours », en ligne et en lot, qui repousse tous les liens du fichier (API OCS ; appuis privés de @nextcloud/files v4) ; colonne Taille masquée dans cette vue.
- Visualiseur (PDF, images, vidéos) : bandeau de titre et marges du conteneur ramenés à la hauteur d'en-tête native (50px) au lieu des 144px du mode deux rangées ; le « chapeau » noir au-dessus des PDF disparaît.
- Essai : navigation de gauche repliée par défaut sur ordinateur, ouverte au bouton sandwich, état mémorisé dans le navigateur (localStorage) d'une page à l'autre.
- Essai : au-delà de 1848px de viewport, la navigation et le panneau latéral droit sortent dans les gouttières DSFR (esprit fr-sidemenu) ; le cadre de contenu garde les marges du conteneur et la liste de fichiers s'aligne sur l'en-tête.
- Panneaux dans les gouttières : les deux se déploient en tiroir, de sous le contenu vers l'extérieur (miroir du petit écran, où NC les déploie du bord vers l'intérieur) ; avant, fondu à gauche et glissement depuis la marge à droite.
- Pages de partage public : le pied de page (fixe, centré par translation chez NC) recevait la marge du conteneur DSFR en plus de son centrage, d'où un cadre décalé de deux marges et coupé à droite ; il est désormais calé sur la largeur du conteneur.
- Corbeille : la colonne « Supprimé par » n'est plus masquée (indispensable dans un dossier partagé) ; seule « Modifié » reste masquée pour laisser sa place au Nom dans le conteneur DSFR.
- Dépôt public sur gitlab.mim-libre.fr, miroir GitHub, archive de déploiement (`make dist`), licence AGPL-3.0.
- Menu compte : le bouton « Afficher le QR code pour se connecter à l'application mobile » n'est plus masqué (il l'était par erreur, et seulement sur la première page).
- Pages guest sans formulaire (« Compte connecté » en fin de login flow, erreurs) : couleur de texte posée sur `.guest-box` et ses paragraphes, boutons `a.button` habillés comme les autres.
- `functional.css` : retrait des trois masquages de la section « Mobile et bureau », qui n'existe plus (code mort).
- `dsfr-header.js` : surcharge de traduction (fr) du texte du dialogue QR code : « Scannez le code à l’aide du client mobile que vous souhaitez connecter ».

## [33.0.8] - 2026-08-27

- Corrections de régressions Nextcloud 33 (fil d'ariane de la corbeille, sections Notifications et Partage).
- Recherche locale projetée dans l'en-tête : observation de `body` (le `#content` servi est remplacé par Vue au montage).

## [33.0.7] - 2026-07-31

- Portage Nextcloud 33 : en-tête deux rangées, libellés d'actions, barre de recherche DSFR, previews de thèmes.
- Assistant retiré des paramètres personnels.

## [32.x] - juillet 2026

- Première version : tokens clair/sombre, mire de connexion, pages publiques, bloc-marque et navigation textuelle.
