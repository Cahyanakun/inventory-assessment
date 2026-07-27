# DevOps & Deployment

Production deployment configurations for the Inventory Management System.

## Architecture

- **Multi-stage Dockerfile (`deployment/Dockerfile`)**: Decouples dependencies to minimize production image size and security surface.
  - Stage 1 (`composer-deps`): Production Composer dependencies.
  - Stage 2 (`node-build`): Vite/npm asset compilation.
  - Stage 3 (`production`): Clean PHP-FPM image containing only compiled assets and production code.
- **OPcache Configuration (`deployment/php/production.ini`)**: Set `opcache.validate_timestamps=0` for maximized performance. Code updates require a container restart to clear memory bytecode.
- **Docker Compose (`deployment/docker-compose.yml`)**:
  - `worker` is isolated to prevent resource contention.
  - `scheduler` runs a native container loop: `while true; do php artisan schedule:run; sleep 60; done`.
  - Queue worker runs with `--max-time=3600` to prevent memory leaks.
- **Production Environment (`deployment/.env.docker.example`)**: Forces `APP_DEBUG=false`, log level `error`, and Redis backend cache/session drivers.

## Setup Instructions

1. **Clone repository**:
   ```bash
   git clone <repo_url> inventory-prod
   cd inventory-prod
   ```
2. **Environment config**:
   ```bash
   cp deployment/.env.docker.example deployment/.env.docker
   # Configure DB/Redis passwords and APP_KEY
   ```
3. **SSL Certificates**: Place `fullchain.pem` and `privkey.pem` under `deployment/nginx/ssl/`.
4. **Build & Start**:
   ```bash
   docker compose -f deployment/docker-compose.yml up -d --build
   ```
5. **Initial Setup**:
   ```bash
   docker compose -f deployment/docker-compose.yml exec app php artisan key:generate
   docker compose -f deployment/docker-compose.yml exec app php artisan migrate --force
   ```
6. **Automation**: Run `./deployment/deploy.sh` to redeploy subsequent code changes.
