# Plugin Deezer

Parcourez Deezer depuis Jeedom et lancez la musique sur vos Echo Amazon.

Le plugin affiche le catalogue Deezer (vos playlists, les nouveautés, les tops, les genres, les mixes, la recherche). Quand vous choisissez quelque chose, il relit son nom exact chez Deezer et envoie la bonne phrase à votre Echo, par la **Commande Texte** du plugin Alexa. C'est l'Echo qui lit Deezer elle-même.

- Rien n'est exposé sur Internet : pas de port à ouvrir, pas de serveur à installer.
- Pas de démon, pas de dépendance.
- Pas de compte développeur Deezer nécessaire.

## Prérequis

- **Plugin Alexa** (Alexa Premium, `alexaapiv2`) installé et fonctionnel, avec la commande « Commande Texte » sur vos Echo.
- Dans l'**appli Alexa** : skill **Deezer** activée et liée à votre compte Deezer. Mettre Deezer en service musical par défaut est conseillé (Paramètres › Musique et podcasts › Services par défaut).
- Un compte Deezer dont les playlists que vous voulez voir sont **publiques**.

## Installation

1. Ajoutez le plugin depuis GitHub : utilisateur `anthopocket`, dépôt `jeedom_deezer`, branche `beta` (ou `Stable` quand elle existe).
2. Activez le plugin.

## Configuration du plugin

### Compte Deezer

**ID utilisateur Deezer** : le nombre à la fin de l'adresse de votre profil, par exemple `deezer.com/fr/profile/123456789`. Il sert à afficher vos playlists, albums, artistes et titres favoris.

L'API publique de Deezer ne voit que ce qui est **public** sur votre profil. Une playlist privée n'apparaîtra pas.

### Phrases envoyées à Alexa

Chaque action envoie une phrase à l'Echo, comme si vous lui parliez. Toutes sont modifiables, par exemple si Alexa comprend mal une formulation. Laissez un champ vide pour garder la phrase par défaut.

| Action | Phrase par défaut |
|---|---|
| Titre | `joue {titre} de {artiste} sur Deezer` |
| Album | `joue l'album {titre} de {artiste} sur Deezer` |
| Artiste | `joue {artiste} sur Deezer` |
| Playlist | `joue la playlist {titre} sur Deezer` |
| Ma playlist | `joue ma playlist {titre} sur Deezer` |
| Mix Deezer | `joue le mix {titre} sur Deezer` |
| Flow | `joue mon Flow sur Deezer` |
| Coups de cœur | `joue mes coups de cœur sur Deezer` |
| Pause / Reprendre | `pause` / `reprends la musique` |
| Suivant / Précédent | `chanson suivante` / `chanson précédente` |
| Aléatoire / désactiver | `active la lecture aléatoire` / `désactive la lecture aléatoire` |
| Répéter / désactiver | `active la répétition` / `désactive la répétition` |
| Ajout pour un groupe | `sur {groupe}` |

Astuce : pour trouver une formule qui marche, tapez-la d'abord dans la « Commande Texte » d'une Echo dans le plugin Alexa, puis reportez-la ici.

Le titre est nettoyé avant l'envoi : « (Remastered 2011) », « [Live] » ou « - Radio Edit » sont retirés, car Alexa les comprend mal.

## Équipement : où jouer

Un seul équipement suffit (par exemple « Musique »).

Dans la rubrique **Où jouer**, cochez les Echo et les groupes du plugin Alexa à proposer :

- **Echo** : une enceinte qui a une Commande Texte (Echo RDC, Echo Spot…).
- **Groupe** : un groupe multipièce sans Commande Texte (Partout…). Un champ permet d'écrire son nom exact dans l'appli Alexa ; vide, le nom de l'équipement est repris sans le mot « Alexa ».

Le **premier coché** est utilisé par défaut, et par les scénarios.

### Jouer sur plusieurs Echo à la fois

Deezer n'accepte qu'**un seul flux à la fois par compte** : lancer sur deux Echo séparément coupe la première. Pour jouer partout en même temps, synchronisé, il faut un **groupe audio multipièce** Alexa :

- souvent créé d'office (« Partout ») ;
- sinon, dans l'appli Alexa : Appareils › + › Combiner des haut-parleurs › **Musique multipièce**.

Cochez ce groupe dans l'équipement. La musique est alors demandée à la première Echo cochée, avec « sur Partout » à la fin de la phrase, et le volume utilise le réglage du groupe.

Si Alexa ne trouve pas le groupe, essayez « dans {groupe} » à la place de « sur {groupe} » dans la configuration du plugin.

## Le widget

Style appli de streaming, sombre, avec une barre de navigation en bas et un mini-lecteur.

Le mini-lecteur affiche le temps écoulé et la durée du titre, avec une barre de progression. Le temps avance seul dans le widget.

- **Accueil** : Flow, Coups de cœur, mes playlists, nouveautés, top titres, top albums, playlists du moment, top artistes, top mixes.
- **Explorer** : tous les genres (nouveautés, tops, artistes et mixes du genre) et tous les mixes Deezer.
- **Rechercher** : recherche pendant la frappe, filtres Tout / Titres / Artistes / Albums / Playlists / Mixes.
- **Ma musique** : mes playlists, albums, artistes, titres coups de cœur et titres les plus écoutés.
- **Pages** album, playlist, artiste (titres populaires, discographie, artistes similaires, playlists, mix) et mix, avec un gros bouton Lecture.
- **Mini-lecteur** : précédent, lecture / pause, suivant ; la flèche ouvre aléatoire, volume − / + et répéter.

Un appui sur un titre le lance ; un appui sur une pochette ouvre sa page ; le bouton rond ▶ lance directement.

### Choisir l'enceinte

Le nom de l'Echo, en haut, est un **sélecteur** : Echo RDC, Echo Spot, Partout… Le choix est mémorisé sur chaque écran (la tablette et le téléphone peuvent viser des enceintes différentes).

Si de la musique joue quand vous changez d'enceinte, elle est **basculée** : pause sur l'ancienne, puis la même lecture relancée sur la nouvelle. La reprise se fait au début du titre ou de la playlist, car Alexa ne donne pas la position de lecture.

### Aléatoire et Répéter

Ce sont des interrupteurs : le bouton s'allume quand c'est actif, un deuxième appui désactive.

## Tuile pour le plugin Tuiles

Le plugin **Tuiles** propose une tuile **Deezer** (Fonction › Deezer) : lecteur animé (pochette floutée en fond, vinyle qui tourne, égaliseur), Flow, Coups de cœur, onglets, grille de pochettes, pages et recherche avec filtres. Choisissez l'équipement Deezer : les infos « En cours » et « Pochette » sont reprises toutes seules. Le sélecteur d'enceinte et la bascule fonctionnent comme dans le widget.

## Commandes (scénarios)

| Commande | Type | Rôle |
|---|---|---|
| En cours | info | Dernière lecture lancée depuis Jeedom (« titre - artiste ») |
| État | info | playing / paused / idle : lecture, pause ou arrêt (estimé, voir Limites) |
| Position | info | Temps écoulé en secondes au dernier changement |
| Durée | info | Durée du titre en secondes (0 si inconnue : playlist, album, radio) |
| Pochette | info | Adresse de la pochette |
| Jouer | action message | Cherche chez Deezer et lance le premier résultat exact |
| Pause, Reprendre, Suivant, Précédent | action | Contrôle de l'Echo |
| Volume +, Volume − | action | ± 10 % par le réglage de volume du plugin Alexa |
| Volume | action slider | Volume 0 à 100 |
| Aléatoire, Aléatoire off, Répéter, Répéter off | action | Modes de lecture |
| Flow, Coups de cœur | action | Lancement direct |

Les commandes des scénarios agissent sur la première enceinte cochée dans l'équipement.

### Commande Jouer

Préfixes possibles dans le message :

| Message | Lance |
|---|---|
| `playlist:Chill` | une playlist (les vôtres sont cherchées en premier) |
| `album:Discovery` | un album |
| `artiste:Daft Punk` | un artiste |
| `mix:Rap français` | un mix Deezer |
| `titre:One More Time` ou `One More Time` | un titre |
| `flow` | votre Flow |
| `coups de coeur` | vos coups de cœur |

## Limites

- **Pas de création ni de modification de playlist** : Deezer n'accepte plus de nouvelles applications développeur, et ces actions demandent une connexion OAuth. Créez vos playlists dans l'appli Deezer et rendez-les publiques : elles apparaissent dans le plugin.
- **Flow et playlists privées** : invisibles dans le plugin (connexion OAuth nécessaire). Le Flow se lance quand même, directement par Alexa.
- **Podcasts** : non proposés, la skill Deezer d'Alexa ne lit pas les podcasts.
- **« En cours »** indique ce que Jeedom a lancé. Un changement à la voix n'y apparaît pas, et l'état lecture / pause n'est pas connu du plugin.
- **Délai** : 2 à 4 secondes entre le clic et la musique, le temps qu'Amazon interprète la phrase, comme une demande à la voix. Le log en mode debug indique le temps d'envoi à Alexa.

## Dépannage

Ouvrez le log **deezer** (Analyse › Logs), en mode info ou debug. Chaque envoi y est écrit avec l'enceinte visée et la phrase exacte, par exemple :

`[Musique] [Echo Spot via [Multimédia et Communication][Echo Spot][Commande Texte]] -> « joue la playlist Chill sur Deezer »`

- **Alexa dit qu'elle ne trouve pas** : vérifiez la phrase dans le log, essayez-la dans la Commande Texte du plugin Alexa, puis ajustez-la dans la configuration.
- **Une rubrique de « Ma musique » est vide** : elle est probablement privée sur votre profil Deezer.
- **Le sélecteur n'a qu'un seul choix** : cochez les Echo et groupes dans l'équipement, sauvegardez, puis rechargez la page (Ctrl + F5).
