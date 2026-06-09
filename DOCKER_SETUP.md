# Docker Setup Guide - HIS DB Explorer

This guide explains how to run the HIS DB Explorer application using Docker.

## Overview

The Docker setup provides a complete, containerized environment including:
- **PHP 8.2** with Laravel framework
- **Nginx** web server
- **MySQL 8.0** database
- **Redis** for caching and sessions
- All required PHP extensions

## Quick Start (Recommended)

### For Windows Users

1. Install [Docker Desktop for Windows](https://www.docker.com/products/docker-desktop)
2. Navigate to the project directory
3. Double-click `docker/setup.bat` and follow the prompts

### For Mac/Linux Users

1. Install [Docker Desktop for Mac](https://www.docker.com/products/docker-desktop) or [Docker Engine](https://docs.docker.com/engine/install/)
2. Install [Docker Compose](https://docs.docker.com/compose/install/)
3. Navigate to the project directory:
   ```bash
   cd his-db-explorer
   ```
4. Run the setup script:
   ```bash
   chmod +x docker/setup.sh
   ./docker/setup.sh
   ```

## Manual Setup

If the automated setup scripts don't work, follow these steps:

### 1. Build the Docker Image

```bash
docker-compose build
```

### 2. Start the Containers

```bash
docker-compose up -d
```

### 3. Wait for Services

Wait about 5-10 seconds for all services to start properly.

### 4. Install Dependencies

```bash
docker-compose exec app composer install
```

### 5. Generate Application Key

```bash
docker-compose exec app php artisan key:generate
```

### 6. Run Migrations

```bash
docker-compose exec app php artisan migrate
```

### 7. Create Storage Link (optional)

```bash
docker-compose exec app php artisan storage:link
```

## Access the Application

Once setup is complete:

- **Web Application**: http://localhost
- **MySQL Database**: Connect to `localhost:3306`
  - Username: `laravel_user`
  - Password: `laravel_password`
  - Database: `his_db_explorer`
- **Redis Cache**: `localhost:6379` (no password by default)

## File Structure

```
his-db-explorer/
├── Dockerfile              # Development image
├── Dockerfile.prod         # Production image
├── docker-compose.yml      # Development orchestration
├── docker-compose.prod.yml # Production orchestration
├── .dockerignore           # Files excluded from build
├── .env.docker             # Docker environment variables
├── .env.prod               # Production environment variables
└── docker/
    ├── README.md           # Detailed Docker documentation
    ├── setup.sh            # Linux/Mac setup script
    ├── setup.bat           # Windows setup script
    ├── nginx/
    │   ├── conf.d/
    │   │   └── default.conf # Nginx configuration
    │   └── ssl/             # SSL certificates (for HTTPS)
    └── php/
        └── local.ini       # PHP configuration
```

## Common Tasks

### View Application Logs

```bash
# View all logs
docker-compose logs -f

# View specific service
docker-compose logs -f app      # PHP-FPM
docker-compose logs -f nginx    # Nginx web server
docker-compose logs -f mysql    # MySQL database
docker-compose logs -f redis    # Redis cache
```

### Access Containers

```bash
# PHP container shell
docker-compose exec app bash

# MySQL database
docker-compose exec mysql mysql -u laravel_user -p his_db_explorer

# Run artisan commands
docker-compose exec app php artisan tinker
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
```

### Stop Services

```bash
# Stop without removing
docker-compose stop

# Stop and remove containers
docker-compose down

# Stop and remove everything including volumes
docker-compose down -v
```

### Restart Services

```bash
docker-compose restart
```

### Rebuild Images

```bash
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

## Environment Configuration

### Development (.env.docker)

The `.env.docker` file contains default settings for development. Key variables:

```env
APP_ENV=production        # Use 'production' for production
APP_DEBUG=false           # Set to 'true' for debugging
DB_HOST=mysql            # Container name
DB_DATABASE=his_db_explorer
DB_USERNAME=laravel_user
DB_PASSWORD=laravel_password
CACHE_DRIVER=redis
```

### Production (.env.prod)

For production deployment, use `.env.prod` and rename to `.env`:

```bash
cp .env.prod .env
# Edit .env with production values
docker-compose -f docker-compose.prod.yml up -d
```

Important changes for production:
- Change `APP_DEBUG=false`
- Update database credentials
- Set Redis password
- Configure email settings
- Use HTTPS (configure SSL certificates)

## Database Management

### Create a Backup

```bash
docker-compose exec mysql mysqldump -u laravel_user -p laravel_password \
  his_db_explorer > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Restore from Backup

```bash
docker-compose exec -T mysql mysql -u laravel_user -p laravel_password \
  his_db_explorer < backup_20240101_120000.sql
```

### Initialize Database with SQL Scripts

Place `.sql` files in the `sql/` directory. They will automatically run on first MySQL start.

## Troubleshooting

### Container Won't Start

```bash
# Check logs
docker-compose logs app

# Ensure all ports are free
docker-compose ps

# Check system resources
docker system df
```

### Port Already in Use

Edit `docker-compose.yml` and change port mappings:

```yaml
ports:
  - "8080:80"     # Use 8080 instead of 80
  - "3307:3306"   # Use 3307 instead of 3306
```

### Out of Memory

Allocate more memory in Docker Desktop preferences:
- Windows/Mac: Docker Desktop → Settings → Resources → Memory
- Increase to 4GB+ for comfortable development

### Database Connection Failed

```bash
# Wait for MySQL to be ready
docker-compose exec mysql mysqladmin ping -u root -p

# Verify database exists
docker-compose exec mysql mysql -u laravel_user -p -e "SHOW DATABASES;"
```

### Permission Denied Errors

```bash
docker-compose exec app chown -R www-data:www-data /var/www/html
docker-compose exec app chmod -R 755 /var/www/html/storage
```

### Slow Performance (Windows/Mac)

1. Use WSL 2 (Windows Subsystem for Linux 2) on Windows
2. Enable delegated mounts in docker-compose.yml:
   ```yaml
   volumes:
     - .:/var/www/html:delegated
   ```

## Production Deployment

### Using docker-compose.prod.yml

```bash
# Build production image
docker-compose -f docker-compose.prod.yml build --no-cache

# Start production environment
docker-compose -f docker-compose.prod.yml up -d

# Run migrations
docker-compose -f docker-compose.prod.yml exec app php artisan migrate --force
```

### Using Docker Registries

```bash
# Tag image for registry
docker tag his-db-explorer:latest your-registry/his-db-explorer:latest

# Push to registry
docker push your-registry/his-db-explorer:latest

# Pull and run
docker pull your-registry/his-db-explorer:latest
docker run -d your-registry/his-db-explorer:latest
```

### Health Checks

Services have health checks configured. View status:

```bash
docker-compose ps
```

Healthy services show "healthy" status.

## Advanced Configuration

### Enable HTTPS

1. Add SSL certificates to `docker/nginx/ssl/`
2. Update `docker/nginx/conf.d/default.conf` with SSL configuration
3. Restart Nginx:
   ```bash
   docker-compose restart nginx
   ```

### Scale Application

For load balancing, run multiple app instances:

```bash
docker-compose up -d --scale app=3
```

### Custom PHP Configuration

Edit `docker/php/local.ini` for PHP settings:

```ini
memory_limit = 512M        # Increase memory
max_execution_time = 300   # Increase timeout
upload_max_filesize = 200M # Increase upload size
```

Rebuild after changes:

```bash
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

## Useful Resources

- [Docker Documentation](https://docs.docker.com/)
- [Docker Compose Documentation](https://docs.docker.com/compose/)
- [Laravel Docker Best Practices](https://laravel.com/docs/10.x/deployment#docker)
- [Nginx Configuration](https://nginx.org/en/docs/)
- [PHP-FPM Documentation](https://www.php.net/manual/en/install.fpm.php)

## Support

For issues or questions:

1. Check container logs: `docker-compose logs -f`
2. Verify containers are running: `docker-compose ps`
3. Check system resources: `docker system df`
4. Review detailed Docker guide in `docker/README.md`

## Next Steps

After successful setup:

1. **Configure your application** in `.env`
2. **Run migrations**: `docker-compose exec app php artisan migrate`
3. **Seed database**: `docker-compose exec app php artisan db:seed`
4. **Access the app**: http://localhost
5. **Read documentation** in `docker/README.md` for advanced topics

---

**Happy Developing!** 🚀
