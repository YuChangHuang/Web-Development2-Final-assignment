#!/bin/bash
# Database import script for Ride Lab

echo "Importing schema..."
docker compose exec -T mysql mariadb -uroot -psecret123 < app/database/schema.sql

echo "Importing seed data..."
docker compose exec -T mysql mariadb -uroot -psecret123 < app/database/seed.sql

echo "Database import complete!"
