# Sillage

CRM local en PHP 8.2 avec PDO MySQL, mbstring et Bootstrap.

## Démarrage MySQL sous Windows

La base créée pour ce projet est `sillage_crm_646fbe65` sur `127.0.0.1:3306`.
Depuis ce dossier, lancez PowerShell et exécutez :

```powershell
.\start-mysql.ps1
```

Saisissez le mot de passe MySQL local du compte `root`. Pour utiliser un autre compte,
indiquez `-DatabaseUser nom_du_compte`. Le mot de passe est demandé à chaque lancement.
Ouvrez http://127.0.0.1:8767/ et gardez la fenêtre ouverte.

Le script utilise `C:\xampp\php\php.exe`. Le paramètre `-Php` permet de choisir
un autre exécutable PHP. `DB_DSN`, `DB_USER` et `DB_PASS` peuvent aussi être
définis dans l’environnement pour un autre mode de lancement.

## Fonctions

- Tableau de bord avec indicateurs, répartition et acquisition sur 14 jours.
- Pipeline par statut avec mise à jour depuis les cartes.
- Création et modification des leads, archivage et restauration.
- Recherche, tri, filtres, pagination et export CSV.
- Agenda des relances et rendez-vous, historique des interactions.
- Gestion des utilisateurs et affichage de leurs rôles.
- Visite guidée adaptée à chaque page.

Les administrateurs voient tous les leads. Les commerciaux voient les leurs.
Les dates utilisent Africa/Casablanca. La copie SQLite d’origine reste dans
`data/demo.sqlite`. Elle est indépendante de MySQL.

## Périmètre

Les campagnes et envois automatisés, l’intégration à un CRM externe, l’application
mobile native et la comptabilité restent hors périmètre.
