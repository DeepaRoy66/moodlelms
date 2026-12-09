<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Mark;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        $courses = in_array($u->role, ['teacher', 'student'])
            ? $u->courses()->withCount(['assignments', 'materials', 'students'])->get()
            : Course::withCount('users')->get();
        return view('dashboard', compact('courses'));
    }

    public function notices()
    {
        $notices = auth()->user()->notices()->latest()->limit(100)->get();
        auth()->user()->notices()->where('is_read', false)->update(['is_read' => true]);
        return view('notices', compact('notices'));
    }

    public function reports()
    {
        $u = auth()->user();
        $courses = $u->role === 'teacher' ? $u->courses : Course::all();

        $rows = $courses->map(function ($c) {
            $total = Attendance::where('course_id', $c->id)->count();
            $present = Attendance::where('course_id', $c->id)->where('present', true)->count();
            $avg = Mark::where('course_id', $c->id)->avg(DB::raw('marks * 100 / out_of'));
            return [
                'title' => $c->title,
                'students' => $c->students()->count(),
                'teachers' => $c->teachers()->count(),
                'assignments' => $c->assignments()->count(),
                'submissions' => Submission::whereIn('assignment_id', $c->assignments()->pluck('id'))->count(),
                'attendance' => $total ? round($present / $total * 100) : 0,
                'avg' => round($avg ?? 0, 1),
            ];
        });

        $totals = $u->role === 'teacher'
            ? null
            : User::select('role', DB::raw('count(*) as c'))->groupBy('role')->pluck('c', 'role');

        return view('reports', compact('rows', 'totals'));
    }
}
