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

## Arrêt

```bash
docker compose down
```
# newPostman
