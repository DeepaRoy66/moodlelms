@echo off
echo === Moodle LMS setup ===
call composer install
php artisan storage:link
php artisan migrate:fresh --seed --force
echo.
echo Open http://127.0.0.1:8000  (super@lms.test / password)
php artisan serve
