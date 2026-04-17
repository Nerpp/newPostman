# Environnement Docker PHP 8.4 + Node.js pour Symfony

Ce projet fournit une base de développement avec :

- PHP 8.4 FPM avec Composer et Symfony CLI
- Nginx exposé sur `http://localhost:8000`
- Node.js 22 pour les commandes front et les serveurs de dev
- MySQL 8.4 avec stockage persistant

## Démarrage

```bash
docker compose up -d --build
```

Ensuite :

- application Symfony : `http://localhost:8000`
- MySQL : `127.0.0.1:3306`
- phpMyAdmin : `http://localhost:8081`
- shell PHP : `docker compose exec php sh`
- version PHP : `docker compose exec php php -v`
- installation Composer : `docker compose exec php composer install`
- version Symfony CLI : `docker compose exec php symfony version`
- commandes Symfony : `docker compose exec php symfony console`
- shell Node : `docker compose exec node sh`
- version Node : `docker compose exec node node -v`
- installation NPM : `docker compose exec node npm install`
- serveur front : `docker compose exec node npm run dev -- --host 0.0.0.0`
- shell MySQL : `docker compose exec db mysql -uapp -papp newpostman`

Les conteneurs `php` et `node` travaillent directement dans `/var/www/html/app`.

## Raccourci Symfony

Un wrapper local est disponible pour eviter de retaper `docker compose exec php symfony console` :

```bash
./sf cache:clear
./sf about
./sf d:m:d
./sf d:m:m
```

Le wrapper utilise maintenant la vraie Symfony CLI du conteneur `php`.

Pour acceder a une commande native de la Symfony CLI, utilise le mode `cli` :

```bash
./sf cli version
./sf cli help
./sf cli serve -d
```

Aliases pris en charge :

- `c:c` -> `cache:clear`
- `c:w` -> `cache:warmup`
- `d:m:d` -> `doctrine:migrations:diff`
- `d:m:m` -> `doctrine:migrations:migrate`
- `d:s:u` -> `doctrine:schema:update`
- `m:m` -> `make:migration`

Si tu veux taper `sf ...` sans `./`, ajoute temporairement le projet au `PATH` :

```bash
export PATH="$PWD:$PATH"
```

## Base de donnees

Par defaut :

- hote Docker : `db`
- hote local : `127.0.0.1`
- port : `3306`
- base : `newpostman`
- utilisateur : `app`
- mot de passe : `app`
- root : `root`
- phpMyAdmin : `http://localhost:8081`
- identifiants phpMyAdmin : `root` / `root` ou `app` / `app`

Tu peux surcharger ces valeurs en copiant `.env.example` vers `.env` puis en modifiant les variables.

## Structure

- `compose.yaml` : orchestration Docker
- `.env.example` : variables de configuration MySQL
- `docker/php/Dockerfile` : image PHP 8.4
- `docker/nginx/default.conf` : configuration Nginx
- `app/` : projet Symfony

## API rapide

- `GET /api/docs` : vue d'ensemble des ressources exposees et du format de reponse.
- Toutes les reponses de succes utilisent `{"data": ...}`.
- Les listes ajoutent `meta.count`.
- Les erreurs utilisent `{"error":{"code":"...","message":"...","details":[...]}}`.

Payload `ApiRequest` recommande :

```json
{
  "name": "List users",
  "method": "GET",
  "url": "https://api.example.test/users",
  "headers": [
    { "key": "Accept", "value": "application/json", "enabled": true }
  ],
  "queryParams": [
    { "key": "page", "value": "1", "enabled": true }
  ],
  "body": {
    "mode": "json",
    "content": { "active": true }
  },
  "authConfig": {
    "type": "bearer",
    "token": "{{API_TOKEN}}"
  }
}
```

Compatibilite conservee :

- `queryParameters` reste accepte en entree, mais `queryParams` est maintenant le champ normalise.
- `auth` reste accepte en entree, mais `authConfig` est maintenant le champ normalise.

## Endpoints principaux

- `GET /api/workspaces`
- `POST /api/workspaces`
- `GET /api/workspaces/{id}`
- `GET /api/workspaces/{id}/projects`
- `POST /api/workspaces/{id}/projects`
- `GET /api/workspaces/{id}/environments`
- `POST /api/workspaces/{id}/environments`
- `GET /api/projects/{id}`
- `POST /api/projects/{id}/members`
- `GET /api/projects/{id}/collections`
- `POST /api/projects/{id}/collections`
- `GET /api/collections/{id}`
- `PATCH /api/collections/{id}`
- `POST /api/collections/{id}/folders`
- `POST /api/collections/{id}/requests`
- `GET /api/requests/{id}`
- `PATCH /api/requests/{id}`
- `GET /api/requests/{id}/versions`
- `POST /api/requests/{id}/execute`
- `GET /api/requests/{id}/executions`
- `GET /api/request-executions/{id}`
- `GET /api/environments/{id}`
- `POST /api/environments/{id}/variables`
- `PATCH /api/environment-variables/{id}`

## Commandes utiles

```bash
docker compose up -d --build
docker compose exec php composer install
docker compose exec node npm install
./sf doctrine:migrations:migrate -n
docker compose exec node npm run build
```

Tests API si `php` n'est disponible que dans le conteneur :

```bash
docker compose exec php sh -lc "cd /var/www/html/app && php bin/phpunit tests/Controller/Api tests/Api"
```

## Verification manuelle

- Ouvrir `GET /api/docs` et verifier la presence de l'enveloppe `data` / `error`.
- Creer un workspace puis un projet et verifier `meta.count` sur les listes.
- Creer une collection puis une requete API avec `queryParams` et `authConfig`.
- Verifier que les secrets sont masques dans les reponses API et les snapshots.
- Executer une requete et verifier l'historique dans `/api/requests/{id}/executions`.
- Soumettre un JSON invalide et verifier un message d'erreur coherent.
- Soumettre un payload invalide et verifier `error.details`.
- Controler en base MySQL que `headers`, `query_params`, `auth_config`, `snapshot`, `metadata`, `request_snapshot` et `response_headers` sont bien en type `JSON`.
- Controler en base que les gros contenus (`url`, `description`, `response_body`, `error_message`, secrets) sont bien en `LONGTEXT`.
- Verifier la presence des index ajoutes sur les tables de requetes, collections, environnements et executions.

## Arrêt

```bash
docker compose down
```
# newPostman
