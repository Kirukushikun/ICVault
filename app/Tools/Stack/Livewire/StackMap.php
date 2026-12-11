<?php

namespace App\Tools\Stack\Livewire;

use App\Tools\Stack\Models\StackLayer;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The journey: every stage in order, each linking to its own page. */
#[Layout('layouts.app', ['title' => 'ICVault — Stack Vault'])]
class StackMap extends Component
{
    public function render()
    {
        return view('tools.stack.index', [
            'stages' => StackLayer::stages()->withCount('playbooks')->get(),
        ]);
    }
}
