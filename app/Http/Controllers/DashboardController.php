<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'profile' => Profile::current(),
        ]);
    }
}
