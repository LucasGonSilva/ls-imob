<?php

namespace App\Http\Controllers\Panel;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\BrokerProfileRequest;
use App\Http\Requests\Panel\BrokerRequest;
use App\Http\Requests\Panel\BrokerStatusRequest;
use App\Models\Broker;
use App\Models\User;
use App\Services\BrokerPhotoStorage;
use App\Support\BrazilianStates;
use App\Support\BrokerPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BrokerController extends Controller
{
    public function index(Request $request, BrokerPresenter $brokers): Response
    {
        $this->authorize('viewAny', Broker::class);

        $term = $request->string('q')->trim()->toString();
        $status = $request->string('status')->toString();
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->toString() === 'desc' ? 'desc' : 'asc';

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        if (! in_array($sort, ['name', 'creci', 'hired_at'], true)) {
            $sort = 'name';
        }

        $query = Broker::query()->with('user:id,name,email,deactivated_at');

        if ($request->user()?->role === UserRole::Manager) {
            $query->where('manager_user_id', $request->user()->id);
        }

        if ($term !== '') {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(function ($query) use ($like): void {
                $query->where('creci_number', 'like', $like)
                    ->orWhereHas('user', fn ($query) => $query->where('name', 'like', $like));
            });
        }

        if ($status === 'active') {
            $query->whereHas('user', fn ($query) => $query->whereNull('deactivated_at'));
        }

        if ($status === 'inactive') {
            $query->whereHas('user', fn ($query) => $query->whereNotNull('deactivated_at'));
        }

        if ($sort === 'creci') {
            $query->orderBy('creci_number', $direction)->orderBy('creci_state', $direction);
        } elseif ($sort === 'hired_at') {
            $query->orderBy('hired_at', $direction);
        } else {
            $query->orderBy(
                User::query()->select('name')->whereColumn('users.id', 'brokers.user_id')->limit(1),
                $direction,
            );
        }

        $people = $query
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Broker $broker): array => $brokers->summary($broker));

        return Inertia::render('Panel/Brokers/Index', [
            'filters' => [
                'q' => $term,
                'status' => $status,
                'sort' => $sort,
                'direction' => $direction,
            ],
            'brokers' => $people,
            'canCreate' => $request->user()?->can('create', Broker::class) ?? false,
        ]);
    }

    public function create(BrokerPresenter $brokers): Response
    {
        $this->authorize('create', Broker::class);

        return Inertia::render('Panel/Brokers/Form', [
            'scope' => 'admin',
            'record' => null,
            'roles' => $brokers->roles(),
            'employmentTypes' => $brokers->employmentTypes(),
            'states' => $this->states(),
            'managers' => $brokers->managers(),
        ]);
    }

    public function store(BrokerRequest $request, BrokerPhotoStorage $photos): RedirectResponse
    {
        $broker = DB::transaction(function () use ($request, $photos): Broker {
            $user = User::query()->create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => $request->validated('password'),
                'role' => $request->validated('role'),
            ]);

            $broker = $user->broker()->create($this->professionalData($request));
            $this->storePhoto($request, $broker, $photos);
            $this->record($broker, $request->user(), 'created', 'Corretor cadastrado.');

            return $broker;
        });

        return redirect()
            ->route('panel.brokers.show', $broker)
            ->with('success', 'Corretor cadastrado.');
    }

    public function show(Broker $broker, BrokerPresenter $brokers): Response
    {
        $this->authorize('view', $broker);

        $broker->load(['user', 'manager', 'activities.user']);

        return Inertia::render('Panel/Brokers/Show', [
            'broker' => $brokers->page($broker),
            'canEdit' => request()->user()?->can('update', $broker) ?? false,
            'canEditProfile' => request()->user()?->can('updateProfile', $broker) ?? false,
            'canActivate' => request()->user()?->can('activate', $broker) ?? false,
            'canDeactivate' => request()->user()?->can('deactivate', $broker) ?? false,
        ]);
    }

    public function edit(Broker $broker, BrokerPresenter $brokers): Response
    {
        $user = request()->user();
        $admin = $user?->can('update', $broker) ?? false;
        $profile = $user?->can('updateProfile', $broker) ?? false;

        if (! $admin && ! $profile) {
            abort(403);
        }

        $broker->load('user');

        return Inertia::render('Panel/Brokers/Form', [
            'scope' => $admin ? 'admin' : 'self',
            'record' => $brokers->form($broker),
            'roles' => $brokers->roles(),
            'employmentTypes' => $brokers->employmentTypes(),
            'states' => $this->states(),
            'managers' => $brokers->managers($broker->user_id),
        ]);
    }

    public function update(BrokerRequest $request, Broker $broker, BrokerPhotoStorage $photos): RedirectResponse
    {
        DB::transaction(function () use ($request, $broker, $photos): void {
            $user = $broker->user()->firstOrFail();
            $previousRole = $user->role;

            $user->fill([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'role' => $request->validated('role'),
            ]);

            if ($request->filled('password')) {
                $user->password = $request->validated('password');
            }

            $user->save();
            $broker->update($this->professionalData($request));
            $this->storePhoto($request, $broker, $photos);

            if ($previousRole === UserRole::Manager && $user->role !== UserRole::Manager) {
                $released = Broker::query()->where('manager_user_id', $user->id)->get();

                foreach ($released as $managed) {
                    $managed->update(['manager_user_id' => null]);
                    $this->record($managed, $request->user(), 'manager_removed', 'O gerente deixou de ser gerente e foi retirado desta ficha.');
                }
            }

            $this->record($broker, $request->user(), 'updated', 'Dados do corretor atualizados.');
        });

        return redirect()
            ->route('panel.brokers.show', $broker)
            ->with('success', 'Corretor atualizado.');
    }

    public function updateProfile(BrokerProfileRequest $request, Broker $broker, BrokerPhotoStorage $photos): RedirectResponse
    {
        DB::transaction(function () use ($request, $broker, $photos): void {
            $broker->update($request->safe()->only(['birth_date', 'phone', 'whatsapp', 'address', 'notes']));
            $this->storePhoto($request, $broker, $photos);
            $this->record($broker, $request->user(), 'profile_updated', 'O corretor atualizou os próprios dados de contato.');
        });

        return redirect()
            ->route('panel.brokers.show', $broker)
            ->with('success', 'Seus dados foram atualizados.');
    }

    public function updateStatus(BrokerStatusRequest $request, Broker $broker): RedirectResponse
    {
        $inactive = $request->validated('status') === 'inactive';
        $user = $broker->user()->firstOrFail();

        DB::transaction(function () use ($request, $broker, $user, $inactive): void {
            $user->forceFill([
                'deactivated_at' => $inactive ? now() : null,
                'remember_token' => $inactive ? null : $user->remember_token,
            ])->save();

            if ($inactive) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $this->record(
                $broker,
                $request->user(),
                $inactive ? 'deactivated' : 'activated',
                $inactive ? 'Conta desativada. O acesso foi bloqueado e os registros foram mantidos.' : 'Conta ativada.',
            );
        });

        return redirect()
            ->route('panel.brokers.show', $broker)
            ->with('success', $inactive ? 'Corretor desativado.' : 'Corretor ativado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function professionalData(BrokerRequest $request): array
    {
        return $request->safe()->only([
            'cpf',
            'birth_date',
            'phone',
            'whatsapp',
            'address',
            'creci_number',
            'creci_state',
            'hired_at',
            'employment_type',
            'commission_percent',
            'notes',
            'manager_user_id',
        ]);
    }

    private function storePhoto(Request $request, Broker $broker, BrokerPhotoStorage $photos): void
    {
        $file = $request->file('photo');

        if ($file !== null) {
            $photos->delete($broker->photo_path);
            $broker->update(['photo_path' => $photos->store($file, $broker->id)]);

            return;
        }

        if ($request->boolean('remove_photo')) {
            $photos->delete($broker->photo_path);
            $broker->update(['photo_path' => null]);
        }
    }

    private function record(Broker $broker, ?User $author, string $action, string $body): void
    {
        $broker->activities()->create([
            'user_id' => $author?->id,
            'action' => $action,
            'body' => $body,
        ]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function states(): array
    {
        return collect(BrazilianStates::names())
            ->map(fn (string $name, string $code): array => [
                'value' => $code,
                'label' => $code.' — '.$name,
            ])
            ->values()
            ->all();
    }
}
