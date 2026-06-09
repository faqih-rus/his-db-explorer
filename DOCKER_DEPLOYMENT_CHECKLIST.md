# Docker Deployment Checklist

Use this checklist before deploying your HIS DB Explorer application to production using Docker.

## Pre-Deployment

- [ ] All dependencies installed and tested locally
- [ ] Application tested thoroughly in Docker development environment
- [ ] All migrations created and tested
- [ ] Database seeders verified (if applicable)
- [ ] Environment-specific configuration prepared
- [ ] SSL/HTTPS certificates obtained (Let's Encrypt recommended)
- [ ] Domain name configured and DNS updated
- [ ] Backup strategy defined and tested
- [ ] Monitoring and logging configured

## Docker Image Preparation

- [ ] `Dockerfile.prod` reviewed and optimized
- [ ] Base image updated to latest stable PHP 8.2
- [ ] Unnecessary packages removed from build
- [ ] Layer caching optimized for faster builds
- [ ] Image scanned for security vulnerabilities:
  ```bash
  docker scan your-image:latest
  ```
- [ ] Image size reasonable (typically < 500MB)
- [ ] Build tested successfully:
  ```bash
  docker-compose -f docker-compose.prod.yml build
  ```

## Environment Configuration

- [ ] `.env.prod` configured with production values:
  - [ ] `APP_ENV=production`
  - [ ] `APP_DEBUG=false`
  - [ ] `APP_KEY` set (generate with `php artisan key:generate`)
  - [ ] `APP_URL` set to production domain
  - [ ] Database credentials changed from defaults
  - [ ] Redis password set and changed from defaults
  - [ ] Mail configuration updated
  - [ ] All API keys and secrets configured

- [ ] `docker-compose.prod.yml` reviewed:
  - [ ] Correct image names and versions
  - [ ] Port mappings appropriate
  - [ ] Volume mounts correct
  - [ ] Environment variables passed correctly
  - [ ] Resource limits configured (if needed)

## Database Configuration

- [ ] MySQL version compatible with application
- [ ] Database character set: `utf8mb4` (supports emojis, etc.)
- [ ] Database collation: `utf8mb4_unicode_ci`
- [ ] Backup volume configured
- [ ] Database credentials strong (minimum 16 characters)
- [ ] Database name matches application needs
- [ ] Initial data/seeders prepared
- [ ] Migration rollback tested

## Security Configuration

- [ ] SSH keys generated for container registry (if applicable)
- [ ] SSL certificates configured in Nginx
  - [ ] Certificate path: `docker/nginx/ssl/`
  - [ ] Key path: `docker/nginx/ssl/`
  - [ ] HTTP to HTTPS redirect enabled
- [ ] Nginx security headers configured:
  - [ ] X-Frame-Options
  - [ ] X-Content-Type-Options
  - [ ] X-XSS-Protection
  - [ ] Strict-Transport-Security (HSTS)
- [ ] CORS configuration reviewed (if applicable)
- [ ] Rate limiting configured
- [ ] SQL injection protections active
- [ ] CSRF tokens enabled

## Redis Configuration

- [ ] Redis password set to strong value
- [ ] Redis persistence enabled:
  ```
  appendonly yes
  ```
- [ ] Memory eviction policy configured:
  ```
  maxmemory-policy allkeys-lru
  ```
- [ ] Redis backups configured

## Nginx Configuration

- [ ] Gzip compression enabled
- [ ] Static asset caching configured
- [ ] SSL/TLS configuration correct:
  - [ ] TLS 1.2+ only
  - [ ] Modern cipher suites
- [ ] Request timeouts appropriate
- [ ] Client body size limit set
- [ ] Security headers configured
- [ ] Upstream connection pooling optimized

## PHP Configuration

- [ ] `memory_limit` appropriate for workload (256M+ recommended)
- [ ] `max_execution_time` suitable for long-running tasks
- [ ] `post_max_size` and `upload_max_filesize` sufficient
- [ ] `opcache` enabled and optimized
- [ ] Error logging configured to file
- [ ] `display_errors` disabled
- [ ] Session settings secure
- [ ] Timezone configured correctly

## Application Configuration

- [ ] `APP_DEBUG=false`
- [ ] `.env` file secured (not in Docker image)
- [ ] Application key generated
- [ ] Config cache built:
  ```bash
  php artisan config:cache
  ```
- [ ] Route cache built:
  ```bash
  php artisan route:cache
  ```
- [ ] View cache built:
  ```bash
  php artisan view:cache
  ```
- [ ] All scheduled tasks configured in crontab (if using queues)

## Storage & Uploads

- [ ] Upload directory exists and writable
- [ ] Storage directory permissions correct (755 for directories, 644 for files)
- [ ] Disk space sufficient for expected usage
- [ ] Backup strategy includes storage volumes
- [ ] Cleanup jobs configured for old uploads

## Monitoring & Logging

- [ ] Application logs configured:
  ```
  LOG_CHANNEL=stack
  LOG_LEVEL=error
  ```
- [ ] Centralized logging solution ready (ELK, Datadog, etc.)
- [ ] Error tracking configured (Sentry, Rollbar, etc.)
- [ ] Health check endpoints verified
- [ ] Monitoring alerts configured
- [ ] Container resource limits set (CPU, memory)
- [ ] Auto-restart policy configured

## Backup & Recovery

- [ ] Database backup automated:
  ```bash
  docker-compose exec -T mysql mysqldump -u user -p --all-databases
  ```
- [ ] Backup location is off-site or redundant
- [ ] Backup retention policy defined
- [ ] Recovery procedure tested
- [ ] Point-in-time recovery capability available

## Container Registry (if applicable)

- [ ] Repository created in registry
- [ ] Registry credentials secured
- [ ] Image tagged appropriately:
  ```bash
  docker tag app:latest registry/app:latest
  ```
- [ ] Image scanned for vulnerabilities
- [ ] Image pushed to registry:
  ```bash
  docker push registry/app:latest
  ```

## Orchestration (if using Kubernetes/Docker Swarm)

- [ ] Helm charts created (if Kubernetes)
- [ ] Service mesh configured (optional)
- [ ] Ingress controller configured
- [ ] Load balancing configured
- [ ] Auto-scaling policies defined
- [ ] Resource requests/limits set

## Testing in Production

- [ ] Test deployment to staging environment first
- [ ] Smoke tests passed:
  - [ ] Application loads
  - [ ] Database connects
  - [ ] Cache works
  - [ ] Emails send (if applicable)
- [ ] Load testing completed
- [ ] Failover tested
- [ ] Rollback procedure tested

## Deployment Execution

- [ ] Maintenance mode enabled (optional):
  ```bash
  docker-compose exec app php artisan down
  ```
- [ ] Database backed up:
  ```bash
  docker-compose exec mysql mysqldump -u user -p database > backup.sql
  ```
- [ ] Pull latest image (if using registry)
- [ ] Run migrations (if needed):
  ```bash
  docker-compose exec app php artisan migrate --force
  ```
- [ ] Clear caches (if needed):
  ```bash
  docker-compose exec app php artisan cache:clear
  ```
- [ ] Run seeders (if needed):
  ```bash
  docker-compose exec app php artisan db:seed --force
  ```
- [ ] Restart containers:
  ```bash
  docker-compose restart
  ```
- [ ] Maintenance mode disabled:
  ```bash
  docker-compose exec app php artisan up
  ```

## Post-Deployment Verification

- [ ] Application is accessible via domain
- [ ] HTTPS works and certificate is valid
- [ ] Login functionality works
- [ ] Core features tested
- [ ] Database queries respond correctly
- [ ] File uploads work (if applicable)
- [ ] Emails send correctly (if applicable)
- [ ] All external integrations working
- [ ] Performance acceptable
- [ ] No error logs in application logs
- [ ] Monitoring dashboards showing normal metrics

## Ongoing Maintenance

- [ ] Daily backup verification
- [ ] Weekly security patches checked
- [ ] Monthly performance review
- [ ] Quarterly disaster recovery drill
- [ ] Regular log analysis
- [ ] Container registry maintenance
- [ ] Dependency updates planned

## Rollback Plan

- [ ] Previous version available
- [ ] Rollback procedure documented
- [ ] DNS failover configured (if applicable)
- [ ] Team trained on rollback process
- [ ] Rollback tested in non-production

## Communication

- [ ] Stakeholders notified of deployment time
- [ ] Support team briefed on changes
- [ ] Monitoring team alerted
- [ ] On-call schedule confirmed
- [ ] Runbook updated
- [ ] Post-deployment communication scheduled

---

**Last Checked**: _______________

**Deployed By**: _______________

**Deployment Time**: _______________

**Notes**: 
```

```

## Useful Commands for Deployment

```bash
# Build production image
docker-compose -f docker-compose.prod.yml build --no-cache

# Push to registry
docker push your-registry/his-db-explorer:latest

# Deploy
docker-compose -f docker-compose.prod.yml pull
docker-compose -f docker-compose.prod.yml down
docker-compose -f docker-compose.prod.yml up -d

# Verify deployment
docker-compose ps
docker-compose logs -f

# Backup database before deployment
docker-compose exec mysql mysqldump -u laravel_user -p --all-databases > backup.sql
```

Remember: **Test in staging before production!**
