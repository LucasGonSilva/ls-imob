<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ClientRequest;
use App\Http\Requests\Panel\ContactHistoryRequest;
use App\Models\Client;
use App\Services\RecordContactHistory;
use App\Support\ContactPresenter;
use App\Support\SchedulePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function index(Request $request, ContactPresenter $contacts): Response
    {
        $this->authorize('viewAny', Client::class);

        $term = $request->string('q')->trim()->toString();

        $clients = Client::query()
            ->select(['id', 'name', 'phone', 'origin', 'price_min', 'price_max', 'created_at'])
            ->search($term)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Client $client): array => $contacts->summary($client));

        return Inertia::render('Panel/Contacts/Index', [
            'kind' => 'client',
            'filters' => ['q' => $term],
            'people' => $clients,
        ]);
    }

    public function create(ContactPresenter $contacts): Response
    {
        $this->authorize('create', Client::class);

        return Inertia::render('Panel/Contacts/Form', [
            'kind' => 'client',
            'record' => null,
            'origins' => $contacts->origins(),
            'properties' => [],
        ]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        $client = Client::query()->create($request->validated());

        return redirect()
            ->route('panel.clients.show', $client)
            ->with('success', 'Cliente cadastrado.');
    }

    public function show(Client $client, ContactPresenter $contacts, SchedulePresenter $schedule): Response
    {
        $this->authorize('view', $client);

        $client->load(['histories.user']);

        return Inertia::render('Panel/Contacts/Show', [
            'kind' => 'client',
            'record' => $contacts->page($client),
            'agenda' => $schedule->agenda($client),
        ]);
    }

    public function edit(Client $client, ContactPresenter $contacts): Response
    {
        $this->authorize('update', $client);

        return Inertia::render('Panel/Contacts/Form', [
            'kind' => 'client',
            'record' => $contacts->form($client),
            'origins' => $contacts->origins(),
            'properties' => [],
        ]);
    }

    public function update(ClientRequest $request, Client $client, RecordContactHistory $history): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($client, $data, $history, $request): void {
            $lines = $history->changes($client, $data);
            $client->update($data);

            foreach ($lines as $line) {
                $history->write($client, $line, $request->user());
            }
        });

        return redirect()
            ->route('panel.clients.show', $client)
            ->with('success', 'Cliente atualizado.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        $client->delete();

        return redirect()
            ->route('panel.clients.index')
            ->with('success', 'Cliente excluído.');
    }

    public function storeHistory(ContactHistoryRequest $request, Client $client, RecordContactHistory $history): RedirectResponse
    {
        $history->write($client, $request->validated('body'), $request->user());

        return back()->with('success', 'Anotação registrada.');
    }
}
