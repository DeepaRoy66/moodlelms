<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TeacherController;
use App\Http\Middleware\RoleMiddleware as R;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

// Login page: browser le cache nagaros (Back thichda purano token nadekhos)
Route::middleware(['guest', 'cache.headers:no_store;private'])->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
});
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Login garisakeko user ko pages: logout pachi Back thichda khulna dena
Route::middleware(['auth', 'cache.headers:no_store;private'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notices', [DashboardController::class, 'notices'])->name('notices');
    Route::get('/reports', [DashboardController::class, 'reports'])
        ->name('reports')->middleware(R::class . ':super_admin,admin,teacher');

    // Super Admin + Admin
    Route::middleware(R::class . ':super_admin,admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

        Route::get('/courses', [AdminController::class, 'courses'])->name('courses.index');
        Route::post('/courses', [AdminController::class, 'storeCourse'])->name('courses.store');
        Route::delete('/courses/{course}', [AdminController::class, 'destroyCourse'])->name('courses.destroy');

        Route::get('/enroll', [AdminController::class, 'enrollForm'])->name('enroll.index');
        Route::post('/enroll', [AdminController::class, 'enroll'])->name('enroll.store');
        Route::delete('/enroll/{course}/{user}', [AdminController::class, 'unenroll'])->name('enroll.destroy');
    });

    // Super Admin only
    Route::middleware(R::class . ':super_admin')->group(function () {
        Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
        Route::post('/settings', [AdminController::class, 'saveSettings'])->name('settings.save');
    });

    // Teacher
    Route::middleware(R::class . ':teacher')->prefix('teacher')->group(function () {
        Route::get('/courses/{course}', [TeacherController::class, 'course'])->name('teacher.course');
        Route::post('/courses/{course}/materials', [TeacherController::class, 'storeMaterial'])->name('teacher.material');
        Route::post('/courses/{course}/assignments', [TeacherController::class, 'storeAssignment'])->name('teacher.assignment');
        Route::post('/courses/{course}/attendance', [TeacherController::class, 'saveAttendance'])->name('teacher.attendance');
        Route::post('/courses/{course}/marks', [TeacherController::class, 'giveMarks'])->name('teacher.marks');
    });

    // Student
    Route::middleware(R::class . ':student')->prefix('student')->group(function () {
        Route::get('/courses/{course}', [StudentController::class, 'course'])->name('student.course');
        Route::post('/assignments/{assignment}/submit', [StudentController::class, 'submit'])->name('student.submit');
    });
});