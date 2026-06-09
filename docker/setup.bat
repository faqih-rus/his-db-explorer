@echo off
setlocal enabledelayedexpansion

echo ==================================
echo HIS DB Explorer Docker Setup
echo ==================================
echo.

REM Check if Docker is installed
where docker >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo Error: Docker is not installed. Please install Docker Desktop first.
    pause
    exit /b 1
)

where docker-compose >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo Error: Docker Compose is not installed. Please install Docker Desktop first.
    pause
    exit /b 1
)

echo Step 1: Building Docker images...
docker-compose build --no-cache
if %ERRORLEVEL% NEQ 0 (
    echo Error: Failed to build Docker images.
    pause
    exit /b 1
)

echo.
echo Step 2: Starting containers...
docker-compose up -d
if %ERRORLEVEL% NEQ 0 (
    echo Error: Failed to start containers.
    pause
    exit /b 1
)

echo.
echo Step 3: Waiting for services to be ready...
timeout /t 5 /nobreak

echo.
echo Step 4: Installing composer dependencies...
docker-compose exec -T app composer install
if %ERRORLEVEL% NEQ 0 (
    echo Warning: Composer install had issues but continuing...
)

echo.
echo Step 5: Generating application key...
docker-compose exec -T app php artisan key:generate
if %ERRORLEVEL% NEQ 0 (
    echo Error: Failed to generate application key.
    pause
    exit /b 1
)

echo.
echo Step 6: Creating storage directories...
docker-compose exec -T app php artisan storage:link
if %ERRORLEVEL% NEQ 0 (
    echo Warning: Storage link creation had issues but continuing...
)

echo.
echo Step 7: Running database migrations...
docker-compose exec -T app php artisan migrate --seed
if %ERRORLEVEL% NEQ 0 (
    echo Warning: Database migration had issues but continuing...
)

echo.
echo ==================================
echo Setup Complete!
echo ==================================
echo.
echo Your application is now running!
echo.
echo Access Points:
echo   Web Application:  http://localhost
echo   MySQL:            localhost:3306
echo   Redis:            localhost:6379
echo.
echo Database Credentials:
echo   Username: laravel_user
echo   Password: laravel_password
echo   Database: his_db_explorer
echo.
echo Useful Commands:
echo   View logs:        docker-compose logs -f
echo   Stop services:    docker-compose down
echo   MySQL shell:      docker-compose exec mysql mysql -u laravel_user -p
echo   PHP shell:        docker-compose exec app bash
echo   Artisan command:  docker-compose exec app php artisan [command]
echo.
pause
