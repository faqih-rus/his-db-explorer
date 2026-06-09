# Docker Quick Reference Card

Quick reference for common Docker commands and tasks for HIS DB Explorer.

## 🚀 Quick Start

### Windows
```bash
cd docker
.\setup.bat
```

### Mac/Linux
```bash
cd docker
chmod +x setup.sh
./setup.sh
```

### Manual
```bash
docker-compose up -d                    # Start all services
docker-compose exec app php artisan migrate  # Run migrations
```

## 📊 Services Status

| Command | Purpose |
|---------|---------|
| `docker-compose ps` | Show all containers |
| `docker-compose ps app` | Check specific service |
| `docker stats` | View resource usage |
| `docker-compose logs -f` | View live logs |

## 🔧 Service Management

### Start/Stop
```bash
docker-compose up -d           # Start all services
docker-compose stop            # Stop without removing
docker-compose restart         # Restart all services
docker-compose restart app     # Restart specific service
docker-compose down            # Stop and remove containers
docker-compose down -v         # Stop and remove volumes (DATA LOSS!)
```

### View Logs
```bash
docker-compose logs -f              # All services
docker-compose logs -f app          # PHP-FPM only
docker-compose logs -f nginx        # Web server
docker-compose logs -f mysql        # Database
docker-compose logs -f redis        # Cache
docker-compose logs --tail=50       # Last 50 lines
```

## 🐘 PHP-FPM / Laravel

### Access Container
```bash
docker-compose exec app bash                    # Open shell
docker-compose exec app sh                      # Lighter shell
docker-compose exec app php artisan tinker      # Laravel REPL
```

### Artisan Commands
```bash
docker-compose exec app php artisan migrate                  # Run migrations
docker-compose exec app php artisan migrate:fresh           # Fresh migrations
docker-compose exec app php artisan db:seed                 # Seed database
docker-compose exec app php artisan cache:clear             # Clear cache
docker-compose exec app php artisan config:cache            # Cache config
docker-compose exec app php artisan route:cache             # Cache routes
docker-compose exec app php artisan view:cache              # Cache views
docker-compose exec app php artisan key:generate            # Generate APP_KEY
docker-compose exec app php artisan storage:link            # Create storage link
docker-compose exec app php artisan down                    # Maintenance mode
docker-compose exec app php artisan up                      # End maintenance mode
docker-compose exec app composer install                    # Install dependencies
docker-compose exec app composer update                     # Update dependencies
```

### Debugging
```bash
docker-compose exec app php artisan config:app              # Check config
docker-compose exec app php artisan route:list              # List routes
docker-compose exec app php artisan migrate:status          # Migration status
docker-compose exec app tail -f storage/logs/laravel.log    # View app logs
```

## 🗄️ MySQL Database

### Access Database
```bash
# MySQL CLI
docker-compose exec mysql mysql -u laravel_user -p his_db_explorer
# Password: laravel_password

# Execute query
docker-compose exec -T mysql mysql -u laravel_user -p laravel_password his_db_explorer < file.sql

# Execute command
docker-compose exec mysql mysql -u laravel_user -p -e "SHOW DATABASES;"
```

### Backup & Restore
```bash
# Backup
docker-compose exec -T mysql mysqldump -u laravel_user -p laravel_password his_db_explorer > backup.sql

# Backup all databases
docker-compose exec -T mysql mysqldump -u laravel_user -p laravel_password --all-databases > backup_all.sql

# Restore
docker-compose exec -T mysql mysql -u laravel_user -p laravel_password his_db_explorer < backup.sql

# Restore all
docker-compose exec -T mysql mysql -u root -p root_password < backup_all.sql
```

### Database Operations
```bash
# Check if database exists
docker-compose exec mysql mysql -u laravel_user -p -e "USE his_db_explorer; SHOW TABLES;"

# Drop database
docker-compose exec mysql mysql -u root -p -e "DROP DATABASE his_db_explorer;"

# Create database
docker-compose exec mysql mysql -u root -p -e "CREATE DATABASE his_db_explorer;"

# Check database size
docker-compose exec mysql mysql -u root -p -e "SELECT table_schema, ROUND(SUM(data_length+index_length)/1024/1024, 2) as size FROM information_schema.tables GROUP BY table_schema;"
```

## 💾 Redis Cache

### Access Redis
```bash
docker-compose exec redis redis-cli              # Connect to Redis
docker-compose exec redis redis-cli ping         # Test connection
docker-compose exec redis redis-cli FLUSHALL     # Clear all cache
docker-compose exec redis redis-cli INFO         # Get info
docker-compose exec redis redis-cli DBSIZE       # Database size
```

### Redis Commands
```bash
# In redis-cli
keys *                           # List all keys
get keyname                      # Get value
del keyname                      # Delete key
FLUSHDB                          # Clear current database
FLUSHALL                         # Clear all databases
```

## 🔒 Security & Configuration

### Update Environment Variables
```bash
# Edit .env file
nano .env

# Restart service to apply
docker-compose restart app
```

### Generate New Keys
```bash
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan jwt:secret        # If using JWT
```

### Change Passwords
```bash
# Edit docker-compose.yml
DB_PASSWORD=new_password
MYSQL_PASSWORD=new_password
MYSQL_ROOT_PASSWORD=new_root_password

# Rebuild
docker-compose down -v
docker-compose build --no-cache
docker-compose up -d
```

## 📦 Building & Deployment

### Build Images
```bash
docker-compose build                              # Build images
docker-compose build --no-cache                   # Force rebuild
docker-compose build --progress=plain             # Show build progress
docker-compose -f docker-compose.prod.yml build   # Production build
```

### Production Deployment
```bash
# Use production compose file
docker-compose -f docker-compose.prod.yml up -d

# With environment file
docker-compose -f docker-compose.prod.yml --env-file .env.prod up -d

# Verify
docker-compose -f docker-compose.prod.yml ps
```

### Push to Registry
```bash
docker tag his-db-explorer:latest registry.com/his-db-explorer:latest
docker push registry.com/his-db-explorer:latest
docker pull registry.com/his-db-explorer:latest
```

## 🧹 Cleanup & Maintenance

### Remove Unused Images
```bash
docker image prune -a              # Remove all dangling images
docker system prune -a             # Remove all unused resources
docker volume prune                # Remove unused volumes
```

### Storage Management
```bash
docker system df                   # Show disk usage
docker system prune -a --volumes   # Clean everything (CAREFUL!)
```

### Rebuild Everything
```bash
docker-compose down -v
docker-compose build --no-cache
docker-compose up -d
docker-compose exec app php artisan migrate:fresh --seed
```

## 🔍 Troubleshooting Quick Fixes

| Problem | Solution |
|---------|----------|
| Port already in use | Change port in `docker-compose.yml` |
| Permission denied | `docker-compose exec app chown -R www-data /var/www/html/storage` |
| 502 Bad Gateway | `docker-compose restart app` |
| Out of memory | Allocate more RAM to Docker |
| Can't connect to MySQL | Wait for MySQL to start, check logs |
| Changes not applied | Rebuild: `docker-compose build --no-cache` |
| Slow performance | Use `delegated` mounts on Mac/Windows |

## 📝 Log Examples

### Check for Errors
```bash
docker-compose logs app 2>&1 | grep -i error
docker-compose logs mysql 2>&1 | grep -i error
docker-compose logs nginx 2>&1 | grep -i error
```

### Monitor in Real-time
```bash
# Follow all logs
docker-compose logs -f

# Follow specific service
docker-compose logs -f app

# With timestamps
docker-compose logs -f -t
```

## 🌐 Access Points

| Service | Address | Credentials |
|---------|---------|-------------|
| Application | http://localhost | - |
| MySQL | localhost:3306 | laravel_user / laravel_password |
| Redis | localhost:6379 | (none by default) |
| Nginx | localhost:80 | - |

## 💡 Pro Tips

1. **Always backup before migrations**: `docker-compose exec mysql mysqldump -u root -p --all-databases > backup.sql`
2. **Cache config in production**: `docker-compose exec app php artisan config:cache`
3. **Use delegated mounts on Mac**: Add `:delegated` to volume mounts
4. **Check health**: `docker-compose exec mysql mysqladmin ping`
5. **Monitor resources**: `docker stats --no-stream`

## 📚 Documentation Files

- **DOCKER_SETUP.md** - Comprehensive setup guide
- **docker/README.md** - Detailed Docker documentation
- **DOCKER_DEPLOYMENT_CHECKLIST.md** - Pre-deployment checklist
- **DOCKER_TROUBLESHOOTING.md** - Detailed troubleshooting

## 🆘 Emergency Commands

```bash
# Kill all containers
docker kill $(docker ps -q)

# Remove all containers
docker rm $(docker ps -aq)

# Remove all images
docker rmi $(docker images -q)

# Reset everything (CAREFUL!)
docker system prune -a --volumes
```

## 📞 Need Help?

1. Check logs: `docker-compose logs`
2. Review DOCKER_TROUBLESHOOTING.md
3. Verify services running: `docker-compose ps`
4. Check Docker documentation: https://docs.docker.com

---

**Last Updated**: 2024

**For complete documentation, see DOCKER_SETUP.md**
