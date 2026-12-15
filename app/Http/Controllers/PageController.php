<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    public function home(Request $request)
    {
        if ($request->query('mode') === 'visitor') {
            return view('visitor.index');
        }

        return Auth::check()
            ? redirect()->route('staff')
            : redirect()->route('login');
    }

    public function login()
    {
        if (Auth::check()) {
            return redirect()->route('staff');
        }

        return view('auth.login');
    }

    public function staff()
    {
        return view('staff.index');
    }

    public function visitor()
    {
        return view('visitor.index');
    }
}
