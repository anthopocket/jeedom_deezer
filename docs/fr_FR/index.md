# Plugin Deezer

Parcourez Deezer depuis Jeedom et lancez la lecture sur vos Echo.
Les noms (titre, artiste, album, playlist) sont toujours relus chez Deezer, puis une phrase exacte est envoyée à la **Commande Texte** du plugin Alexa.
C'est l'Echo qui lit Deezer elle-même : rien n'est exposé sur Internet, pas de démon, pas de dépendance.

## Prérequis
- Dans l'appli Alexa : skill **Deezer** activée et liée à votre compte (idéalement Deezer en service musical par défaut).
- Le plugin Alexa (Alexa Premium) installé, avec la commande « Commande Texte » de chaque Echo.

## Configuration du plugin
- **ID utilisateur Deezer** : le nombre à la fin de l'adresse de votre profil (`deezer.com/fr/profile/123456789`).
  Vos playlists doivent être **publiques** pour apparaître (l'API publique de Deezer ne voit pas les privées).
- **Phrases** : modifiables si Alexa comprend mal (variables `{titre}` et `{artiste}`).

## Équipement (un seul suffit)
Ajoutez un équipement, puis **cochez les Echo et les groupes** du plugin Alexa à proposer (ex. Echo RDC, Echo Spot, Partout).
Le premier coché est utilisé par défaut et par les scénarios. Dans le widget et la tuile, le nom en haut est un sélecteur pour choisir où jouer.

## Jouer sur plusieurs Echo à la fois
Deezer n'accepte qu'un seul flux à la fois par compte : lancer sur deux Echo séparément coupe la première.
Pour jouer partout, synchronisé, il faut un **groupe audio multipièce** Alexa (ex. « Partout », souvent créé d'office ; sinon Appareils › + › Combiner des haut-parleurs › Musique multipièce).
Cochez ce groupe dans l'équipement (il apparaît comme « Groupe ») et, si besoin, écrivez son nom exact dans l'appli Alexa. La musique est demandée à la première Echo cochée, « sur » le groupe, et le volume utilise le réglage du groupe.

## Widget (style appli de streaming)
Barre du bas : **Accueil**, **Explorer**, **Rechercher**, **Ma musique**, avec un mini-lecteur au-dessus.
- **Accueil** : Flow, Coups de cœur, mes playlists, nouveautés, top titres, top albums, playlists du moment, top artistes, top mixes.
- **Explorer** : tous les genres (nouveautés, tops, artistes et mixes du genre) et tous les mixes Deezer.
- **Rechercher** : recherche instantanée, filtres Tout / Titres / Artistes / Albums / Playlists / Mixes.
- **Ma musique** : mes playlists, albums, artistes, titres coups de cœur et titres les plus écoutés (profil public).
- **Pages** album, playlist, artiste (titres populaires, discographie, artistes similaires, playlists, mix), mix et podcast (épisodes), avec un gros bouton Lecture.
- **Mini-lecteur** : précédent, lecture/pause, suivant ; flèche pour aléatoire, volume - / + et répéter.

Un clic sur un titre ou un épisode le lance ; un clic sur une pochette ouvre sa page ; le bouton rond ▶ lance directement.

## Commandes (scénarios)
| Commande | Rôle |
|---|---|
| Jouer | `playlist:Chill`, `album:Discovery`, `artiste:Daft Punk`, `mix:Rap français`, `podcast:…`, `titre:One More Time` (sans préfixe = titre), `flow`, `coups de coeur` |
| Pause, Reprendre, Suivant, Précédent, Volume +, Volume -, Volume, Aléatoire / Aléatoire off, Répéter / Répéter off | Contrôle de l'Echo |
| Flow, Coups de cœur | Lancement direct |
| En cours, Pochette | Dernière lecture lancée depuis Jeedom |

« En cours » indique ce que Jeedom a lancé : si vous changez de morceau à la voix, il n'est pas mis à jour.

## Limites de l'API publique Deezer
- Le Flow et les playlists privées ne sont pas lisibles sans connexion OAuth : le Flow est lancé directement par Alexa.
- Les données de « Ma musique » n'apparaissent que si elles sont publiques sur votre profil Deezer.
- Les phrases pour les mixes, podcasts et épisodes dépendent de ce qu'Alexa comprend : ajustez-les dans la configuration si besoin.

- Les **podcasts** ne sont pas proposés : la skill Deezer d'Alexa ne lit pas les podcasts.
