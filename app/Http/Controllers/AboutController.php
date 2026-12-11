<?php

namespace App\Http\Controllers;

use App\Services\CompanyClients;
use App\Support\CompanyProfile;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(): View
    {
        return view('store.about', [
            'profilePages' => CompanyProfile::pages(),
            'clientGroups' => app(CompanyClients::class)->visible()->groupBy('sector'),
        ]);
    }
}
