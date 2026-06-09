#!/bin/bash

echo "=================================="
echo "HIS DB Explorer Docker Setup"
echo "=================================="

# Colors for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Check if Docker is installed
if ! command -v docker &> /dev/null; then
    echo "Error: Docker is not installed. Please install Docker first."
    exit 1
fi

if ! command -v docker-compose &> /dev/null; then
    echo "Error: Docker Compose is not installed. Please install Docker Compose first."
    exit 1
fi

echo -e "${BLUE}Step 1: Building Docker images...${NC}"
docker-compose build --no-cache

echo -e "${BLUE}Step 2: Starting containers...${NC}"
docker-compose up -d

echo -e "${BLUE}Step 3: Waiting for services to be ready...${NC}"
sleep 5

echo -e "${BLUE}Step 4: Installing composer dependencies...${NC}"
docker-compose exec -T app composer install

echo -e "${BLUE}Step 5: Generating application key...${NC}"
docker-compose exec -T app php artisan key:generate

echo -e "${BLUE}Step 6: Creating storage directories...${NC}"
docker-compose exec -T app php artisan storage:link

echo -e "${BLUE}Step 7: Running database migrations...${NC}"
docker-compose exec -T app php artisan migrate --seed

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
echo "  View logs:        docker-compose logs -f"
echo "  Stop services:    docker-compose down"
echo "  MySQL shell:      docker-compose exec mysql mysql -u laravel_user -p"
echo "  PHP shell:        docker-compose exec app bash"
echo "  Artisan command:  docker-compose exec app php artisan {command}"
echo ""
