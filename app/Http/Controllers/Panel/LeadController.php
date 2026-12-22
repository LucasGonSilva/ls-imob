<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ContactHistoryRequest;
use App\Http\Requests\Panel\LeadRequest;
use App\Models\Lead;
use App\Models\Property;
use App\Services\OpenNegotiation;
use App\Services\RecordContactHistory;
use App\Support\ContactPresenter;
use App\Support\PropertyAccess;
use App\Support\SchedulePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    public function index(Request $request, ContactPresenter $contacts): Response
    {
        $this->authorize('viewAny', Lead::class);

        $term = $request->string('q')->trim()->toString();

        $leads = Lead::query()
            ->select(['id', 'name', 'phone', 'origin', 'price_min', 'price_max', 'created_at'])
            ->withCount(['properties' => function ($query) use ($request): void {
                $user = $request->user();

                if ($user !== null) {
                    $query->visibleTo($user);
                }
            }])
            ->search($term)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Lead $lead): array => $contacts->summary($lead));

        return Inertia::render('Panel/Contacts/Index', [
            'kind' => 'lead',
            'filters' => ['q' => $term],
            'people' => $leads,
        ]);
    }

    public function create(ContactPresenter $contacts): Response
    {
        $this->authorize('create', Lead::class);

        return Inertia::render('Panel/Contacts/Form', [
            'kind' => 'lead',
            'record' => null,
            'origins' => $contacts->origins(),
            'properties' => $contacts->propertyOptions(),
        ]);
    }

    public function store(LeadRequest $request, OpenNegotiation $opener): RedirectResponse
    {
        $data = $request->safe()->except(['property_ids']);
        $propertyIds = $request->validated('property_ids') ?? [];

        $lead = DB::transaction(function () use ($data, $propertyIds, $request, $opener): Lead {
            $lead = Lead::query()->create($data);
            $lead->properties()->sync($propertyIds);
            $firstProperty = $propertyIds[0] ?? null;
            $opener->open($lead, $firstProperty === null ? null : (int) $firstProperty, $request->user());

            return $lead;
        });

        return redirect()
            ->route('panel.leads.show', $lead)
            ->with('success', 'Interessado cadastrado.');
    }

    public function show(Lead $lead, ContactPresenter $contacts, SchedulePresenter $schedule): Response
    {
        $this->authorize('view', $lead);

        $lead->load([
            'histories.user',
            'properties' => fn ($query) => $query->withTrashed()->orderBy('code'),
            'property' => fn ($query) => $query->withTrashed(),
        ]);

        return Inertia::render('Panel/Contacts/Show', [
            'kind' => 'lead',
            'record' => $contacts->page($lead),
            'agenda' => $schedule->agenda($lead),
        ]);
    }

    public function edit(Request $request, Lead $lead, ContactPresenter $contacts): Response
    {
        $this->authorize('update', $lead);

        $lead->load('properties');
        $user = $request->user();

        return Inertia::render('Panel/Contacts/Form', [
            'kind' => 'lead',
            'record' => $contacts->form($lead),
            'origins' => $contacts->origins(),
            'properties' => $contacts->propertyOptions(),
            'lockedPropertyCount' => $user === null ? 0 : $lead->properties
                ->filter(fn (Property $property): bool => ! PropertyAccess::allows($user, $property))
                ->count(),
        ]);
    }

    public function update(LeadRequest $request, Lead $lead, RecordContactHistory $history): RedirectResponse
    {
        $data = $request->safe()->except(['property_ids']);
        $propertyIds = $request->validated('property_ids') ?? [];
        $lead->load(['properties' => fn ($query) => $query->withTrashed()]);
        $user = $request->user();
        $kept = $user === null ? collect() : $lead->properties
            ->filter(fn (Property $property): bool => ! PropertyAccess::allows($user, $property))
            ->pluck('id');
        $propertyIds = collect($propertyIds)->merge($kept)->unique()->values()->all();

        DB::transaction(function () use ($lead, $data, $propertyIds, $history, $request): void {
            $lines = $history->changes($lead, $data, $propertyIds);
            $lead->update($data);
            $lead->properties()->sync($propertyIds);

            foreach ($lines as $line) {
                $history->write($lead, $line, $request->user());
            }
        });

        return redirect()
            ->route('panel.leads.show', $lead)
            ->with('success', 'Interessado atualizado.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);

        $lead->delete();

        return redirect()
            ->route('panel.leads.index')
            ->with('success', 'Interessado excluído.');
    }

    public function storeHistory(ContactHistoryRequest $request, Lead $lead, RecordContactHistory $history): RedirectResponse
    {
        $history->write($lead, $request->validated('body'), $request->user());

        return back()->with('success', 'Anotação registrada.');
    }
}
