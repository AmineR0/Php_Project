# Conformité au cahier des charges — EMSI, 3IIR G9

Projet : application Web de gestion des leads (module Programmation PHP).
Référence : « Cahier_des_Charges_GROUP_1.pdf », 10 pages, sections 5 à 13.
Cette matrice décrit l'implémentation et les scénarios de recette, sans présumer
de la validation pédagogique de l'enseignant.

## Recette fonctionnelle

| Référence | Fonction | Vérification dans Sillage |
| --- | --- | --- |
| BF01 | Authentification | Connexion avec e-mail et mot de passe ; vérifier le refus des identifiants incorrects. |
| BF02 | Déconnexion | Déconnecter puis ouvrir une page métier ; seul l'écran de connexion est accessible. |
| BF03 | Administration des comptes | Utilisateurs : créer un commercial, modifier ses données, désactiver le compte et vérifier le refus de connexion. |
| BF04 | Création de lead | Nouveau lead : saisir un nom et au moins un moyen de contact ; vérifier l'enregistrement et les erreurs de saisie. |
| BF05 | Consultation, modification, suppression contrôlée | Ouvrir une fiche, modifier les coordonnées puis archiver le lead ; retrouver et restaurer depuis Archives. |
| BF06 | Recherche et filtres | Leads : rechercher par nom ou entreprise, sélectionner un statut et vérifier les résultats. |
| BF07 | Statuts | Modifier parmi Nouveau, Contacté, En négociation, Converti et Perdu depuis la fiche ou le pipeline. |
| BF08 | Relances | Fiche lead : ajouter un suivi de type Relance, consulter dans Agenda, modifier sa date puis clôturer. |
| BF09 | Rendez-vous | Ajouter un suivi de type Rendez-vous, saisir la date, le lieu et l'objet ; consulter le filtre Rendez-vous dans Agenda. |
| BF10 | Interactions | Ajouter un suivi de type Interaction avec une date, un canal et un compte rendu ; consulter le filtre Interactions de l'historique. |
| BF11 | Tableau de bord | Vérifier les cinq compteurs : total, nouveaux, en négociation, convertis, perdus ; ils ouvrent les listes correspondantes. |

## Exigences non fonctionnelles

- **Ergonomie et compatibilité** : interface française, Bootstrap local, CSS
  responsive, navigation cohérente ; tests de mise en page dans Chromium.
- **Sécurité** : sessions PHP, mots de passe hachés, contrôles serveur des rôles
  et de la propriété du lead, jetons CSRF, requêtes PDO préparées, échappement HTML.
- **Intégrité et fiabilité** : validation côté serveur, clés étrangères, états
  contrôlés, messages de succès et d'erreur.
- **Maintenabilité** : logique métier dans `app.php`, accès base dans `db.php`,
  vues dans `view.php` et `forms.php`, scripts et styles dans `public/`.
- **Performance** : index SQL, pagination des leads, agrégations SQL ;
  dimensionnement destiné à un petit service commercial, pas à un CRM industriel.

## Passage du MCD proposé au schéma physique

| Entité conceptuelle | Table physique et attributs |
| --- | --- |
| UTILISATEUR | `users` : id, name, email, password_hash, admin, active |
| LEAD | `leads` : id, owner_id, name, company, email, phone, source, stage, created_at, notes, archived |
| RELANCE | `activities` avec kind=0 : id, lead_id, author_id, scheduled, detail, context, done |
| RENDEZ_VOUS | `activities` avec kind=1 : scheduled (date/heure), context (lieu), detail (objet), done |
| INTERACTION | `activities` avec kind=2 : scheduled (date), context (canal obligatoire), detail (compte rendu) |

Le champ `name` conserve le nom complet plutôt que deux colonnes. Les trois
types de suivi sont séparés fonctionnellement, mais partagent une même table
avec un discriminant. Chaque activité référence un lead existant et son auteur.
Un utilisateur peut posséder plusieurs leads ; un lead peut avoir plusieurs
activités. Les fonctions supplémentaires utilisent `lead_details` et
`custom_fields`.

## Choix à confirmer avec l'enseignant (annexe A)

- Administrateur : visibilité de tous les leads et gestion des comptes ;
  commercial : uniquement les leads dont il est responsable.
- Les cinq statuts sont utilisés, sans transition supplémentaire imposée.
- Suppression logique (archivage réversible) plutôt que perte définitive.
- Relances et rendez-vous sont distingués par leur type, filtre et contenu ;
  valider le modèle physique mutualisé et le stockage du nom complet.
- Faire valider le planning, le rapport, les diagrammes définitifs et les
  livrables avec l'enseignant.

## Environnement et tests

PHP 8.2+, HTML5, CSS3, Bootstrap, JavaScript et **MySQL**. XAMPP peut fournir
l'environnement local ; VS Code peut servir à l'édition. Voir le README pour
les lanceurs Windows et macOS/Linux. La racine Web est `public/`.
L'option SQLite facilite seulement le développement local ; utiliser MySQL
pour la soutenance. Ne pas utiliser les identifiants de démonstration en production.

Les workflows GitHub Actions vérifient la syntaxe PHP/JS, les tests unitaires,
les parcours HTTP en SQLite et MySQL, les droits, les opérations de l'assistant
et la mise en page responsive. Consulter le résultat du dernier commit avant
la remise. Les scénarios ci-dessus constituent en complément une recette
manuelle à dérouler devant l'enseignant.

## Bonus, hors socle évalué

Assistant conversationnel, scores/priorités, tags, import/export CSV,
recherche globale, statistiques enrichies, thème sombre et visite guidée.
Le socle fonctionne sans clé d'IA ni service externe ; aucun CRM externe,
envoi automatique de SMS/e-mails, marketing automatisé, facturation ou application
mobile native n'est nécessaire.
