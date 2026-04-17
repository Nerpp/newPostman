# Pense-bete

## Demarrage

Depuis la racine du projet :

```bash
docker compose up -d --build
```

## Alias Symfony

Le raccourci Symfony se lance depuis la racine du projet :

```bash
./sf about
./sf cache:clear
./sf d:m:d
./sf d:m:m
```

Si tu veux taper `sf` sans `./` dans le terminal courant :

```bash
export PATH="$PWD:$PATH"
sf about
sf cache:clear
```

Pour utiliser une commande native de la Symfony CLI :

```bash
./sf cli version
./sf cli help
```

## Charger le site Symfony

Ouvrir :

```text
http://localhost:8000
```

## Charger phpMyAdmin

Ouvrir :

```text
http://localhost:8081
```

Identifiants utiles :

```text
root / root
app / app
```
