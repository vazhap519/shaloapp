Push-Location "$PSScriptRoot\public"
try {
    php -d opcache.enable=0 -d extension=pdo_pgsql -d extension=pgsql -d extension=intl -d extension=pdo_sqlite -d extension=sqlite3 -d extension=zip -d extension=gd -d extension=exif -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
} finally {
    Pop-Location
}
