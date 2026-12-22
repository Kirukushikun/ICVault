<?php

namespace App\Tools\Stack\Livewire;

use App\Tools\Stack\Models\StackLayer;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One stage and its playbooks. Changes go through the JSON endpoints in
 * StackController, so there is no Livewire state beyond the stage itself.
 */
#[Layout('layouts.app')]
class StackStage extends Component
{
    public StackLayer $layer;

    public function render()
    {
        $stages = StackLayer::stages()->get();
        $index = $stages->search(fn (StackLayer $stage) => $stage->is($this->layer));

        return view('tools.stack.stage', [
            'stages' => $stages,
            'number' => $index,
            'previous' => $stages->get($index - 1),
            'next' => $stages->get($index + 1),
        ])->title("ICVault — {$this->layer->name}");
    }
}
