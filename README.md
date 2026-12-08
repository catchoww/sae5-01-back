# Treasure Hunt: Back Office and API

SAÉ 5.01 project, BUT Informatique, IUT de Reims.

This is a copy of the repository the team worked in on the IUT's GitLab. The whole history is
kept; only the authors' e-mail addresses and university logins were removed.

This repository holds the designers' back office and the Web API used by the players' interface.
The players' interface lives in the
[`sae5-01-front`](https://github.com/catchoww/sae5-01-front) repository.

## Live Demo

<https://chasse-au-tresor-demo.onrender.com> serves the player app, the back office under
[`/creator`](https://chasse-au-tresor-demo.onrender.com/creator/login) and the API documentation
under [`/api/docs`](https://chasse-au-tresor-demo.onrender.com/api/docs), with the [demo
dataset](#demo-dataset) reset every hour. The service sleeps when nobody uses it: the first page
then takes about a minute. `docker/demo/` builds this single container, PostgreSQL included, and
`render.yaml` describes the service.

## Team

| First Name LAST NAME     |
| ------------------------ |
| Ethan SERVILLE           |
| Yannyck DJO-DJOLO AYESSA |
| Bastien DEHETRE-CORDIER  |
| Nathan GROSS             |
| Timoti GOMES DOS SANTOS  |

## What the Application Does

A treasure hunt is a sequence of riddles solved in order. Each riddle leads to a place (a building,
a room, a monument) described by a text or a photo, sometimes geolocated. The answer depends on the
riddle: a free text, a multiple choice, a QR code to scan, or getting close to a GPS point.

Players join a hunt alone or with one of their crews. Each player keeps their own clock: a crew
member never waits for the others. A player only ever sees the riddle they are on. A right answer
records the time spent on the riddle, a wrong one adds a time penalty. A hunt is played once, and
abandoning it is final.

Each hunt has a leaderboard with the players and the crews together. A crew's time is the average
total time of its members who finished.

Designers work in teams. They manage their team's hunts and follow the results of the players.
A team never sees another team's hunts, and its members cannot play the hunts they designed.

## Features

Players use the API through the player app. Designers use the back office in a browser.

## Project architecture

[![Architecture diagram of catchoww/sae5-01-back](https://gitdiagram.com/catchoww/sae5-01-back/diagram.png)](https://gitdiagram.com/catchoww/sae5-01-back?utm_source=readme&utm_medium=picture)

### Players, through the API

- Create an account, sign in and get a JWT.
- See their profile with their seals, riddles solved, best rank and total time, and change their
  first or last name.
- Browse the published hunts with their area, difficulty, emblem and stats, then join one alone or
  with one of their crews.
- Play a hunt riddle after riddle: open the next riddle, answer it with a text, choices, a
  scanned QR code or their position, and take the riddle's penalty for each wrong answer.
  Abandoning is final.
- Follow their participations, with their crew's score, and the leaderboard of the hunts they
  joined, players and crews together.
- Create a crew, join one with its 8-character code, see its members and the hunts played with it,
  and leave it.

`/api/docs` describes every route. [API](#api) explains how to get a token and lists the rules to
know before calling it.

### Designers, in the back office

- Create a designer account at `/creator/register`, or sign in on `/creator/login`.
- Rename themselves and change their password on `/creator/profile`, which also counts their hunts,
  the players who joined them and their seals.
- Create a team, rename it, add members by their email, remove them, hand the leadership over,
  leave it, and delete it while it owns no hunt.
- See the accounts of their teams on `/creator/users`; a leader creates an account for their team
  and renames its members.
- Create a hunt as a draft with its name, description, area, difficulty, emblem and an optional
  image. Edit it, publish it once it has a riddle, archive it, and delete it while nobody has
  joined it.
- Build its course with free text, multiple choice, QR code and position riddles. Each one has a
  question, a penalty, an optional time limit and an optional place: a name, a photo and
  coordinates. Riddles are added, moved and deleted only while nobody has joined the hunt.
- Print the poster of a QR code riddle, and draw a new code when a poster is torn down.
- Follow the results of a hunt: every participation with its crew, time and penalties, the crews'
  scores, and the detail of each riddle for one participation.
- See only their teams' hunts: another team's hunt shows the same refusal page as a hunt that
  does not exist.

[Designers' Back Office](#designers-back-office) details the pages and their rules.

## Technical Stack

|                |                                               |
| -------------- | --------------------------------------------- |
| Language       | PHP 8.4                                       |
| Framework      | Symfony 8.1                                   |
| API            | API Platform, JSON-LD                         |
| Authentication | JWT for the API, session for the back office  |
| Database       | PostgreSQL 16                                 |
| Back office    | Twig and AssetMapper                          |
| Tests          | Codeception                                   |
| Quality        | PHP CS Fixer, PHPStan, Twig CS Fixer, GrumPHP |
| Containers     | Docker and Docker Compose                     |

## Installation with Docker

Docker, Docker Compose and Git are enough.

```bash
git clone https://github.com/catchoww/sae5-01-back.git
cd sae5-01-back
docker compose up -d --build
```

The stack has two services: `php` (PHP 8.4 and Apache, built from `docker/php/Dockerfile`) and
`database` (PostgreSQL 16). On every start, the `php` container:

1. runs `composer install` if `vendor/` is missing or older than `composer.lock`;
2. runs the migrations, and loads the demo dataset when the database is empty;
3. generates the JWT keys if `config/jwt/` does not hold them yet.

The first start takes a few minutes. Follow it with `docker compose logs -f php`: the application
is ready when Apache logs `resuming normal operations`.

| URL                                 | Page                   |
| ----------------------------------- | ---------------------- |
| http://localhost:8000/api/docs      | API documentation      |
| http://localhost:8000/creator/login | Designers' back office |

When a port is already taken (a local PostgreSQL, another project), change it with these variables:

| Variable        | Default | Port                   |
| --------------- | ------- | ---------------------- |
| `HTTP_PORT`     | `8000`  | application            |
| `POSTGRES_PORT` | `5432`  | PostgreSQL on the host |

```bash
POSTGRES_PORT=5433 docker compose up -d             # Bash
$env:POSTGRES_PORT=5433; docker compose up -d       # PowerShell
```

Inside the stack, the `php` service always reaches the database on `database:5432`.

Console and Composer commands run inside the container:

```bash
docker compose exec php php bin/console debug:router
docker compose exec php composer db      # rebuilds the dev database from scratch
docker compose exec php composer test
```

`vendor/` and `var/` live in Docker volumes rather than in the project folder: through a Windows
bind mount, Symfony takes several seconds per request. The images uploaded from the back office
live in the `uploads` volume, mounted on `public/creator/uploads/`, so they survive a rebuild and
never reach Git. `docker compose down -v` deletes these volumes and the database; the next start
reinstalls everything.

Without PHP on the host, the GrumPHP Git hooks cannot run. Make them call the container (to redo
after each `composer install` that rewrites them):

```bash
sed -i "s#exec 'vendor/bin/grumphp'#exec docker compose exec -T php 'vendor/bin/grumphp'#" .git/hooks/pre-commit .git/hooks/commit-msg
```

## Installation without Docker

PHP 8.4 with `pdo_pgsql`, Composer and a PostgreSQL 16 server are needed. Point `DATABASE_URL` to
your server in a `.env.local` file, then:

```bash
composer install
composer db                      # database, migrations, demo dataset and JWT keys
symfony serve                    # or: php -S localhost:8000 -t public
```

The API accepts requests from `localhost` and `127.0.0.1` on any port (`CORS_ALLOW_ORIGIN` in
`.env`), which covers the Vite server of the front.
## Deployment on the VM

The VM runs the production image: the sources, the dependencies without the dev ones and the compiled back office files are in it, `APP_ENV=prod`, and no demo account is loaded.

1. Clone both repositories side by side: `sae5-01-back` and `sae5-01-front`.
2. In `sae5-01-back`, copy `deploy.env.dist` to `deploy.env` and give each secret a value from `openssl rand -hex 32`. `deploy.env` is never committed.
3. Build and start:

   ```bash
   docker compose --env-file deploy.env -f compose.yaml -f compose.prod.yaml up -d --build
   ```

The app answers on `FRONT_PORT` (80 by default): the player app at the root, the API under `/api`, the back office under `/creator`. Only the front's nginx is published; it reaches the back by its service name.

The database, the uploaded images and the JWT keys are in volumes: recreating the containers keeps the data, the images and the signed-in players. To update, pull both repositories and run the same command again.

## API

Every route needs a JWT, except sign-up, sign-in and the documentation. Get a token from
`POST /api/login`:

```json
{
    "email": "joueur@test.com",
    "password": "azerty"
}
```

The answer holds a `token`. Send it in the `Authorization: Bearer <token>` header of the next
requests. The full description of each route is on `/api/docs`.

Sign-in attempts are limited, on the API as on the back office: 5 per minute for one email from
one address, and 25 per minute for the whole address. The next one is refused, even with the right
password: `POST /api/login` answers 429 with
`{"code": 429, "message": "Trop de tentatives de connexion : réessaie dans 1 minute."}`, and the
back office shows the same sentence above its form. The count goes back to zero once the minute
has passed, or at the next successful sign-in. The attempts are kept in the application cache:
`php bin/console cache:pool:clear cache.rate_limiter` lifts a block at once.

| Method   | Route                                     | What it does                                                              |
| -------- | ----------------------------------------- | ------------------------------------------------------------------------- |
| `POST`   | `/api/register`                           | creates a player account (`firstName`, `lastName`, `email`, `password`)   |
| `POST`   | `/api/login`                              | returns a JWT                                                             |
| `GET`    | `/api/me`                                 | the player's profile, `sealCount` and the stats of the profile screen     |
| `PATCH`  | `/api/me`                                 | renames the player, with `Content-Type: application/merge-patch+json`     |
| `GET`    | `/api/treasure_hunts`                     | the published hunts the player can join, with their stats                 |
| `GET`    | `/api/treasure_hunts/{id}`                | one of these hunts                                                        |
| `POST`   | `/api/treasure_hunts/{id}/participations` | joins a hunt, alone or with a crew (`{"crewId": 12}`)                     |
| `GET`    | `/api/me/participations`                  | the player's participations, with their crew and the crew's score         |
| `GET`    | `/api/participations/{id}`                | a participation and its running riddle, without the answers               |
| `POST`   | `/api/participations/{id}/next-riddle`    | opens the next riddle and starts its clock; the first one starts the hunt |
| `POST`   | `/api/participations/{id}/abandon`        | abandons a participation, for good                                        |
| `GET`    | `/api/treasure_hunts/{id}/leaderboard`    | the leaderboard of a hunt the player joined                               |
| `POST`   | `/api/crews`                              | creates a crew, whose first member is the player                          |
| `POST`   | `/api/crews/join`                         | joins a crew with its 8-character code                                    |
| `GET`    | `/api/me/crews`                           | the player's crews                                                        |
| `GET`    | `/api/crews/{id}`                         | a crew of the player, with its members and the hunts played with it       |
| `DELETE` | `/api/crews/{id}/members/me`              | leaves a crew; the crew stays, even empty                                 |
| `POST`   | `/api/participations/{id}/answers`        | answers the running riddle (`choiceIds`, `text`, `token`, or `latitude` and `longitude`) |

Rules worth knowing before calling the API:

- Drafts, archived hunts and the hunts of the player's own design teams are not listed and answer 404.
  Joining a hunt of one's own team answers 403, joining twice 409.
- A hunt has an `area` (free text), a `difficulty` (`easy`, `medium` or `hard`) and an `emblem`, the
  key of one of the player app's illustrations: `anchor`, `book`, `compass`, `crown`, `lighthouse` or `tower`.
  `emblemImageUrl` is the path of an image the designers uploaded, to show instead of that
  illustration; it is `null` without one, and `emblem` stays the fallback.
- A participation never sends the answers: no accepted answer, no right choice, no QR code token and
  no arrival point. The riddles not unlocked yet never leave the server.
- The running riddle never sends its place either, only a `zone` for the map: `centerLatitude`,
  `centerLongitude` and `radiusMeter` (80 m), or `null` for a riddle without place. The place lies
  inside, between 30 % and 70 % of the radius from the center, in a direction drawn from the riddle
  and `APP_SECRET`. The zone is the same at every request, and the code alone does not lead back to
  the place, as long as the server sets its own `APP_SECRET` in `.env.local`.
- `foundRiddles` lists the riddles already solved, in hunt order, for the map of the player app:
  `order`, `placeName`, `placeLatitude`, `placeLongitude` (all three may be `null`) and `solvedAt`,
  nothing else. The running riddle stays in `currentRiddle`.
- `POST /api/participations/{id}/next-riddle` answers like `GET /api/participations/{id}`. The first
  call sets `startedAt` and moves the participation to `in_progress`; the time between two riddles is
  never counted. It answers 409 while a riddle runs, once every riddle is unlocked, and for a
  finished or abandoned participation.
- Players never see each other's email or full last name: other players appear with their first name
  and the initial of their last name.
- The leaderboard holds every finished participation and every crew with at least one member who
  finished, ranked by time, ties to the first arrived. It shows the top 10, then the player's own
  lines further down, flagged with `mine`. A crew score is `provisional` while a member is still playing.
- `GET /api/me` sends the numbers of the profile screen: `sealCount` (finished hunts), `riddlesSolved`
  (riddles solved over all the participations), `bestRank` and `totalTimeSeconds` (the time of the
  finished hunts). `bestRank` is the best place among the players of a finished hunt, in the order of
  the leaderboard but without the crews, so a faster crew does not push the player down; it is `null`
  before a first finished hunt.
- Leaving a crew keeps the crew of the participations played with it, so the crew's scores do not change.
- A right answer pauses the participation: the clock stops until `next-riddle` opens the next riddle.
  The last right answer finishes the hunt and stores its total time. A wrong answer adds the riddle's penalty.

A JWT keeps the roles it had when it was issued: a player who just created their first team gets
`ROLE_CREATOR` in their token at the next sign-in only.

## Designers' Back Office

The back office lives under `/creator`, with a session sign-in on `/creator/login` and a sign-out
link in the menu. It needs `ROLE_CREATOR`, which a user gets as soon as they belong to a team. The
role is computed from the team memberships and never stored: creating a first team opens the back
office at once, leaving the last one closes it. Without a team, a user only reaches team creation.

Signing in leads to `/creator/`, the dashboard of the hunts of the user's teams: published hunts,
drafts, players who joined and players who found the treasure, the hunts themselves, and the five
latest events (a player sets off, solves a halte, finds the treasure). Players are named as on the
leaderboard, with their crew when they play in one. Dates are shown in the time of Paris.

Symfony only answers under `/api` and `/creator`. The files of the back office (styles, scripts,
fonts) and those of the API documentation are served under `/creator/assets/`, so the player app
can sit at the root of the same address with its own build under `/assets/`. The « Jouer » link of
the menu opens the player app at `PLAYER_APP_URL`: `/` by default, for that single address; set
`http://localhost:5173` in `.env.local` while the app runs on its own Vite server.

| Page                                            | What it shows                                                                       |
| ----------------------------------------------- | ----------------------------------------------------------------------------------- |
| `/creator/`                                     | the dashboard: counts, the team's hunts and the five latest events of their players |
| `/creator/hunts/{id}/results`                   | every participation of a hunt, its crew, time and penalties, then the crews' scores |
| `/creator/hunts/{id}/results/{participationId}` | the time, attempts and penalty of each riddle for one participation                 |
| `/creator/hunts/{id}/riddles`                   | the course of a hunt, its riddles in order, and the forms of the four types         |
| `/creator/hunts/{id}/riddles/{riddleId}/poster` | the A5 poster of a QR code riddle, to print and put up at the halte                 |
| `/creator/teams`                                | one card per team, with its captain and its numbers of members and hunts            |
| `/creator/teams/new`                            | creates a team led by the user                                                      |
| `/creator/teams/{id}`                           | its members as cards and « Le capitaine »; a member who is not captain can leave it |
| `/creator/teams/{id}/edit`                      | renames the team, leader only                                                       |
| `/creator/teams/{id}/members/new`               | adds a member by the email of an existing account, leader only                      |
| `/creator/users`                                | the accounts of the user's teams, with their hunts created and played               |
| `/creator/users/new`                            | creates an account with a temporary password in a team the user leads               |
| `/creator/users/{id}/edit`                      | renames a member of a team the user leads                                           |
| `/creator/profile`                              | renames the user, changes their password, and sums up their hunts and seals         |

Only the members of the hunt's team see its results.

On the profile page, the email stays read-only: it is the sign-in identifier. A new password
follows the sign-up rules and needs the current one; the user stays signed in after the change.
« Ton sillage » counts the hunts the user created, the distinct players who joined them, the hunts
they played and the seals they won (their finished hunts).

Only the members of a team see its page. Its leader renames it, adds and removes members, hands
the leadership to another member and deletes it, as long as it owns no hunt. The leader cannot
leave the team: they hand it over first, then leave like any other member.

The pages say « capitaine » for the leader and « équipe » for the team, never « équipage ». Each
member is a card: the captain's is gold with a « Capitaine » tag, « toi » marks the signed-in
user, and the captain sees a × on the other cards to remove them. Beside the cards, « Le
capitaine » sums up the role and « Passer la barre » lists the members who can take it over.

There is no administrator. « Utilisateurs » lists the accounts that share a team with the user,
with the date they joined (« À bord depuis »), the hunts they created and the hunts they played,
and a search by name. An account outside the user's teams is never listed and its page answers
403. Only a leader creates an account: first and last name, university email and a temporary
password with the sign-up rules, in one of the teams they lead. A leader renames the members of
their teams; the email stays the sign-in identifier and the password belongs to its owner, who
changes it on their profile.

A visitor creates a designer account at `/creator/register` (first name, last name, email,
password and its confirmation, same rules as `POST /api/register`). They are signed in at once
and sent to the creation of their first team.

At `/creator/hunts`, a designer sees the hunts of all their teams, with their status, riddles and
participants. They create a hunt as a draft, with its name, description, area, difficulty, emblem
and team, and edit it at `/creator/hunts/{id}/edit`. Beside the form, « Sa vie en mer » counts its
players, those who finished and its record (the best finished time). From there the designer
publishes the hunt once it has a riddle, archives it once published, and deletes it after a
confirmation as long as nobody joined it. Another team's hunt answers 403.

A hunt can also get its own emblem image: PNG, WebP or JPEG, square, 1 MB at most. The edit page
shows it and lets the designer replace or remove it. Uploaded images are stored under
`public/creator/uploads/` (`emblems/` for the hunts, `riddles/` for the riddle places) and served
under `/creator/uploads/`. The old file is deleted when an image is replaced or removed, and when
its hunt is deleted.

A riddle is a free text, a multiple choice, a QR code or a position. The server draws the token of
a QR code riddle (20 characters, no 0, O, 1 nor I): the designer never types it, and the poster's QR
code holds it alone. « Générer un nouveau code » on the edit page draws another one when a poster
was torn down or copied; the old poster stops working. The poster page shows the A5 poster on the
wood with « Imprimer », and the print stylesheet keeps the poster alone. A position riddle asks for
the point to reach, which is not the riddle's place, and a radius from 10 to 500 m; « Ma position »
fills the point from the browser, on HTTPS or `localhost` only.

## Demo Dataset

Loaded by `composer db`, and on the first start of the containers.

| Email                | Password   | Account                                                                      |
| -------------------- | ---------- | ---------------------------------------------------------------------------- |
| `createur1@test.com` | `password` | leader of « Les Timoniers »: two published hunts, one archived and one draft |
| `createur2@test.com` | `password` | leader of « Les Cartographes »: three published hunts                        |
| `joueur@test.com`    | `azerty`   | player without a team, one hunt in progress and two finished                 |

The other players have an email drawn by Faker and the password `password`.

The hunts are written by hand. Their haltes sit on real places of the campus, read on
OpenStreetMap, so the riddle screen draws a zone around the running one; only the defence hunt
waits for the coordinates of its room. The dataset is the same at every load: `FOUNDRY_FAKER_SEED`
in `.env` fixes what Faker still draws, the emails and some wrong answers.

| Hunt                        | Team             | Status    | Area, difficulty, emblem                       | Haltes, in order                                               |
| --------------------------- | ---------------- | --------- | ---------------------------------------------- | -------------------------------------------------------------- |
| Le secret de Barbe-Noire    | Les Timoniers    | published | Bâtiment M, easy, crown                        | free text, multiple choice, position, QR code                  |
| La carte du vieux phare     | Les Cartographes | published | Bibliothèque universitaire, hard, lighthouse   | QR code, free text, multiple choice, position                  |
| La carte du galion englouti | Les Timoniers    | draft     | Parvis de l’IUT, medium, anchor                | none                                                           |
| Le coffre de la soutenance  | Les Timoniers    | published | Salle de soutenance, easy, book                | free text, multiple choice, QR code, position                  |
| La boussole des corsaires   | Les Cartographes | published | Campus du Moulin de la Housse, medium, compass | free text, position, multiple choice, free text, position      |
| Le butin de la tour de guet | Les Cartographes | published | Est du campus, côté EiSINe, hard, tower        | multiple choice, QR code, free text, multiple choice, position |
| Le trésor de l’île sans nom | Les Timoniers    | archived  | Restaurant universitaire, medium, anchor       | free text, multiple choice, position                           |

Each published hunt ranks between 5 and 10 lines on its leaderboard, players and crews together:

- « Le secret de Barbe-Noire »:
  - « Les Écumeurs », join code `ECUMEURS`: 2 members, both finished. `joueur@test.com` joined it after their run.
  - « Quart de Nuit »: 3 members finished (one has left the crew since), 1 still playing, so its score is provisional, and 1 who abandoned.
  - Alone: 1 player finished, 1 paused between two riddles, 1 registered who has not started yet, and `joueur@test.com` still playing.
- « La carte du vieux phare »: « Les Boucaniers » (2 members finished), 5 players alone among whom `joueur@test.com`, 1 still playing and 1 who abandoned.
- « La boussole des corsaires »: « La Bordée » (3 members finished, 1 still playing, so its score is provisional), 5 players alone among whom `joueur@test.com`, 1 paused and 1 registered.
- « Le butin de la tour de guet »: « Les Flibustiers » (2 members finished), 5 players alone, 1 still playing and 1 who abandoned.
- « Le coffre de la soutenance »: 6 players alone, the day before the defence.

« Le trésor de l’île sans nom » was played last month by 6 players, 5 of whom finished, then
archived: the players no longer see it, but its results stay in the back office of
`createur1@test.com`.

Players come back from one hunt to the next: twelve of them finished two hunts or more, so their
profile shows several seals and a best rank. Lou Picard finished three.

Every riddle played comes with its attempts: the wrong answers, then the right one once it is solved.
Three players wrote `West` at halte IV of « La boussole des corsaires », and three wrote `Puits` at
halte III of « Le butin de la tour de guet »: the results pages of `createur2@test.com` offer to
accept them.

`joueur@test.com` also belongs to « Les Vigies », a crew that has not played yet.

The haltes on the campus, to play them on site or to check their place on a map. For a position
halte, the point to reach is the place itself. The QR code posters print from the halte's page in
the back office, and the free text answers ignore case and accents.

| Hunt                        | Halte | Place                                                           | Answer                                       |
| --------------------------- | ----- | --------------------------------------------------------------- | -------------------------------------------- |
| Le secret de Barbe-Noire    | I     | Cafétéria de l’IUT (49.2406896, 4.0620086)                      | `Café`                                       |
|                             | II    | Amphithéâtre C10 (49.2407137, 4.0612554)                        | « Le quartier-maître »                       |
|                             | III   | Bâtiment U de l’IUT (49.2398941, 4.0620435)                     | within 30 m                                  |
|                             | IV    | Parking du chemin des Rouliers (49.2409784, 4.0627463)          | token `KR4TBX7QHM2ZPW9CNDV3`                 |
| La carte du vieux phare     | I     | Bibliothèque universitaire, bâtiment 14 (49.2437563, 4.0613599) | token `PH8RQ3MZT6WKX2CJNV5D`                 |
|                             | II    | Accueil du bâtiment 1 (49.2433446, 4.0621894)                   | `Phare`                                      |
|                             | III   | Amphis du bâtiment 4 (49.2439381, 4.0636881)                    | « 1 852 m »                                  |
|                             | IV    | Moulin de la Housse (49.2424594, 4.0612166)                     | within 20 m                                  |
| La boussole des corsaires   | I     | Bâtiment 11 (49.2418127, 4.0629653)                             | `Nord`                                       |
|                             | II    | Bâtiment 10 (49.2423976, 4.0629067)                             | within 30 m                                  |
|                             | III   | Bâtiment 8 (49.2426867, 4.0646564)                              | « Le sextant »                               |
|                             | IV    | UFR Sciences exactes et naturelles (49.2427471, 4.0653949)      | `Ouest`                                      |
|                             | V     | Bâtiment 24 (49.2448586, 4.0644100)                             | within 30 m                                  |
| Le butin de la tour de guet | I     | Bâtiment 18, aile gauche (49.2420516, 4.0656317)                | « Dans le nid-de-pie »                       |
|                             | II    | Bâtiment 5 ter (49.2443651, 4.0668759)                          | token `TG5MW9XKQ2RZH7PCBN4V`                 |
|                             | III   | Bâtiment 15 (49.2439607, 4.0694114)                             | `Trou`                                       |
|                             | IV    | Parking de l’EiSINe (49.2431709, 4.0683460)                     | « Le Jolly Roger » and « Le pavillon rouge » |
|                             | V     | EiSINe, bâtiment 25 (49.2442849, 4.0683295)                     | within 25 m                                  |

« Le coffre de la soutenance » is the hunt to play during the defence, in the room. It has no
Faker value and `joueur@test.com` has not joined it, so they can play it from « Embarquer » to the
result. Six players finished it the day before, and two of them wrote `Rheims` first at halte 1: if
the run of the defence does the same, three players gave that refused answer, and the results page
of `createur1@test.com` offers to accept it.

| Halte | Type            | Answer                                                    |
| ----- | --------------- | --------------------------------------------------------- |
| 1     | free text       | `Reims` (case and accents ignored)                        |
| 2     | multiple choice | « Quatre »                                                |
| 3     | QR code         | scan `docs/demo-hunt-qr-code.png` (token `DEMO-COFFRE`)   |
| 4     | position        | be within 150 m of the defence room                       |

The day before the defence, set the room's coordinates in `DemoHuntFixtures::ROOM_LATITUDE` and
`ROOM_LONGITUDE`, then run `composer db`. To print the QR code again:

```bash
qrencode -s 12 -m 4 -o docs/demo-hunt-qr-code.png DEMO-COFFRE
```

## Tests and Code Quality

Codeception runs three suites on their own database (`app_test`, see `.env.test`), so the
development data is never touched:

- `Unit`: pure unit tests, such as the time rules of a participation
- `Functional`: the back office, through the Symfony kernel
- `Api`: the API Platform routes

```bash
composer test      # checks the code, rebuilds the test database, then runs Codeception
composer fix       # fixes the PHP and Twig code style
```

`composer test` changes no file. It runs, in order, and stops at the first failure:

| Script             | Tool                                                           |
| ------------------ | -------------------------------------------------------------- |
| `test:phpcs`       | PHP CS Fixer in dry-run mode (`@Symfony`)                      |
| `test:phpstan`     | PHPStan, level 6                                               |
| `test:yaml`        | YAML lint of `config/`                                         |
| `test:twigcs`      | Twig CS Fixer on the templates                                 |
| `db-test`          | rebuilds the test database and its dataset                     |
| `test:schema`      | `doctrine:schema:validate`: the entities match the migrations  |
| `test:codeception` | the three Codeception suites                                   |

To run one suite: `vendor/bin/codecept run Api` (or `Functional`, `Unit`).

GrumPHP runs the four code checks on the staged files at every commit and refuses commit messages
that do not follow Conventional Commits. If a commit is refused, run `composer fix`, then
`composer test`, and commit again.

GitLab CI runs two jobs on every push:

- `quality` runs `composer test` against a PostgreSQL 16 service. A badly formatted PHP or Twig
  file, a PHPStan error, an invalid YAML file, an entity out of step with the migrations or a
  failing test turns the pipeline red, even for a commit that skipped the hooks (`git commit --no-verify`, the
  GitLab web editor).
- `audit` runs `composer audit` on `composer.lock`. An advisory published after a dependency was
  locked only shows as a warning: update the package, or merge `main` once it is updated there.

## Contributing

The `main` branch is protected; nobody commits directly to it. We work on a branch, open a merge
request, a teammate reviews it, and then it is merged.

Branch names use the commit type as a prefix: `feat/riddle-entity`, `fix/login-redirect`,
`docs/readme`, `chore/docker-compose`. Commit messages follow the
[Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) specification and are
written in English.

A commit holds one change: one installed bundle, one configuration, one entity, one set of
fixtures, one set of tests, one controller with its view, or one feature. Not two.

A merge request needs at least one approval, never from its author, and the reviewer changes from
one merge request to the next. Rebase your branch onto `main` before asking for the merge.

All code is written in English: classes, methods, properties, variables, routes, entities, tests,
Docker images and volumes. Only what the users read is in French.
