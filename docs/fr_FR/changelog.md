# Changelog

## 28/12/2026 — v2.6

- L'enceinte est relue moins souvent et au bon moment : à la fin du morceau en cours (+3 s) pour le titre suivant, chaque minute quand rien ne joue, et 20 s après chaque action faite depuis le plugin (lecture, pause, suivant…). Avant : toutes les 20 s, et jusqu'à 65 s après une action.
- Redémarrer le démon après la mise à jour.

## 20/12/2026 — v2.5

- État de lecture (lecture ou pause) mémorisé par Jeedom : le bouton du widget reprend le bon état après un rafraîchissement.
- Nouvelle commande : État. Enregistrer l'équipement une fois pour la créer.
- Le titre en cours est enregistré avant l'envoi à Alexa.
- Volume + et − : les clics rapprochés sont regroupés en une seule commande, pour éviter les erreurs de délai et de trop-plein d'Alexa.
- Limite : Alexa ne renvoie pas son état. Une pause faite à la voix n'est pas vue.

## 17/12/2026 — v2.4

- Bascule : si de la musique joue quand on change d'enceinte, pause sur l'ancienne et même lecture relancée sur la nouvelle.
- Les commandes (pause, suivant, aléatoire…) gardent l'enceinte choisie dans le widget et la tuile.
- Log : chaque envoi indique l'enceinte visée et la commande Alexa utilisée.
- Icône du plugin.
- Documentation complète et changelog.

## 17/12/2026 — v2.3

- Un seul équipement suffit : les Echo et groupes du plugin Alexa se cochent dans l'équipement.
- Sélecteur d'enceinte dans le widget (Echo RDC, Echo Spot, Partout…), mémorisé sur chaque écran.
- Groupes multipièce Alexa : la musique est demandée « sur » le groupe, volume du groupe.
- Aléatoire et Répéter en interrupteurs (activer / désactiver).
- Podcasts retirés : la skill Deezer d'Alexa ne les lit pas.

## 17/12/2026 — v2.2

- Volume + / − et curseur Volume par le réglage de volume du plugin Alexa (plus fiable qu'une phrase).
- Phrases de contrôle modifiables (pause, reprendre, suivant, précédent, aléatoire, répéter).
- Répéter : « active la répétition » au lieu de « répète » (qui faisait répéter Alexa).
- Nom de l'Echo transmis à la tuile du plugin Tuiles.

## 17/12/2026 — v2.1

- Lecture plus rapide : éléments déjà affichés gardés en mémoire, plus d'appel à Deezer au clic.
- Le widget répond tout de suite, l'envoi à Alexa se fait juste après.
- Temps d'envoi à Alexa indiqué dans le log (mode debug).

## 17/12/2026 — v2.0

- Première version : widget façon appli de streaming (Accueil, Explorer, Rechercher, Ma musique).
- Tout le contenu de l'API publique Deezer : tops, nouveautés, genres, mixes, recherche, bibliothèque publique, pages album / playlist / artiste.
- Lecture sur une Echo par la Commande Texte du plugin Alexa, avec le nom exact relu chez Deezer.
- Commande « Jouer » pour les scénarios, avec préfixes (playlist:, album:, artiste:, mix:, titre:).
