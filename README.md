# Small PHP Data Browser

A lightweight, dataset-agnostic application built with PHP and SQLite. Drop in any CSV file with headers and the app builds itself around it. For sourcing CSV datasets you can use tools like [Kaggle](https://www.kaggle.com/datasets)

---
## How It Works
  
The app reads the headers from your CSV file and uses them to dynamically build the database schema, the browse table, the filter controls, the stats page, and the create/edit forms. Swap in a different CSV and the entire app adapts.

**Tech stack:**
- PHP 8.2 with Apache
- SQLite via PDO (single file database, no separate database server)
- Docker / Docker Compose

---
## Project Structure

```

db/seed.php         — CSV importer, used by both auto-seed and UI upload
public/index.php    — front controller and router
src/Database.php    — PDO connection, auto-initializes database on first boot
src/Repository.php  — all database queries, schema-aware at runtime
views/app.php       — all page templates as plain PHP functions (should be separated into own files if project becomes bigger)
Dockerfile          — PHP 8.2 + Apache + SQLite
docker-compose.yml  — container config, volumes, environment variables

```

---
## Getting Started

### Prerequisites
- Docker
- Docker Compose
### 1. Clone / extract the project
Set your current working directory to be the project

```bash

cd <path-to-project>

```

### 2. Configure environment (optional)
Open `docker-compose.yml` and set your environment variables:

```yaml

environment:

  DB_PATH: /var/www/html/db/data.db

  CSV_PATH: /var/www/html/db/your-file.csv

```

`DB_PATH` — where the SQLite database file is stored inside the container. Default is `data.db`. You generally don't need to change this.

`CSV_PATH` — full path to a CSV file inside the container to auto-seed the database on first boot. If not set or the file doesn't exist, the app starts with an empty database and prompts you to upload a CSV from the browser.

### 3. Build and start

```bash

docker compose up --build

```

On first boot the app will:
- Check if the database exists
- If `CSV_PATH` points to a valid file, import it automatically
- If no CSV is configured, start with an empty database and show the upload page
### 4. Open the app

```

http://localhost:8080

```

---
## Loading Data

There are two ways to get data into the app.
### Option A — Auto-seed via environment variable
Place your CSV in the `db/` directory and set `CSV_PATH` in `docker-compose.yml`:

```yaml

CSV_PATH: /var/www/html/db/your-file.csv

```

Then start the app. The CSV is imported automatically on first boot. If the database already exists it is left untouched.

### Option B — Upload from the browser

If no CSV is configured the app redirects to an upload page on first visit. You can also reach the upload page at any time via the **Upload CSV** link in the nav.

**Append** — adds rows from the new CSV to the existing table. Requires the incoming CSV to have exactly the same column headers as the current table. Any mismatch is rejected with a clear error.

**Replace** — wipes all existing data and rebuilds the table from the new CSV. A warning is shown when this option is selected. Use this when switching to a different dataset entirely.

---
## CSV Requirements

- First row must be column headers
- Headers are normalized automatically (`Race/Ethnicity` becomes `race_ethnicity`)
- Column types are detected automatically by sampling the first 50 rows
  - Columns where every non-empty value is numeric → stored as `REAL`
  - All other columns → stored as `TEXT`
- Missing values are stored as `NULL`
- The original CSV ID column (if present) is kept as a regular data column
- A separate auto-increment `id` column is always added as the internal primary key

---
## Resetting the Database
To wipe the database and start fresh:

```bash

docker compose down

docker volume rm <project-name>_db_data

docker compose up

ext:
docker system prune -a -f (can help to remove images if you're having issues)
```

Replace `<project-name>` with your project directory name — by default this is the folder name with underscores. You can confirm the volume name with `docker volume ls`.

---