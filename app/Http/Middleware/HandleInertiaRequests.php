<?php

namespace App\Http\Middleware;

use App\Support\WhatsAppLink;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $brokerId = $user?->broker()->value('id');

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'name' => $user->name,
                    'role' => $user->role->value,
                    'roleLabel' => $user->role->label(),
                    'brokerUrl' => $brokerId ? '/painel/corretores/'.$brokerId : null,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
            'contact' => [
                'whatsapp' => fn () => app(WhatsAppLink::class)->general(),
                'email' => fn () => filled(config('site.email')) ? (string) config('site.email') : null,
            ],
        ];
    }
}
