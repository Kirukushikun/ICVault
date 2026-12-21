<?php

namespace App\Platform\Livewire\Settings;

use Illuminate\Validation\Rule;
use Livewire\Component;

/** The name, email and password you sign in with. */
class AccountPanel extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public bool $editing = false;

    public function mount(): void
    {
        $this->fillFromUser();
    }

    public function startEdit(): void
    {
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->resetErrorBag();
        $this->fillFromUser();
        $this->editing = false;
    }

    public function save(): void
    {
        $user = auth()->user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            // Blank means "leave the current password alone".
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (filled($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        $this->password = '';
        $this->editing = false;

        $this->dispatch('toast', message: 'Account updated.');
    }

    private function fillFromUser(): void
    {
        $user = auth()->user();

        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
    }

    public function render()
    {
        return view('platform.settings.account-panel');
    }
}
