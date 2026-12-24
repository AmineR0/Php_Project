# Sillage

Application locale de gestion de leads en PHP 8.2 avec PDO, mbstring et Bootstrap. Les ressources sont incluses dans public/. Seul ce répertoire doit être exposé par le serveur.

## Démo SQLite

Depuis le dossier sillage, lancer les commandes suivantes. L’initialisation conserve les données existantes.

```sh
php setup.php --demo
php -S 127.0.0.1:8765 -t public
```

Ouvrir http://127.0.0.1:8765/ et utiliser admin@example.test ou salma@example.test avec le mot de passe Sillage-demo1. Utiliser uniquement des données fictives avec ces comptes.

## MySQL ou MariaDB

Créer une base vide dédiée avec CREATE DATABASE sillage CHARACTER SET utf8mb4. Utiliser un compte autorisé sur cette base. Adapter le port au serveur local et définir DB_PASS et ADMIN_PASSWORD dans le terminal. Choisir au moins 12 caractères pour le mot de passe initial.

```sh
export DB_DSN='mysql:host=127.0.0.1;port=3306;dbname=sillage;charset=utf8mb4'
export DB_USER=sillage
php setup.php
unset ADMIN_PASSWORD
php -S 127.0.0.1:8765 -t public
```

Le compte initial est admin@example.test. Son adresse est modifiable dans Utilisateurs. Conserver les variables DB_DSN, DB_USER et DB_PASS à chaque lancement. Les bases SQLite et MySQL sont indépendantes.

## Choix fonctionnels

Les commerciaux voient uniquement leurs propres leads. Les administrateurs gèrent les comptes et réaffectent les leads. La désactivation ne change pas le responsable des fiches existantes. Les cinq statuts sont librement modifiables. Les archives sont en lecture seule et peuvent être restaurées. Les relances et rendez-vous ouverts figurent dans l’agenda. Les interactions sont enregistrées comme terminées. Les dates utilisent Africa/Casablanca.

