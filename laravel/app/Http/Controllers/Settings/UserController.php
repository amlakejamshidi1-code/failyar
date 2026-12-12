<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreUserRequest;
use App\Http\Requests\Settings\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /** @var array<string, string> */
    private const ROLE_LABELS = [
        User::ROLE_MANAGER => 'مدیر آژانس',
        User::ROLE_AGENT => 'مشاور',
    ];

    /** @var array<string, string> */
    private const SCOPE_LABELS = [
        User::ACCESS_OWN => 'فقط رکوردهای خودش',
        User::ACCESS_AGENCY => 'همهٔ رکوردهای آژانس',
    ];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();

        $users = User::query()
            ->where('agency_id', $actor->agency_id)
            ->orderByRaw("case when role = ? then 0 else 1 end", [User::ROLE_MANAGER])
            ->orderBy('name')
            ->get();

        return view('settings.users.index', [
            'users' => $users,
            'actor' => $actor,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('settings.users.create', [
            'roles' => self::ROLE_LABELS,
            'scopes' => self::SCOPE_LABELS,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $user = new User;
        $user->name = $data['name'];
        $user->phone = $data['phone'];
        $user->password = $data['password'];
        $user->role = $data['role'];
        $user->status = User::STATUS_ACTIVE;
        $user->access_scope = $this->scopeFor($data['role'], $data['access_scope'] ?? null);
        // شناسهٔ آژانس فقط از نشست معتبر تعیین می‌شود، نه از فرم.
        $user->agency_id = $actor->agency_id;
        $user->save();

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'کاربر «'.$user->name.'» افزوده شد.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureSameAgency($request, $user);
        $this->authorize('update', $user);

        return view('settings.users.edit', [
            'user' => $user,
            'roles' => self::ROLE_LABELS,
            'scopes' => self::SCOPE_LABELS,
            'isSelf' => $user->id === auth()->id(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->ensureSameAgency($request, $user);
        $data = $request->validated();

        $user->name = $data['name'];
        $user->phone = $data['phone'];
        $user->role = $data['role'];
        $user->status = $data['status'];
        $user->access_scope = $this->scopeFor($data['role'], $data['access_scope'] ?? null);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'تغییرات کاربر ذخیره شد.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->ensureSameAgency($request, $user);
        $this->authorize('toggle', $user);

        /** @var User $actor */
        $actor = $request->user();

        if ($user->id === $actor->id) {
            return back()->withErrors(['user' => 'حساب خودتان را نمی‌توانید غیرفعال کنید.']);
        }

        if ($user->isActive() && $user->isManager() && $this->activeManagerCount($user) <= 1) {
            return back()->withErrors(['user' => 'آژانس باید حداقل یک مدیر فعال داشته باشد.']);
        }

        $user->status = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
        $user->save();

        return back()->with(
            'status',
            $user->isActive()
                ? 'حساب «'.$user->name.'» فعال شد.'
                : 'حساب «'.$user->name.'» غیرفعال شد.'
        );
    }

    private function ensureSameAgency(Request $request, User $target): void
    {
        if ((int) $target->agency_id !== (int) $request->user()->agency_id) {
            abort(404);
        }
    }

    private function scopeFor(string $role, ?string $requested): string
    {
        // مدیر همیشه دسترسی آژانسی دارد؛ دامنه فقط برای مشاور معنا دارد.
        if ($role === User::ROLE_MANAGER) {
            return User::ACCESS_AGENCY;
        }

        return $requested === User::ACCESS_AGENCY ? User::ACCESS_AGENCY : User::ACCESS_OWN;
    }

    private function activeManagerCount(User $target): int
    {
        return User::query()
            ->where('agency_id', $target->agency_id)
            ->where('role', User::ROLE_MANAGER)
            ->where('status', User::STATUS_ACTIVE)
            ->count();
    }
}
