<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClientRequest;
use App\Services\CompanyClients;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminClientController extends Controller
{
    public function index(CompanyClients $clients): View
    {
        return view('admin.clients.index', ['clients' => $clients->all()]);
    }

    public function create(CompanyClients $clients): View
    {
        return view('admin.clients.edit', ['client' => null, 'version' => $clients->version()]);
    }

    public function edit(string $client, CompanyClients $clients): View
    {
        $record = collect($clients->all())->firstWhere('id', $client);
        abort_if($record === null, 404);

        return view('admin.clients.edit', ['client' => $record, 'version' => $clients->version()]);
    }

    public function store(ClientRequest $request, CompanyClients $clients): RedirectResponse
    {
        $id = $clients->save(null, $request->safe()->except('logo'), $request->file('logo'));

        return redirect()->route('admin.clients.edit', $id)->with('success', __('catalog.client_saved'));
    }

    public function update(ClientRequest $request, string $client, CompanyClients $clients): RedirectResponse
    {
        $clients->save($client, $request->safe()->except('logo'), $request->file('logo'));

        return redirect()->route('admin.clients.edit', $client)->with('success', __('catalog.client_saved'));
    }
}
