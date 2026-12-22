<?php

namespace App\Http\Controllers\Panel;

use App\Enums\NegotiationStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\NegotiationRequest;
use App\Http\Requests\Panel\NegotiationStageRequest;
use App\Models\Lead;
use App\Models\Negotiation;
use App\Services\OpenNegotiation;
use App\Support\PropertyAccess;
use App\Support\SchedulePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NegotiationController extends Controller
{
    public function index(Request $request, SchedulePresenter $schedule): Response
    {
        $this->authorize('viewAny', Negotiation::class);

        $stage = NegotiationStage::tryFrom($request->string('stage')->toString());

        $negotiations = Negotiation::query()
            ->with(['lead', 'property'])
            ->when($stage !== null, fn ($query) => $query->where('stage', $stage))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Negotiation $negotiation): array => $schedule->negotiationSummary($negotiation));

        $counts = Negotiation::query()
            ->selectRaw('stage, count(*) as total')
            ->groupBy('stage')
            ->pluck('total', 'stage');

        return Inertia::render('Panel/Negotiations/Index', [
            'filters' => ['stage' => $stage?->value ?? ''],
            'stages' => collect($schedule->stages())
                ->map(fn (array $item): array => [
                    ...$item,
                    'count' => (int) ($counts[$item['value']] ?? 0),
                ])
                ->all(),
            'negotiations' => $negotiations,
        ]);
    }

    public function create(Request $request, SchedulePresenter $schedule): Response
    {
        $this->authorize('create', Negotiation::class);

        $leadId = $request->integer('lead');

        if ($leadId === 0 || ! Lead::query()->whereKey($leadId)->exists()) {
            $leadId = null;
        }

        return Inertia::render('Panel/Negotiations/Form', [
            'negotiation' => null,
            'leadId' => $leadId,
            'leads' => $schedule->leads(),
            'properties' => $schedule->properties(),
        ]);
    }

    public function store(NegotiationRequest $request, OpenNegotiation $opener): RedirectResponse
    {
        $lead = Lead::query()->findOrFail($request->validated('lead_id'));

        $negotiation = DB::transaction(fn (): Negotiation => $opener->open(
            $lead,
            $request->validated('property_id'),
            $request->user(),
            $request->validated('history_note'),
        ));

        if ($request->validated('notes') !== null) {
            $negotiation->update(['notes' => $request->validated('notes')]);
        }

        return redirect()
            ->route('panel.negotiations.show', $negotiation)
            ->with('success', 'Negociação aberta.');
    }

    public function show(Negotiation $negotiation, SchedulePresenter $schedule): Response
    {
        $this->authorize('view', $negotiation);

        $negotiation->load(['lead', 'property', 'histories.user']);

        return Inertia::render('Panel/Negotiations/Show', [
            'negotiation' => $schedule->negotiationPage($negotiation),
            'stages' => $schedule->stages(),
        ]);
    }

    public function edit(Request $request, Negotiation $negotiation, SchedulePresenter $schedule): Response
    {
        $this->authorize('update', $negotiation);

        $negotiation->load(['lead', 'property']);
        $user = $request->user();
        $locked = $negotiation->property !== null && $user !== null && ! PropertyAccess::allows($user, $negotiation->property);

        return Inertia::render('Panel/Negotiations/Form', [
            'negotiation' => [
                ...$schedule->negotiationSummary($negotiation),
                'propertyId' => $negotiation->property_id,
                'propertyLocked' => $locked,
            ],
            'leadId' => $negotiation->lead_id,
            'leads' => $schedule->leads(),
            'properties' => $schedule->properties(),
        ]);
    }

    public function update(NegotiationRequest $request, Negotiation $negotiation): RedirectResponse
    {
        $negotiation->loadMissing('property');
        $user = $request->user();
        $propertyId = $negotiation->property !== null && $user !== null && ! PropertyAccess::allows($user, $negotiation->property)
            ? $negotiation->property_id
            : $request->validated('property_id');

        $negotiation->update([
            'property_id' => $propertyId,
            'notes' => $request->validated('notes'),
        ]);

        return redirect()
            ->route('panel.negotiations.show', $negotiation)
            ->with('success', 'Negociação atualizada.');
    }

    public function updateStage(NegotiationStageRequest $request, Negotiation $negotiation): RedirectResponse
    {
        $stage = NegotiationStage::from($request->validated('stage'));
        $from = $negotiation->stage;
        $body = $request->validated('body');

        DB::transaction(function () use ($negotiation, $stage, $from, $body, $request): void {
            $negotiation->update([
                'stage' => $stage,
                'closed_at' => $stage->closes() ? now() : null,
            ]);

            $negotiation->histories()->create([
                'user_id' => $request->user()?->id,
                'from_stage' => $from,
                'to_stage' => $stage,
                'body' => $body ?: 'Etapa alterada para '.$stage->label().'.',
            ]);
        });

        return back()->with('success', 'Etapa atualizada.');
    }

    public function destroy(Negotiation $negotiation): RedirectResponse
    {
        $this->authorize('delete', $negotiation);

        $negotiation->delete();

        return redirect()
            ->route('panel.negotiations.index')
            ->with('success', 'Negociação excluída.');
    }
}
