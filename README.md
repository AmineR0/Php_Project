# Sillage — Lead Management CRM

Sillage is a local web app for managing sales leads. It is built with PHP, MySQL and Bootstrap. The interface is in French.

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

For the existing project on this computer, use

```powershell
Set-Location "C:\Users\azert\Documents\projets\MonP\projet.php\Php_Project"
```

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

## AI assistant

Sillage Assistant uses OpenRouter. Open **✦ Assistant** after signing in.
You can ask it to create or edit a lead, change its status, archive or restore
it, schedule a reminder or appointment, or complete an activity. Provide the
lead ID (and activity ID when completing a follow-up). Ask it to open a lead
search by name, company or status. Review each proposal and click
**Confirmer** to save changes, or **Ouvrir les résultats** to open a search.
The assistant receives a limited snapshot of leads and pending actions within
the signed in user's existing access. Common questions about today, tomorrow,
overdue actions and inactivity are filtered before the snapshot is sent.
Results are limited to 60 leads and 40 pending actions.

Each installation needs its own OpenRouter API key. Set the
`OPENROUTER_API_KEY` environment variable before starting PHP, or place the key
in `data/openrouter.key` on your local computer. The `data/` folder is excluded
from Git. Do not add the key to the repository.

PHP needs the cURL extension. The default model is `openrouter/free`.
Set `OPENROUTER_MODEL` to another OpenRouter model ID to change it.
Chat messages and the CRM snapshot are sent to OpenRouter to generate replies.
Review your organization's data sharing requirements before enabling the assistant.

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
