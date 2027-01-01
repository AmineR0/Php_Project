# Sillage — Lead Management CRM

Sillage is a local web app for managing sales leads. It is built with PHP, MySQL and Bootstrap. The interface is in French.

## Cahier des charges (EMSI — 3IIR G9)

See [the functional requirements and acceptance checklist](docs/CAHIER_DES_CHARGES.md).
MySQL is the reference database for the academic demonstration. SQLite is only
a portable alternative for local development. The assistant and additional CRM
tools are optional; the required workflows work without an AI service.

## Start on macOS / Linux with MySQL

Start your MySQL server and create a dedicated empty database (for example, via
MySQL Workbench or the MySQL client):

```sql
CREATE DATABASE IF NOT EXISTS sillage_crm_646fbe65 CHARACTER SET utf8mb4;
```

From the project folder, run:

```bash
bash start-mysql.sh --demo
```

Enter your MySQL password (or press Enter if your local account has no password).
For a fresh non-demo installation, use `--init` and choose the Sillage admin
password; for a database already initialized, omit the option. Run with
`DB_USER=your_mysql_user` if necessary. Open http://127.0.0.1:8767/.
Use a dedicated database for demo data; existing records are not reset.

## What can I do?

- **Tableau de bord** — see lead totals, status charts and upcoming work.
- **Leads** — add, edit, search, filter and export leads to CSV.
- **Pipeline** — move leads between sales stages.
- **Agenda** — view reminders and appointments by week or day.
- **Archives** — restore archived leads.
- **Utilisateurs** — view and manage users as an administrator.
- **Visite guidée** — open the guided tour.
- **Sombre / Clair** — switch between dark and light mode.

Administrators can see all leads. Commercial users see their own leads.

## Start on Windows

### 1. What you need

- PHP 8.2 or newer, with `pdo_mysql` and `mbstring`.
- A running MySQL or MariaDB server.
- The MySQL username and password for your local database.
- XAMPP can provide PHP. The launcher defaults to `C:\xampp\php\php.exe`.

### 2. Open the project folder

Open PowerShell in the folder containing `start-mysql.ps1`, `app.php` and `public`.

### 3. Start Sillage

Make sure MySQL is running, then run

```powershell
.\start-mysql.ps1
```

Enter the **MySQL password** when PowerShell asks for it. The default MySQL username is `root`.
Keep the PowerShell window open while using the app.

Open [http://127.0.0.1:8767/](http://127.0.0.1:8767/) in your browser.
Press `Ctrl+C` in PowerShell to stop the PHP server.

To use another MySQL username or PHP location

```powershell
.\start-mysql.ps1 -DatabaseUser your_mysql_user -Php "C:\xampp\php\php.exe"
```

If port 8767 is already in use, add `-Port 8768` and open
[http://127.0.0.1:8768/](http://127.0.0.1:8768/) instead.

### 4. Sign in

For the imported demo data, the administrator login is

| Field | Value |
| --- | --- |
| Email | `admin@example.test` |
| Password | `Sillage-demo1` |

The **Sillage login** and **MySQL password** are different. Use the MySQL password
only in the PowerShell prompt. Use the Sillage credentials on the web login page.
Demo accounts are for local testing only.

## Database setup

The existing Windows launcher connects to
`sillage_crm_646fbe65` on `127.0.0.1:3306`. That database was created in MySQL
for this project. GitHub does not include your local database or MySQL password.

### Setting up a fresh database

If you are running a fresh copy on another computer

1. Create an empty MySQL database named `sillage_crm_646fbe65` in MySQL Workbench.
2. Open PowerShell in the project folder.
3. Set the connection details for this PowerShell session, then initialize the tables.

```powershell
$env:DB_DSN = "mysql:host=127.0.0.1;port=3306;dbname=sillage_crm_646fbe65;charset=utf8mb4"
$env:DB_USER = "root"
$env:DB_PASS = Read-Host "MySQL password"
$env:ADMIN_PASSWORD = Read-Host "Initial Sillage admin password (at least 12 characters)"
& "C:\xampp\php\php.exe" setup.php
Remove-Item Env:ADMIN_PASSWORD
Remove-Item Env:DB_PASS
```

Use your actual MySQL username if it differs from `root`. The setup command creates
the tables and the initial `admin@example.test` account. Then start the app with
`.\start-mysql.ps1` and sign in using the admin password you chose.
The setup prompts above display input in the terminal. Do not share the passwords
or commit them to GitHub.

The app also supports an independent SQLite demo. To use it instead, set
`DB_DSN` to `sqlite:` followed by the full path to a SQLite file before running
`setup.php --demo` and starting PHP with the `public` directory as its document root.
The Windows MySQL launcher always selects MySQL.

## Project files

| File or folder | Purpose |
| --- | --- |
| `public/` | Browser entry point, styles, scripts and local assets |
| `app.php` | Handles application requests and lead actions |
| `view.php` | Dashboard, navigation, pipeline and lists |
| `forms.php` | Lead, activity and user forms |
| `db.php` | Database connection and shared database helper |
| `setup.php` | Creates database tables and initial data |
| `start-mysql.ps1` | Starts the app on Windows with MySQL |
| `data/` | Local database and runtime files, excluded from Git |

## Troubleshooting

| Problem | What to check |
| --- | --- |
| MySQL connection fails | Make sure MySQL is running and the username, password and database name match. |
| PHP is not found | Pass the correct executable path with `-Php`. |
| Missing PHP extension | Make sure `pdo_mysql` and `mbstring` are available in the PHP installation you launch. |
| Page does not open | Keep the launcher window open and use the URL printed there. |
| Old styles appear | Refresh the page with `Ctrl+F5`. |
| Login does not work | Check whether you are using the Sillage account for the selected database. |

## Sillage Assistant / Copilot

Open **Assistant** from the header. Chat history stays available across page
navigation during the signed-in session. The assistant can search and analyze
actual CRM data, open CRM pages, propose up to 10 modifications in one batch
(create/edit leads, change status, reassign, archive/restore, update priority,
value, tags and custom fields, schedule/edit/complete/reopen follow-ups).
Administrators can also manage custom-field definitions and user accounts.
Passwords are entered only in the confirmation form and never sent to OpenRouter.
Changes require a confirmation, are rechecked against the signed-in user's role,
and are executed as an all-or-nothing database transaction. The assistant never
runs arbitrary SQL, permanently deletes leads, or sends emails/SMS.

### Local mode (no API key needed)

Basic explicit commands work without an external provider, including:

- `stats`, `find Omar`, `today`, `open pipeline`, `export csv`
- `create lead Ahmed, ahmed@example.test`
- `move #1 to converted`
- `edit #1 company: Atlas` or `edit #1 priority: 2`
- `schedule #1 2030-01-02 10:00 Rappeler le client`
- `done #1 #5` (lead ID followed by activity ID)
- `archive #1`, `restore #1`

### Full conversational AI (OpenRouter)

Set a valid **personal** OpenRouter key before starting PHP, or save it locally
in `data/openrouter.key` (excluded from Git). The default model is
`openrouter/free`; optionally set `OPENROUTER_MODEL` to an available chat model
that reliably follows JSON instructions. PHP cURL must be installed.
Example on macOS or Linux (run from the project folder):

```sh
mkdir -p data
chmod 700 data
chmod 600 data/openrouter.key 2>/dev/null || true
read -s -p "OpenRouter API key: " KEY
printf '%s' "$KEY" > data/openrouter.key
unset KEY
chmod 600 data/openrouter.key
sh start.sh
```

The `read -s -p` command above is for Bash; macOS users can first run `bash`
or use a text editor to save the key in the ignored file. Do not commit it.
If the provider is unavailable or returns an invalid structured response,
the assistant falls back to local commands. The mode is displayed in the chat.
Only scoped CRM data and recent conversation messages are sent to the external
provider for AI answers; use synthetic demonstration data and follow your
organization's policies. The automated tests cover local-mode actions and
permissions without a paid API call.

## CRM tools

- **Analyses** shows conversion, acquisition and team performance for a date range.
- **Notifications** lists overdue actions and actions due within 24 hours.
- **Recherche** searches leads, tags, custom fields and interactions.
- **Import CSV** previews up to 500 rows and skips invalid or duplicate contacts.
- **Pipeline** supports dragging cards between stages. The status menu also works on touch devices.
- Lead details include manual priority, estimated value in MAD, tags and custom fields.
- Administrators manage custom fields from the sidebar. Scores combine stage, priority and follow-up timing.
- The sidebar can be collapsed on desktop. Theme and sidebar preferences are saved in the browser.

Existing databases gain the additional tables on the next application start.

## Project scope

The app covers local lead management, users, reminders, appointments, interaction
history and simple dashboard metrics. External CRM integrations, automated
marketing, automatic SMS or email, native mobile apps and accounting are outside
the current scope.

## Démarrage rapide — macOS / Linux (démo)

Depuis la racine du projet, avec PHP 8.2+ et les extensions `pdo_sqlite` et
`mbstring` installées :

```sh
# macOS, si PHP n'est pas déjà installé : brew install php
sh start.sh
```

Ouvrez http://127.0.0.1:8767/. Le script crée une base SQLite locale avec des
données fictives, puis démarre le serveur. Il conserve les données lors des
démarrages suivants. Utilisez `admin@example.test` ou `salma@example.test`
avec le mot de passe de démonstration `Sillage-demo1`. Pour changer le port,
utilisez `PORT=8768 sh start.sh`. Le mode démo ne doit pas être exposé sur Internet.

## Architecture technique

```text
Navigateur
  └── public/index.php  (point d'entrée HTTP)
        ├── security.php       (en-têtes, session, CSRF, export CSV)
        ├── app.php            (requêtes, authentification, autorisations)
        │     ├── db.php       (PDO, requêtes préparées)
        │     ├── crm_actions.php / crm_features.php
        │     ├── lead_filters.php
        │     └── chatbot.php  (OpenRouter, optionnel)
        └── view.php           (HTML)
              ├── forms.php / crm_pages.php
              └── public/      (CSS et JavaScript)
```

Le modèle relationnel contient cinq tables :

| Table | Fonction |
| --- | --- |
| users | Comptes, rôle administrateur, état actif |
| leads | Prospects, propriétaire, étape commerciale et archivage |
| activities | Relances, rendez-vous et historique liés à un lead |
| lead_details | Priorité, valeur estimée, tags et valeurs personnalisées |
| custom_fields | Définitions des champs personnalisés |

Un utilisateur possède plusieurs leads ; un lead possède plusieurs activités
et zéro ou une ligne de détails. Les requêtes sont filtrées selon le rôle :
administrateur = tous les leads ; commercial = uniquement les siens.
Les index sont créés par `php setup.php` (y compris pour une base déjà initialisée).
La base peut être migrée sans supprimer ses données.

## Validation et démonstration

```sh
php tests/unit.php
find . -name '*.php' -exec php -l {} \;
```

Les tests HTTP utilisent une base de démonstration **distincte** et Python 3.
Ne les lancez pas contre votre base réelle : ils créent, modifient, archivent et
restaurent un prospect. GitHub Actions lance les vérifications sous PHP 8.2 et
8.3, avec vérification JavaScript, tests unitaires et contrôle des workflows CRM.

Parcours conseillé pour la soutenance :

1. Se connecter en administrateur et présenter les indicateurs.
2. Créer un lead avec un e-mail, puis changer son statut depuis le pipeline.
3. Enregistrer une relance dans la fiche et consulter l'agenda.
4. Rechercher le prospect et exporter la sélection en CSV.
5. Consulter les analyses et montrer qu'un commercial ne voit que ses propres leads.
6. Montrer l'assistant si une clé OpenRouter de démonstration est configurée.

## Sécurité et limites

Les mots de passe sont hachés, les requêtes utilisent PDO, les formulaires
vérifient un jeton CSRF et les sorties HTML sont échappées. Les sessions
expirent après 30 minutes d'inactivité et les exports CSV neutralisent les
formules. Une limitation locale des tentatives de connexion est appliquée
à la session. Pour une exposition publique réelle, prévoir HTTPS, une limitation
des tentatives côté serveur indépendante des cookies, une stratégie de sauvegarde,
une surveillance et un audit de sécurité. L'assistant optionnel envoie des données
à OpenRouter : n'utilisez que des données fictives lors de la soutenance.
Toute ancienne clé accidentellement versionnée doit être révoquée chez le fournisseur.
