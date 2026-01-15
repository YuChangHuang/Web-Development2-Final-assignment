# How to Import Database Schema and Seed Data

There are several ways to import the database files. Choose the method that works best for you.

## Method 1: Using PowerShell Script (Windows - Easiest)

1. Make sure Docker containers are running:
   ```powershell
   docker compose up -d
   ```

2. Run the PowerShell script:
   ```powershell
   .\app\database\import.ps1
   ```

## Method 2: Using Docker Compose Exec (Manual)

Run these commands one at a time:

```powershell
# Import schema
Get-Content app\database\schema.sql | docker compose exec -T mysql mariadb -uroot -psecret123

# Import seed data
Get-Content app\database\seed.sql | docker compose exec -T mysql mariadb -uroot -psecret123
```

## Method 3: Using PHPMyAdmin (Easiest for Beginners)

1. Make sure Docker containers are running
2. Open your browser and go to: http://localhost:8080
3. Login with:
   - Server: `mysql`
   - Username: `root`
   - Password: `secret123`
4. Click on "SQL" tab in the top menu
5. Copy and paste the contents of `app/database/schema.sql` into the SQL textarea
6. Click "Go" to execute
7. Repeat steps 5-6 for `app/database/seed.sql`

## Method 4: Copy Files into Container

```powershell
# Copy schema file into container
docker compose cp app/database/schema.sql mysql:/tmp/schema.sql

# Copy seed file into container
docker compose cp app/database/seed.sql mysql:/tmp/seed.sql

# Execute schema
docker compose exec mysql mariadb -uroot -psecret123 < /tmp/schema.sql

# Execute seed
docker compose exec mysql mariadb -uroot -psecret123 < /tmp/seed.sql
```

## Method 5: Using Docker Exec with Bash

```powershell
# Import schema
docker compose exec mysql sh -c "mariadb -uroot -psecret123 < /app/database/schema.sql"

# Import seed
docker compose exec mysql sh -c "mariadb -uroot -psecret123 < /app/database/seed.sql"
```

## Verify Import

After importing, verify the database was created:

```powershell
docker compose exec mysql mariadb -uroot -psecret123 -e "SHOW DATABASES;"
```

You should see `ride_lab` in the list.

To check the tables:

```powershell
docker compose exec mysql mariadb -uroot -psecret123 ride_lab -e "SHOW TABLES;"
```

You should see: `users`, `body_measurements`, `bikes`, `my_bikes`

## Troubleshooting

- **Container not running**: Make sure you run `docker compose up -d` first
- **Permission denied**: Make sure you're in the project root directory
- **File not found**: Check that the SQL files exist in `app/database/`
