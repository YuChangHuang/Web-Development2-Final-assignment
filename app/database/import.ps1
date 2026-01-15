# Database import script for Ride Lab (PowerShell)

Write-Host "Importing schema..." -ForegroundColor Green
Get-Content app\database\schema.sql | docker compose exec -T mysql mariadb -uroot -psecret123

Write-Host "Importing seed data..." -ForegroundColor Green
Get-Content app\database\seed.sql | docker compose exec -T mysql mariadb -uroot -psecret123

Write-Host "Database import complete!" -ForegroundColor Green
