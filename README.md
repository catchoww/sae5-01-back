# Treasure Hunt: Back Office and API

SAÉ 5.01 project, BUT Informatique, IUT de Reims.

This repository contains the treasure hunt designers' application, as well as the Web API that

powers the participants' interface. This interface is located in the

[`sae5-01-front`](https://github.com/catchoww/sae5-01-front) repository.

## Team

| First Name LAST NAME      | Login    |
| ------------------------- | -------- |
| Ethan SERVILLE            | - |
| Yannyck DJO-DJOLO AYESSA  | - |
| Bastien DEHETRE-CORDIER   | - |
| Nathan GROSS              | - |
| Timoti GOMES DOS SANTOS   | - |

## What the Application Does

A treasure hunt is a sequence of riddles to be solved in order. Each riddle leads

to a specific location, building, room, or monument, described by text or shown in

a photo, sometimes geolocated. The question format changes depending on the riddle: a free-form answer

to enter, a multiple-choice question, a QR code to scan, or simply moving close to a GPS point.

On the participant side, users register for a treasure hunt and complete it alone. They never see more than the current riddle.

When the answer is correct, the solving time is recorded and the next riddle

is unlocked. An incorrect answer results in a time penalty.

On the designer side, users create and manage treasure hunts, riddles, and accounts, and view

participant results. Designers work in teams. A team has no access

to other teams' treasure hunts, and its members cannot register for the ones they have

designed themselves.

## Technical Stack

|                   |                          |
| ----------------- | ------------------------ |
| Language           | PHP 8.4                  |
| Framework          | Symfony                  |
| API                | API Platform             |
| Authentication     | JWT                      |
| Database            | PostgreSQL               |
| Containers          | Docker and Docker Compose |

## Prerequisites

Docker, Docker Compose, and Git are sufficient to run the application.

Working outside containers remains possible. In that case, PHP 8.4 with the `pdo_pgsql`

extension enabled is required, along with Composer.

## Installation

```bash
git clone https://github.com/catchoww/sae5-01-back.git
cd sae5-01-back
docker compose up -d --build
```

The stack has two services: `php` (PHP 8.4 and Apache, image built from `docker/php/Dockerfile`)
and `database` (PostgreSQL 16). On every start, the `php` container:

1. runs `composer install` if `vendor/` is missing or older than `composer.lock`;
2. runs the migrations, and loads the test dataset when the database was empty;
3. generates the JWT keys if `config/jwt/` does not contain them yet.

The first start takes a few minutes (dependencies download). Follow it with
`docker compose logs -f php`: the application is ready when Apache logs `resuming normal operations`.

| URL                                  | Page                          |
| ------------------------------------ | ----------------------------- |
| http://localhost:8000/api/docs       | API documentation             |
| http://localhost:8000/creator/login  | Designers' back office        |

PostgreSQL is also published on the host for a database client. When a port is already taken
(a local PostgreSQL, another project), change it with these variables:

| Variable        | Default | Port                    |
| --------------- | ------- | ----------------------- |
| `HTTP_PORT`     | `8000`  | application             |
| `POSTGRES_PORT` | `5432`  | PostgreSQL on the host  |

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
bind mount, Symfony takes several seconds per request. `docker compose down -v` deletes these
volumes and the database; the next start reinstalls everything.

Without PHP on the host, the GrumPHP Git hooks cannot run. Make them call the container
(to redo after each `composer install` that rewrites them):

```bash
sed -i "s#exec 'vendor/bin/grumphp'#exec docker compose exec -T php 'vendor/bin/grumphp'#" .git/hooks/pre-commit .git/hooks/commit-msg
```

## API Authentication

The API is secured using JSON Web Tokens (JWT). To access protected endpoints, you must authenticate first:

1. Send a `POST` request to `/api/login` with your credentials in the JSON body:
```json
{
  "email": "user@example.com",
  "password": "your_password"
}

```


2. The server will return a JSON response containing your `token`.
3. Include this token in the `Authorization` header of all your subsequent requests using the Bearer schema: `Bearer <your_token>`.

## Test Dataset and Demo Accounts

Loaded by `composer db`, and on the first start of the containers.

| Email                | Password   | Role                                                          |
| -------------------- | ---------- | ------------------------------------------------------------- |
| `createur1@test.com` | `password` | leader of a team, one published hunt and one draft            |
| `createur2@test.com` | `password` | leader of a team, one published hunt                          |
| `joueur@test.com`    | `azerty`   | player without a team, one hunt in progress and one finished  |

Each published hunt has one riddle of each type: free text, multiple choice, QR code and position.

The dataset is the same at every load: `FOUNDRY_FAKER_SEED` in `.env` fixes what Faker draws.

| Hunt                        | Team             | Status    | Riddles, in order                             |
| --------------------------- | ---------------- | --------- | --------------------------------------------- |
| Le secret de Barbe-Noire    | Les Timoniers    | published | free text, multiple choice, position, QR code |
| La carte du vieux phare     | Les Cartographes | published | QR code, free text, multiple choice, position |
| La carte du galion englouti | Les Timoniers    | draft     | none                                          |

`createur1@test.com` leads « Les Timoniers », `createur2@test.com` « Les Cartographes ».
`joueur@test.com` has « Le secret de Barbe-Noire » in progress and « La carte du vieux phare » finished.

Adding a factory call to the fixtures, or changing the seed, shifts what Faker draws after it:
update this table if the names change.

The first published hunt, « Le secret de Barbe-Noire », is also played by two crews and a solo player:

- « Les Écumeurs », join code `ECUMEURS`: 2 members, both finished. `joueur@test.com` joined it after their run.
- « Quart de Nuit »: 3 members finished (one has left the crew since), 1 still playing, so its score is provisional, and 1 who abandoned.

`joueur@test.com` also belongs to « Les Vigies », a crew that has not played yet.

## Tests

Tests use [Codeception](https://codeception.com/), with three suites:
- `Unit`: pure unit tests
- `Functional`: back office (through the Symfony kernel)
- `Api`: API Platform endpoints

A dedicated database (`app_test`, see `.env.test`) is used so that development data
is never touched.

### Running the tests

With Docker, prefix each command with `docker compose exec php`.

```bash
composer db        # sets up the dev database + generates the JWT keys
composer test      # lint, static analysis, then rebuilds the test database and runs Codeception
```

To run a single suite:

```bash
vendor/bin/codecept run Api
vendor/bin/codecept run Functional
vendor/bin/codecept run Unit
```

## Features

> To be completed as deliveries progress, describing what the application actually allows users to do.

## Contributing

The `main` branch is protected; nobody commits directly to it. We work on a branch,
open a merge request, a teammate reviews it, and then it is merged.

Branch names use the commit type as a prefix: `feat/riddle-entity`, `fix/login-redirect`,
`docs/readme`, `chore/docker-compose`. Commit messages follow the
[Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/) specification and are written in
English.

A commit should contain only one change. One installed bundle, one configuration modified, one entity,
one set of fixtures, one set of tests, one controller with its view, or one feature. Not
two.

For reviews, require at least one approval, no self-approval, and change
reviewers from one merge request to the next. Rebase your branch onto `main` before requesting a merge;
this avoids conflicts at merge time.

All code must be written in English: classes, methods, properties, variables, routes, entities,
tests, Docker images, and volumes. Only user interfaces are written in French.

## Designers' Back Office

The designers' application lives under `/creator` and uses a session sign-in at `/creator/login`.
After signing in, a designer lands on their treasure hunts, or on team creation if they do not
belong to a team yet. `/creator/logout` signs them out.

The creator area requires `ROLE_CREATOR`, which a user gets as soon as they belong to a team. The
role is computed from team membership and never stored in the `roles` column. Creating a team opens
the area at once and leaving the last team closes it. Without a team, a user can only reach team
and hunt creation.

| Email                | Password   | Team          | Lands on             |
| -------------------- | ---------- | ------------- | -------------------- |
| `createur1@test.com` | `password` | leader of one | `/creator/hunts`     |
| `createur2@test.com` | `password` | leader of one | `/creator/hunts`     |
| `joueur@test.com`    | `azerty`   | none          | `/creator/teams/new` |

The API is not affected: it stays stateless and only accepts the JWT.

JWT limitation: a JWT keeps the roles it had when it was issued, so `ROLE_CREATOR` only reaches
a token at the next sign-in (`POST /api/login`).

### Checking and fixing your code

Two Composer scripts cover the quality tools. Run them before opening a merge request.

```bash
composer test
```

Checks the code without modifying any file. It runs, in order:

- `test:phpcs`: PHP CS Fixer in dry-run mode (`@Symfony` rules)
- `test:phpstan`: PHPStan static analysis (level 6)
- `test:yaml`: YAML lint of the `config/` directory
- `test:twigcs`: Twig CS Fixer lint of the templates

```bash
composer fix
```

Automatically fixes what can be fixed: PHP code style (`fix:phpcs`) and Twig templates
(`fix:twigcs`). PHPStan errors cannot be fixed automatically and must be corrected by hand.
Review the changes with `git diff` before committing.

GrumPHP runs the same checks on the staged files at every commit and rejects commit
messages that do not follow Conventional Commits. If a commit is refused, run
`composer fix`, then `composer test`, and commit again.

### Participations

`GET /api/participations/{id}` returns one of the signed-in player's participations: `status`,
`startedAt`, `currentRiddleNumber`, `totalRiddles`, `elapsedSeconds`, `penaltySeconds` and
`currentRiddle`, the running riddle or `null`. Its `progress` holds `unlockedAt`, `attemptCount`
and the penalties already added on it. The answers (`acceptedAnswers`, `correctChoiceIds`,
`expectedToken`, the arrival point of a geo riddle) and the riddles not unlocked yet never leave
the server. Another player gets a 403.
