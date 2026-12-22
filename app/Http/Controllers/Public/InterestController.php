<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\InterestRequest;
use App\Models\Lead;
use App\Services\OpenNegotiation;
use App\Services\RecordContactHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class InterestController extends Controller
{
    public function store(InterestRequest $request, RecordContactHistory $history, OpenNegotiation $opener): RedirectResponse
    {
        if ($request->filled('hp_field')) {
            return back()->with('success', 'Recebemos sua mensagem. Sidney retorna o contato.');
        }

        DB::transaction(function () use ($request, $history, $opener): void {
            $lead = Lead::query()->create([
                ...$request->safe()->only(['name', 'phone', 'email', 'message', 'property_id']),
                'origin' => 'site',
            ]);

            if ($lead->property_id !== null) {
                $lead->properties()->sync([$lead->property_id]);
            }

            $message = trim((string) $lead->message);
            $body = $message === ''
                ? 'Mensagem recebida pelo site.'
                : "Mensagem recebida pelo site.\n\n".$message;

            $history->write($lead, $body, null);
            $opener->open($lead, $lead->property_id, null);
        });

        return back()->with('success', 'Recebemos sua mensagem. Sidney retorna o contato.');
    }
}
