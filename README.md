# Chasse au trésor : back-office et API

Projet de SAÉ 5.01, BUT Informatique, IUT de Reims.

Ce dépôt contient l'application des concepteurs de chasses au trésor, ainsi que l'API Web qui
alimente l'interface des participants. Cette interface vit dans le dépôt
[`sae5-01-front`](https://github.com/catchoww/sae5-01-front).

## Équipe

| Prénom NOM               | Login    |
| ------------------------ | -------- |
| Ethan SERVILLE           | - |
| Yannyck DJO-DJOLO-AYESSA | - |
| Bastien DEHETRE-CORDIER  | - |
| Nathan GROS              | - |
| _à compléter_            | - |

## Ce que fait l'application

Une chasse au trésor, c'est une suite d'énigmes à résoudre dans l'ordre. Chaque énigme renvoie
à un endroit précis, un bâtiment, une salle ou un monument, décrit par un texte ou montré en
photo, parfois géolocalisé. La question change de forme selon l'énigme : réponse libre à
saisir, QCM, QR code à scanner, ou simplement passer à proximité d'un point GPS.

Côté participant, on s'inscrit à une chasse et on la fait seul. On ne voit jamais que l'énigme
en cours. Bonne réponse, le temps de résolution est enregistré et l'énigme suivante se
débloque. Mauvaise réponse, on prend un malus de temps.

Côté concepteur, on crée et on gère les chasses, les énigmes et les comptes, et on consulte les
résultats des participants. Les concepteurs travaillent par équipes. Une équipe n'a pas accès
aux chasses des autres, et ses membres ne peuvent pas s'inscrire à celles qu'ils ont conçues
eux-mêmes.

## Pile technique

|                  |                          |
| ---------------- | ------------------------ |
| Langage          | PHP 8.4                  |
| Framework        | Symfony                  |
| API              | API Platform             |
| Authentification | JWT                      |
| Base de données  | PostgreSQL               |
| Conteneurs       | Docker et Docker Compose |

## Prérequis

Docker, Docker Compose et Git suffisent à faire tourner l'application.

Travailler hors conteneur reste possible. Il faut alors PHP 8.4 avec l'extension `pdo_pgsql`
activée, plus Composer.

## Installation

> Il n'y a encore rien à installer. Le socle Symfony et la pile de conteneurs arrivent au
> premier sprint. Cette section décrira alors tout le parcours : clonage, dépendances, création
> de la base, chargement du jeu d'essai, lancement des tests et démarrage du serveur.

```bash
git clone https://github.com/catchoww/sae5-01-back.git
cd sae5-01-back
```

## Jeu d'essai et comptes de démonstration

> Les _fixtures_ n'existent pas encore. Cette section listera les comptes qu'elles créent,
> concepteurs comme participants, avec leur équipe et leur mot de passe, puis les chasses de
> démonstration disponibles et les types d'énigmes qu'elles couvrent.

## Tests

> Rien à lancer pour le moment. La suite vérifiera le fonctionnement de l'application des
> concepteurs et le comportement de l'API, ainsi que trois règles de sécurité : une solution
> d'énigme ne sort jamais de l'API, un participant ne peut pas lire l'énigme suivante avant
> d'avoir validé la précédente, et une équipe de conception n'accède pas aux chasses d'une
> autre.

## Fonctionnalités

> À remplir au fil des livraisons, pour décrire ce que l'application permet vraiment de faire.

## Contribuer

La branche `main` est protégée, personne n'y commite directement. On travaille sur une branche,
on ouvre une merge request, un partenaire relit, et on fusionne.

Les branches portent en préfixe le type du commit : `feat/riddle-entity`, `fix/login-redirect`,
`docs/readme`, `chore/docker-compose`. Les messages suivent les
[Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) et s'écrivent en
anglais.

Un commit apporte une seule chose. Un bundle installé, une configuration modifiée, une entité,
un jeu de _fixtures_, un jeu de tests, un contrôleur avec sa vue, ou une fonctionnalité. Pas
deux.

Pour la relecture, comptez une approbation minimum, pas d'auto-approbation, et changez de
relecteur d'une fois sur l'autre. Rebasez votre branche sur `main` avant de demander la fusion,
ça évite les conflits au moment du merge.

Tout le code s'écrit en anglais : classes, méthodes, propriétés, variables, routes, entités,
tests, images et volumes Docker. Seules les interfaces utilisateur sont en français.
