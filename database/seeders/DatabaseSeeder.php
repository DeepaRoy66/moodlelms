<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mk = fn ($name, $username, $email, $role) => User::updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'username' => $username, 'password' => 'password', 'role' => $role]
        );

        $mk('Super Admin', 'superadmin', 'super@lms.test', 'super_admin');
        $mk('Demo Admin', 'admin', 'admin@lms.test', 'admin');
        $teacher = $mk('Demo Teacher', 'teacher', 'teacher@lms.test', 'teacher');
        $student = $mk('Demo Student', 'student', 'student@lms.test', 'student');

        $course = Course::firstOrCreate(['code' => 'CS101'], [
            'title' => 'Introduction to Computers',
            'description' => 'Demo course',
        ]);
        $course->users()->syncWithoutDetaching([
            $teacher->id => ['role' => 'teacher'],
            $student->id => ['role' => 'student'],
        ]);

        Setting::put('site_name', 'Moodle Based LMS');
    }
}
