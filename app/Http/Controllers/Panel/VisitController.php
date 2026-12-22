<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\VisitRequest;
use App\Http\Requests\Panel\VisitStatusRequest;
use App\Models\Client;
use App\Models\Lead;
use App\Models\Visit;
use App\Support\PropertyAccess;
use App\Support\SchedulePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    public function index(Request $request, SchedulePresenter $schedule): Response
    {
        $this->authorize('viewAny', Visit::class);

        $when = $request->string('when')->toString();

        if (! in_array($when, ['futuras', 'anteriores', 'todas'], true)) {
            $when = 'futuras';
        }

        $visits = Visit::query()
            ->with(['client', 'lead', 'property'])
            ->when($when === 'futuras', fn ($query) => $query->upcoming()->orderBy('scheduled_at'))
            ->when($when === 'anteriores', fn ($query) => $query->past()->orderByDesc('scheduled_at'))
            ->when($when === 'todas', fn ($query) => $query->orderByDesc('scheduled_at'))
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Visit $visit): array => $schedule->visitSummary($visit));

        return Inertia::render('Panel/Visits/Index', [
            'filters' => ['when' => $when],
            'visits' => $visits,
        ]);
    }

    public function create(Request $request, SchedulePresenter $schedule): Response
    {
        $this->authorize('create', Visit::class);

        return Inertia::render('Panel/Visits/Form', [
            'visit' => null,
            'person' => $this->preselectedPerson($request),
            'people' => $schedule->people(),
            'properties' => $schedule->properties(),
            'statuses' => $schedule->statuses(),
        ]);
    }

    public function store(VisitRequest $request): RedirectResponse
    {
        $visit = Visit::query()->create($this->attributes($request));

        return redirect()
            ->route('panel.visits.show', $visit)
            ->with('success', 'Visita agendada.');
    }

    public function show(Visit $visit, SchedulePresenter $schedule): Response
    {
        $this->authorize('view', $visit);

        $visit->load(['client', 'lead', 'property']);

        return Inertia::render('Panel/Visits/Show', [
            'visit' => $schedule->visitSummary($visit),
            'statuses' => $schedule->statuses(),
        ]);
    }

    public function edit(Request $request, Visit $visit, SchedulePresenter $schedule): Response
    {
        $this->authorize('update', $visit);

        $visit->load(['client', 'lead', 'property']);
        $user = $request->user();
        $locked = $visit->property !== null && $user !== null && ! PropertyAccess::allows($user, $visit->property);

        return Inertia::render('Panel/Visits/Form', [
            'visit' => [
                ...$schedule->visitSummary($visit),
                'property_id' => $visit->property_id,
                'propertyLocked' => $locked,
            ],
            'person' => $visit->client_id !== null ? 'client:'.$visit->client_id : 'lead:'.$visit->lead_id,
            'people' => $schedule->people(),
            'properties' => $schedule->properties(),
            'statuses' => $schedule->statuses(),
        ]);
    }

    public function update(VisitRequest $request, Visit $visit): RedirectResponse
    {
        $visit->update($this->attributes($request, $visit));

        return redirect()
            ->route('panel.visits.show', $visit)
            ->with('success', 'Visita atualizada.');
    }

    public function updateStatus(VisitStatusRequest $request, Visit $visit): RedirectResponse
    {
        $visit->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Situação atualizada.');
    }

    public function destroy(Visit $visit): RedirectResponse
    {
        $this->authorize('delete', $visit);

        $visit->delete();

        return redirect()
            ->route('panel.visits.index')
            ->with('success', 'Visita excluída.');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(VisitRequest $request, ?Visit $visit = null): array
    {
        [$type, $id] = explode(':', $request->validated('person'), 2);

        return [
            'client_id' => $type === 'client' ? (int) $id : null,
            'lead_id' => $type === 'lead' ? (int) $id : null,
            'property_id' => $this->propertyId($request, $visit),
            'user_id' => $visit?->user_id ?? $request->user()?->id,
            'scheduled_at' => $request->validated('scheduled_date').' '.$request->validated('scheduled_time'),
            'status' => $request->validated('status'),
            'notes' => $request->validated('notes'),
        ];
    }

    private function propertyId(VisitRequest $request, ?Visit $visit): mixed
    {
        if ($visit !== null) {
            $visit->loadMissing('property');
            $user = $request->user();

            if ($visit->property !== null && $user !== null && ! PropertyAccess::allows($user, $visit->property)) {
                return $visit->property_id;
            }
        }

        return $request->validated('property_id');
    }

    private function preselectedPerson(Request $request): string
    {
        $clientId = $request->integer('client');

        if ($clientId > 0 && Client::query()->whereKey($clientId)->exists()) {
            return 'client:'.$clientId;
        }

        $leadId = $request->integer('lead');

        if ($leadId > 0 && Lead::query()->whereKey($leadId)->exists()) {
            return 'lead:'.$leadId;
        }

        return '';
    }
}
