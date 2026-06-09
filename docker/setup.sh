#!/bin/bash
set -euo pipefail

echo "=================================="
echo "HIS DB Explorer Docker Setup"
echo "=================================="

GREEN='\033[0;32m'
BLUE='\033[0;34m'
RED='\033[0;31m'
NC='\033[0m'

# Cek Docker terpasang
if ! command -v docker &> /dev/null; then
    echo -e "${RED}Error: Docker tidak terpasang.${NC}"; exit 1
fi

# docker compose (v2) atau docker-compose (v1)
if docker compose version &> /dev/null; then
    DC="docker compose"
elif command -v docker-compose &> /dev/null; then
    DC="docker-compose"
else
    echo -e "${RED}Error: Docker Compose tidak terpasang.${NC}"; exit 1
fi

# Cek izin akses Docker daemon
if ! docker info &> /dev/null; then
    echo -e "${RED}Error: Tidak bisa mengakses Docker daemon (Permission denied).${NC}"
    echo "Jalankan: sudo usermod -aG docker \$USER && newgrp docker"
    echo "Lalu logout/login dan ulangi skrip ini."
    exit 1
fi

echo -e "${BLUE}Step 1: Building Docker images...${NC}"
$DC build --no-cache

echo -e "${BLUE}Step 2: Starting containers...${NC}"
$DC up -d

echo -e "${BLUE}Step 3: Waiting for services to be ready...${NC}"
# Tunggu MySQL benar-benar siap (bukan sekadar sleep)
echo "Menunggu MySQL..."
until $DC exec -T mysql mysqladmin ping -h localhost --silent &> /dev/null; do
    sleep 2
done
echo "MySQL siap."

echo -e "${BLUE}Step 4: Installing composer dependencies...${NC}"
$DC exec -T app composer install

echo -e "${BLUE}Step 5: Generating application key...${NC}"
$DC exec -T app php artisan key:generate

echo -e "${BLUE}Step 6: Creating storage link...${NC}"
$DC exec -T app php artisan storage:link

echo -e "${BLUE}Step 7: Running database migrations...${NC}"
$DC exec -T app php artisan migrate --seed --force

echo ""
echo -e "${GREEN}=================================="
echo "Setup Complete!"
echo "==================================${NC}"
echo ""
echo "Your application is now running!"
echo ""
echo -e "${BLUE}Access Points:${NC}"
echo "  Web Application:  http://localhost"
echo "  MySQL:            localhost:3306"
echo "  Redis:            localhost:6379"
echo ""
echo -e "${BLUE}Database Credentials:${NC}"
echo "  Username: laravel_user"
echo "  Password: laravel_password"
echo "  Database: his_db_explorer"
echo ""
echo -e "${BLUE}Useful Commands:${NC}"
echo "  View logs:        $DC logs -f"
echo "  Stop services:    $DC down"
echo "  MySQL shell:      $DC exec mysql mysql -u laravel_user -p"
echo "  PHP shell:        $DC exec app bash"
echo "  Artisan command:  $DC exec app php artisan {command}"
echo ""