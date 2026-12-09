<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Notice;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function allowedRoles(): array
    {
        return auth()->user()->role === 'super_admin'
            ? ['admin', 'teacher', 'student']
            : ['teacher', 'student'];
    }

    // ---- Users ----
    public function users()
    {
        return view('users', [
            'users' => User::orderBy('role')->orderBy('name')->get(),
            'roles' => $this->allowedRoles(),
        ]);
    }

    public function storeUser(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|alpha_dash|max:50|unique:users,username',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => ['required', Rule::in($this->allowedRoles())],
        ]);
        User::create($d);
        return back()->with('ok', 'User created.');
    }

    public function destroyUser(User $user)
    {
        abort_if($user->id === auth()->id() || $user->role === 'super_admin', 403, 'Cannot delete this user.');
        abort_if(auth()->user()->role === 'admin' && $user->role === 'admin', 403);
        $user->delete();
        return back()->with('ok', 'User deleted.');
    }

    // ---- Courses ----
    public function courses()
    {
        return view('courses', ['courses' => Course::withCount('users')->latest()->get()]);
    }

    public function storeCourse(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:30|unique:courses,code',
            'description' => 'nullable|string',
        ]);
        Course::create($d);
        return back()->with('ok', 'Course created.');
    }

    public function destroyCourse(Course $course)
    {
        $course->delete();
        return back()->with('ok', 'Course deleted.');
    }

    // ---- Enrollment ----
    public function enrollForm()
    {
        return view('enroll', [
            'courses' => Course::with('users')->get(),
            'people' => User::whereIn('role', ['teacher', 'student'])->orderBy('name')->get(),
        ]);
    }

    public function enroll(Request $r)
    {
        $d = $r->validate(['course_id' => 'required|exists:courses,id', 'user_id' => 'required|exists:users,id']);
        $user = User::findOrFail($d['user_id']);
        $course = Course::findOrFail($d['course_id']);
        if (!in_array($user->role, ['teacher', 'student'])) {
            return back()->withErrors(['user_id' => 'Only teachers and students can be enrolled.']);
        }
        $course->users()->syncWithoutDetaching([$user->id => ['role' => $user->role]]);
        Notice::create(['user_id' => $user->id, 'message' => "You were enrolled in {$course->title}."]);
        return back()->with('ok', ucfirst($user->role) . ' enrolled.');
    }

    public function unenroll(Course $course, User $user)
    {
        $course->users()->detach($user->id);
        return back()->with('ok', 'Removed from course.');
    }

    // ---- System Settings ----
    public function settings()
    {
        return view('settings', [
            'site_name' => Setting::get('site_name', 'Moodle Based LMS'),
            'support_email' => Setting::get('support_email', ''),
        ]);
    }

    public function saveSettings(Request $r)
    {
        $d = $r->validate(['site_name' => 'required|string|max:100', 'support_email' => 'nullable|email']);
        Setting::put('site_name', $d['site_name']);
        Setting::put('support_email', $d['support_email'] ?? '');
        return back()->with('ok', 'Settings saved.');
    }
}
