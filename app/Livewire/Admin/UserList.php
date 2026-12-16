<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

class UserList extends Component
{
    #[Locked]
    public array $goalDrafts = [];

    public $showCreateModal = false;

    public $name = '';

    public $email = '';

    public $password = '';

    public function openCreateModal()
    {
        $this->reset(['name', 'email', 'password']);
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function createUser()
    {
        $this->email = is_string($this->email) ? Str::lower(trim($this->email)) : $this->email;

        $this->validate([
            'name' => 'required|string|min:2|max:255',
            'email' => 'required|email:rfc|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:255',
        ]);

        User::create([
            'name' => trim($this->name),
            'email' => Str::lower(trim($this->email)),
            'password' => Hash::make($this->password),
        ]);

        $this->reset(['name', 'email', 'password']);
        $this->showCreateModal = false;
        session()->flash('message', __('User created successfully.'));
    }

    public function deleteUser($id)
    {
        $user = User::find($id);
        if (! $user) {
            return;
        }

        // Safety: Cannot delete self
        if ($user->id === auth()->id()) {
            session()->flash('error', __('You cannot delete your own account.'));

            return;
        }

        // Safety: Cannot delete the Master User
        if ($user->isMaster()) {
            session()->flash('error', __('The Master User cannot be deleted.'));

            return;
        }

        DB::transaction(function () use ($user) {
            // Deleting an invited account must also revoke its invitation.
            $allowed = Setting::get('google_allowed_emails', '');
            $remaining = collect(explode(',', $allowed))
                ->reject(fn ($email) => strcasecmp(trim($email), $user->email) === 0)
                ->implode(',');
            if ($remaining !== $allowed) {
                Setting::set('google_allowed_emails', $remaining, 'auth');
            }
            $user->delete();
        });
        session()->flash('message', __('User deleted successfully.'));
    }

    public function setChildStatus($id, bool $isChild)
    {
        // Only Master User can toggle child status
        if (! auth()->user()->isMaster()) {
            session()->flash('error', __('Only the System Master can assign child status.'));

            return;
        }

        $user = User::find($id);
        if (! $user) {
            return;
        }

        // Cannot make master a child
        if ($user->isMaster()) {
            session()->flash('error', __('The Master User cannot be tagged as a child.'));

            return;
        }

        unset($this->goalDrafts[$user->id]);
        $this->resetValidation('goalDrafts.'.$user->id);
        $user->is_child = $isChild;
        $user->save();

        $status = $user->is_child ? __('tagged as a child') : __('removed from children');
        session()->flash('message', __('User :name has been :status.', ['name' => $user->name, 'status' => $status]));
    }

    public function updateMonthlyGoal(int $id, $goal)
    {
        if (! auth()->user()->isAdmin() && ! auth()->user()->isMaster()) {
            return;
        }

        $user = User::whereKey($id)->where('is_child', true)->first();
        if (! $user) {
            return;
        }

        $key = 'goalDrafts.'.$user->id;
        $this->resetValidation($key);
        if (validator(['goal' => $goal], ['goal' => 'required|integer|min:0|max:1000000'])->fails()) {
            $this->goalDrafts[$user->id] = is_scalar($goal) ? mb_substr((string) $goal, 0, 20) : '';
            $this->addError($key, __('Not saved. Enter a whole number from 0 to 1 000 000.'));

            return;
        }

        unset($this->goalDrafts[$user->id]);
        $user->update(['monthly_points_goal' => (int) $goal]);
        session()->flash('message', __('Monthly goal for :name updated to :goal points.', ['name' => $user->name, 'goal' => $user->monthly_points_goal]));
    }

    public function impersonate($id)
    {
        if (! auth()->user()->isAdmin() && ! auth()->user()->isMaster()) {
            session()->flash('error', __('Only administrators can impersonate.'));

            return;
        }

        $user = User::find($id);
        if (! $user) {
            return;
        }

        if ($user->isMaster() && ! auth()->user()->isMaster()) {
            session()->flash('error', __('Only the System Master can impersonate the Master User.'));

            return;
        }

        // Safety: Cannot impersonate self
        if ($user->id === auth()->id()) {
            return;
        }

        session(['impersonator_id' => auth()->id()]);
        Auth::login($user);
        session()->regenerate();

        return redirect()->to('/');
    }

    // Clear credentials when validation returns the form to the browser.
    public function dehydrate(): void
    {
        if ($this->getErrorBag()->isNotEmpty()) {
            $this->password = '';
        }
    }

    public function render()
    {
        $users = User::latest()->get();
        $masterEmail = Setting::get('google_first_user_email');
        $masterUserIds = filled($masterEmail)
            ? $users->filter(fn (User $user) => strcasecmp($user->email, $masterEmail) === 0)->modelKeys()
            : [$users->min('id')];

        return view('livewire.admin.user-list', [
            'users' => $users,
            'masterUserIds' => $masterUserIds,
            'currentUserIsMaster' => in_array(auth()->id(), $masterUserIds, true),
        ])->layout('components.app-layout');
    }
}
