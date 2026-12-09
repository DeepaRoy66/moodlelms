<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['login' => 'required|string', 'password' => 'required|string']);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        // Validate Login? -> Yes: dashboard, No: show error + back to Login Page
        if (Auth::attempt([$field => $data['login'], 'password' => $data['password']], $r->boolean('remember'))) {
            $r->session()->regenerate();
            return redirect()->route('dashboard');
        }
        return back()->withErrors(['login' => 'Invalid email/username or password.'])->onlyInput('login');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }
}
