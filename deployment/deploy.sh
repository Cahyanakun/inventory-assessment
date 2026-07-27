#!/bin/bash
set -e

echo "Pulling latest code..."
git pull origin main

echo "Building new images..."
docker compose -f deployment/docker-compose.yml build

echo "Running migrations..."
docker compose -f deployment/docker-compose.yml run --rm app php artisan migrate --force

echo "Clearing and rebuilding caches..."
docker compose -f deployment/docker-compose.yml run --rm app php artisan config:cache
docker compose -f deployment/docker-compose.yml run --rm app php artisan route:cache
docker compose -f deployment/docker-compose.yml run --rm app php artisan view:cache

echo "Restarting services with new images..."
docker compose -f deployment/docker-compose.yml up -d --no-deps app worker scheduler nginx

echo "Deployment complete."
