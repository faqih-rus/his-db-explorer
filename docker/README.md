# Docker Setup for HIS DB Explorer

This directory contains Docker configuration files for running the HIS DB Explorer application in containers.

## Files Included

- **Dockerfile** - PHP 8.2-FPM application container
- **docker-compose.yml** - Orchestration file for all services
- **docker/nginx/conf.d/default.conf** - Nginx web server configuration
- **docker/php/local.ini** - PHP configuration
- **.dockerignore** - Files to exclude from Docker build
- **.env.docker** - Environment variables for Docker

## Services

The docker-compose setup includes:

1. **App** (PHP-FPM) - Laravel application runtime
2. **Nginx** - Web server
3. **MySQL 8.0** - Database server
4. **Redis** - Cache/session storage (optional)

## Prerequisites

- Docker and Docker Compose installed
- At least 2GB available RAM
- Port 80, 443, 3306, 6379 not in use (or modify in docker-compose.yml)

## Quick Start

### 1. Build and Start Containers

```bash
docker-compose up -d --build
```

### 2. Install Dependencies (if not already done)

```bash
docker-compose exec app composer install
```

### 3. Generate Application Key

```bash
docker-compose exec app php artisan key:generate
```

### 4. Run Database Migrations

```bash
docker-compose exec app php artisan migrate
```

### 5. Run Database Seeders (optional)

```bash
docker-compose exec app php artisan db:seed
```

## Access the Application

- **Web Application**: http://localhost
- **MySQL Database**: localhost:3306
- **Redis**: localhost:6379

## Useful Commands

### View Logs

```bash
# View Nginx logs
docker-compose logs -f nginx

# View PHP logs
docker-compose logs -f app

# View MySQL logs
docker-compose logs -f mysql

# View all logs
docker-compose logs -f
```

### Execute Artisan Commands

```bash
docker-compose exec app php artisan {command}
```

Examples:
```bash
docker-compose exec app php artisan tinker
docker-compose exec app php artisan route:list
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan view:cache
```

### Access MySQL Database

```bash
docker-compose exec mysql mysql -u laravel_user -p his_db_explorer
# Password: laravel_password
```

Or use a MySQL client pointing to `localhost:3306` with the credentials above.

### Access PHP Container

```bash
docker-compose exec app bash
```

### View Container Status

```bash
docker-compose ps
```

### Stop All Containers

```bash
docker-compose down
```

### Stop and Remove All Data

```bash
docker-compose down -v
```

## Environment Variables

### Docker-Specific Configuration

Edit the following in `docker-compose.yml` if needed:

- **Database credentials** (DB_USERNAME, DB_PASSWORD, DB_DATABASE)
- **MySQL root password** (MYSQL_ROOT_PASSWORD)
- **Port mappings** (default: 80 for HTTP, 3306 for MySQL, 6379 for Redis)
- **PHP memory limit** - Edit `docker/php/local.ini`

### Use .env.docker

Copy `.env.docker` to `.env`:

```bash
cp .env.docker .env
```

Then update values as needed for your environment.

## Production Considerations

For production deployment:

1. **Enable HTTPS**: Add SSL certificates to `docker/nginx/ssl/`
2. **Update Nginx config**: Uncomment and configure SSL in `docker/nginx/conf.d/default.conf`
3. **Set APP_DEBUG=false**: In `.env` file
4. **Change default passwords**: For MySQL and other services
5. **Use environment-specific .env**: Create `.env.production`
6. **Optimize Docker images**: Use multi-stage builds
7. **Enable OPCache**: Already configured in `docker/php/local.ini`
8. **Set up monitoring**: Add health checks and logging
9. **Use external database**: For better performance and backup
10. **Configure backups**: Regular MySQL/data backups

## Troubleshooting

### Container fails to start

```bash
docker-compose logs {service_name}
```

### Port already in use

Change ports in `docker-compose.yml`:
```yaml
ports:
  - "8080:80"  # Change 8080 to desired port
```

### Permission issues

```bash
docker-compose exec app chown -R www-data:www-data /var/www/html
docker-compose exec app chmod -R 755 /var/www/html/storage
```

### Slow performance on Windows/Mac

The `volumes` mount can be slow. Consider:
- Using Docker Desktop's "Shared Drives" optimization
- Using named volumes instead of bind mounts
- Enabling `delegated` or `cached` mode in compose file

### Database connection refused

Wait for MySQL to be ready:
```bash
docker-compose logs mysql
```

Check MySQL is running:
```bash
docker-compose exec mysql mysqladmin ping
```

### Out of Memory

Increase Docker Desktop memory allocation in preferences/settings.

## Development Workflow

### Hot Reload

Changes to PHP files are automatically reflected. No rebuild needed.

### Database Changes

```bash
# Create a new migration
docker-compose exec app php artisan make:migration create_table_name

# Run migrations
docker-compose exec app php artisan migrate

# Rollback
docker-compose exec app php artisan migrate:rollback
```

### Debugging

Enable debug mode temporarily in `.env`:
```
APP_DEBUG=true
```

Then restart:
```bash
docker-compose restart app
```

## Additional Resources

- Laravel Documentation: https://laravel.com/docs/10.x
- Docker Documentation: https://docs.docker.com
- Docker Compose Documentation: https://docs.docker.com/compose/

## Support

For issues or questions about Docker setup, check:
1. Docker logs: `docker-compose logs`
2. Container status: `docker-compose ps`
3. Application error logs: `storage/logs/`
