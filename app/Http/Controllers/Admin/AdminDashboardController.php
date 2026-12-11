<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardSummary;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(DashboardSummary $summary): View
    {
        return view('admin.dashboard', $summary->get());
    }
}
