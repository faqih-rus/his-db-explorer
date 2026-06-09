# Docker Troubleshooting Guide

Complete troubleshooting guide for HIS DB Explorer Docker setup.

## General Diagnostics

### Check System Status
```bash
# List all containers
docker-compose ps

# Show detailed container info
docker-compose ps --all

# Check Docker daemon status
docker system info

# View disk usage
docker system df
```

### Check Logs
```bash
# View all logs
docker-compose logs

# Follow logs in real-time
docker-compose logs -f

# Specific service logs
docker-compose logs -f app       # PHP-FPM
docker-compose logs -f nginx     # Web server
docker-compose logs -f mysql     # Database
docker-compose logs -f redis     # Cache

# View last 100 lines
docker-compose logs --tail=100

# View logs with timestamps
docker-compose logs -t
```

## Common Issues & Solutions

### 1. Containers Won't Start

**Problem**: Docker containers fail to start or keep restarting

**Diagnosis**:
```bash
# Check container logs
docker-compose logs app

# Check if ports are in use
netstat -an | grep 80
netstat -an | grep 3306

# Check system resources
docker system df
free -m  # Linux
```

**Solutions**:

a) **Port already in use**
```bash
# Change ports in docker-compose.yml
ports:
  - "8080:80"      # Change from 80 to 8080
  - "3307:3306"    # Change from 3306 to 3307

# Restart
docker-compose down
docker-compose up -d
```

b) **Out of memory**
- Docker Desktop (Mac/Windows): Preferences → Resources → Increase Memory to 4GB+
- Linux: Check available system memory: `free -h`

c) **Disk space full**
```bash
# Clean up Docker
docker system prune -a

# Or check disk usage
docker system df
```

### 2. Database Connection Errors

**Problem**: Can't connect to MySQL

**Diagnosis**:
```bash
# Check if MySQL is running
docker-compose ps mysql

# Check MySQL logs
docker-compose logs mysql

# Test MySQL connectivity
docker-compose exec mysql mysqladmin ping -u root -p

# Check database exists
docker-compose exec mysql mysql -u laravel_user -p -e "SHOW DATABASES;"
```

**Solutions**:

a) **MySQL not starting**
```bash
# Wait longer for MySQL to initialize
# MySQL needs 10-30 seconds on first start

# Check logs for errors
docker-compose logs mysql

# If corrupted, remove volume and recreate
docker-compose down -v
docker-compose up -d mysql
docker-compose logs -f mysql  # Wait until "ready for connections"
```

b) **Wrong credentials**
```bash
# Check docker-compose.yml for environment variables
# Verify DB_HOST, DB_USER, DB_PASSWORD

# Test with correct credentials
docker-compose exec mysql mysql -u laravel_user -p his_db_explorer
# Enter password: laravel_password
```

c) **Application can't reach database**
```bash
# Ping MySQL from app container
docker-compose exec app ping mysql

# Test Laravel connection
docker-compose exec app php artisan tinker
>>> DB::connection()->getPdo()
```

### 3. Permission Denied Errors

**Problem**: File permission errors in container

**Symptoms**:
- "Permission denied" writing to storage/
- "Cannot create directory" errors
- Nginx 403 Forbidden errors

**Diagnosis**:
```bash
# Check file permissions
docker-compose exec app ls -la storage/
docker-compose exec app ls -la bootstrap/cache
```

**Solutions**:
```bash
# Fix storage directory permissions
docker-compose exec app chown -R www-data:www-data /var/www/html/storage
docker-compose exec app chmod -R 755 /var/www/html/storage

# Fix bootstrap cache permissions
docker-compose exec app chown -R www-data:www-data /var/www/html/bootstrap/cache
docker-compose exec app chmod -R 755 /var/www/html/bootstrap/cache

# Restart PHP-FPM
docker-compose restart app
```

### 4. Nginx 502 Bad Gateway

**Problem**: Nginx shows "502 Bad Gateway" error

**Diagnosis**:
```bash
# Check PHP-FPM status
docker-compose logs app

# Check if app container is running
docker-compose ps app

# Test PHP-FPM connectivity
docker-compose exec nginx curl app:9000
```

**Solutions**:

a) **PHP-FPM not running**
```bash
docker-compose restart app
docker-compose logs -f app
```

b) **PHP-FPM crashed**
```bash
# Check for PHP errors
docker-compose logs app

# Increase PHP resources in docker/php/local.ini
memory_limit = 512M
max_execution_time = 300

# Rebuild
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

c) **Nginx configuration error**
```bash
# Test Nginx config
docker-compose exec nginx nginx -t

# Check config file
docker-compose exec nginx cat /etc/nginx/conf.d/default.conf

# View Nginx error log
docker-compose logs nginx
```

### 5. Application Key Missing

**Problem**: "The base64:... encryption key may be invalid" error

**Diagnosis**:
```bash
# Check .env file
cat .env | grep APP_KEY

# Check if key is set
docker-compose exec app php artisan config:app
```

**Solutions**:
```bash
# Generate new key
docker-compose exec app php artisan key:generate

# Verify key was generated
docker-compose exec app php artisan config:app

# Clear cache
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan cache:clear
```

### 6. Migration Errors

**Problem**: Database migrations fail

**Diagnosis**:
```bash
# Check migration status
docker-compose exec app php artisan migrate:status

# View migration logs
docker-compose logs app | grep -i migration
```

**Solutions**:

a) **Migration fails on first run**
```bash
# Rollback all
docker-compose exec app php artisan migrate:reset

# Run fresh
docker-compose exec app php artisan migrate:fresh

# With seed data
docker-compose exec app php artisan migrate:fresh --seed
```

b) **Specific migration error**
```bash
# Get detailed error
docker-compose exec app php artisan migrate:status

# Rollback specific migration
docker-compose exec app php artisan migrate:rollback --step=1

# View migration file for issues
cat database/migrations/YYYY_MM_DD_HHMMSS_create_table_name.php
```

c) **Table exists error**
```bash
# Database already set up from previous attempt
docker-compose down -v  # Remove volumes

# Or manually drop tables
docker-compose exec mysql mysql -u laravel_user -p his_db_explorer
mysql> DROP TABLE IF EXISTS migrations;
mysql> DROP TABLE IF EXISTS users;
```

### 7. Slow Performance

**Problem**: Application runs slowly in Docker

**Windows/Mac Specific**:
```bash
# Check volume mount type
docker inspect {container_id} | grep Type

# Update docker-compose.yml to use delegated mode
volumes:
  - .:/var/www/html:delegated
```

**Linux Specific**:
```bash
# Check if using /mnt instead of /home
# Move project to /home directory if possible
```

**General Solutions**:
```bash
# Reduce logging overhead
LOG_LEVEL=error  # In .env

# Enable caching
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache

# Optimize autoloader
docker-compose exec app composer install --optimize-autoloader

# Allocate more resources to Docker
# Docker Desktop: Settings → Resources → Increase CPU/Memory
```

### 8. Storage Link Not Working

**Problem**: Storage symbolic link not created or not working

**Diagnosis**:
```bash
# Check if link exists
docker-compose exec app ls -la storage/

# Check Laravel configuration
docker-compose exec app php artisan config:filesystems
```

**Solutions**:
```bash
# Create storage link
docker-compose exec app php artisan storage:link

# If fails, create manually
docker-compose exec app ln -s /var/www/html/storage/app/public /var/www/html/public/storage

# Verify
docker-compose exec app ls -la public/storage
```

### 9. Redis Connection Issues

**Problem**: Can't connect to Redis or cache not working

**Diagnosis**:
```bash
# Check Redis status
docker-compose exec redis redis-cli ping

# Check if Redis is running
docker-compose ps redis

# Test from Laravel
docker-compose exec app php artisan tinker
>>> Cache::put('test', 'value', 3600)
>>> Cache::get('test')
```

**Solutions**:

a) **Redis not running**
```bash
docker-compose restart redis
docker-compose logs -f redis
```

b) **Wrong credentials/host**
```bash
# Verify in .env
REDIS_HOST=redis
REDIS_PORT=6379
REDIS_PASSWORD=null  # or set password if configured

# Test connection
docker-compose exec app redis-cli -h redis ping
```

c) **Redis memory full**
```bash
# Check Redis info
docker-compose exec redis redis-cli info memory

# Clear cache
docker-compose exec app php artisan cache:clear

# Or from Redis CLI
docker-compose exec redis redis-cli FLUSHALL
```

### 10. File Upload Issues

**Problem**: File uploads fail or files not accessible

**Diagnosis**:
```bash
# Check storage directory
docker-compose exec app ls -la storage/app/

# Check write permissions
docker-compose exec app touch storage/app/test.txt

# Check upload limits in PHP
docker-compose exec app php -r "echo ini_get('upload_max_filesize');"
```

**Solutions**:

a) **Insufficient upload limits**
```ini
# Edit docker/php/local.ini
upload_max_filesize = 100M
post_max_size = 100M

# Rebuild
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

b) **Storage directory not writable**
```bash
# Fix permissions
docker-compose exec app chown -R www-data:www-data /var/www/html/storage/app
docker-compose exec app chmod -R 755 /var/www/html/storage/app
```

c) **Storage link not working**
```bash
# Recreate storage link
docker-compose exec app php artisan storage:link

# Verify
docker-compose exec app ls -la public/storage
```

## Build Issues

### Build Fails

**Problem**: `docker-compose build` fails

**Solutions**:
```bash
# Build with no cache
docker-compose build --no-cache

# Check Docker disk space
docker system df

# Clean up unused images
docker image prune -a

# Verbose output
docker-compose build --verbose

# Check Dockerfile syntax
docker run --rm -i hadolint/hadolint < Dockerfile
```

### Image Too Large

**Problem**: Docker image is very large (> 1GB)

**Solutions**:
```bash
# Use production Dockerfile with multi-stage build
docker-compose -f docker-compose.prod.yml build

# Check image size
docker images | grep his-db-explorer

# Remove development dependencies
composer install --no-dev --optimize-autoloader
```

## Network Issues

### Can't Access Application

**Problem**: Can't reach http://localhost

**Diagnosis**:
```bash
# Check if Nginx is running
docker-compose ps nginx

# Check Nginx logs
docker-compose logs nginx

# Test from container
docker-compose exec nginx curl http://localhost
```

**Solutions**:
```bash
# Restart Nginx
docker-compose restart nginx

# Check port mapping
docker-compose ps

# Try different port
# Edit docker-compose.yml:
# ports:
#   - "8080:80"

# Access at http://localhost:8080
```

### Container Can't Reach External Services

**Problem**: Application can't reach external APIs or services

**Diagnosis**:
```bash
# Test connectivity from container
docker-compose exec app curl https://external-api.com

# Check DNS
docker-compose exec app nslookup google.com

# Check network
docker network inspect his-db-explorer_laravel_network
```

**Solutions**:
```bash
# Check Docker network
docker-compose down
docker-compose up -d

# Restart all services
docker-compose restart

# Check firewall (if on server)
sudo ufw status
sudo ufw allow 443
sudo ufw allow 80
```

## Data & Volume Issues

### Data Lost After Restart

**Problem**: Database or files disappear after stopping containers

**Diagnosis**:
```bash
# Check volumes
docker volume ls

# Inspect volume
docker volume inspect his-db-explorer_mysql_data
```

**Solutions**:
```bash
# Use proper docker-compose down (keeps volumes)
docker-compose down  # Keeps volumes

# Don't use -v unless you want to delete
docker-compose down -v  # WARNING: Deletes volumes
```

### Volume Mount Not Working

**Problem**: Changes in host not reflected in container

**Diagnosis**:
```bash
# Check volume mount
docker inspect {container_id} | grep Mounts

# Check file permissions
ls -la your-file
docker-compose exec app ls -la your-file
```

**Solutions**:
```bash
# Restart Docker
# Windows/Mac: Restart Docker Desktop
# Linux: systemctl restart docker

# Remount volumes
docker-compose down
docker-compose up -d

# For Mac/Windows, use delegated mode
volumes:
  - .:/var/www/html:delegated
```

## Environmental Variables

### Variables Not Taking Effect

**Problem**: Changes to .env not applied

**Diagnosis**:
```bash
# Check current env in container
docker-compose exec app env | grep APP_KEY

# Check .env file
cat .env
```

**Solutions**:
```bash
# Rebuild containers
docker-compose down
docker-compose build --no-cache
docker-compose up -d

# Or restart specific service
docker-compose restart app

# Clear config cache
docker-compose exec app php artisan config:clear
```

## Getting Help

### Collect Debug Information

When reporting issues, include:

```bash
# System info
docker --version
docker-compose --version

# Container status
docker-compose ps -a

# Full logs
docker-compose logs > debug_logs.txt

# Docker system info
docker system df > docker_disk.txt

# Error messages (clean of sensitive data)
```

### Useful Commands for Debugging

```bash
# Execute command in container
docker-compose exec app php artisan tinker

# View container filesystem
docker-compose exec app ls -la

# Monitor resource usage
docker stats

# Check network connectivity
docker-compose exec app ping mysql

# View running processes
docker top {container_name}

# Copy file from container
docker cp {container_id}:/path/file local_file

# Inspect container config
docker inspect {container_id}
```

## Performance Optimization

### Slow Queries

```bash
# Enable query logging
docker-compose exec app php artisan tinker
>>> DB::enableQueryLog()

# View slow queries
>>> DB::getQueryLog()

# Set long query time in MySQL
docker-compose exec mysql mysql -u root -p
mysql> SET GLOBAL long_query_time = 2;
mysql> SET GLOBAL slow_query_log = 'ON';
```

### High Memory Usage

```bash
# Check memory consumption
docker stats

# Reduce memory in PHP
# Edit docker/php/local.ini
memory_limit = 256M

# Reduce Redis memory
docker-compose exec redis redis-cli CONFIG SET maxmemory 256mb
```

## Emergency Recovery

### Complete Reset

```bash
# Warning: This deletes everything!
docker-compose down -v

# Remove images
docker image prune -a

# Start fresh
docker-compose up -d --build

# Re-run setup
docker-compose exec app php artisan migrate:fresh --seed
```

### Backup Before Reset

```bash
# Backup database
docker-compose exec mysql mysqldump -u laravel_user -p his_db_explorer > backup.sql

# Backup files
docker cp {container_id}:/var/www/html/storage ./backup_storage

# Then proceed with reset
```

---

**Need More Help?**

- Check Docker logs: `docker-compose logs`
- Review Docker documentation: https://docs.docker.com
- Laravel documentation: https://laravel.com/docs
- Check application logs: `storage/logs/laravel.log`
