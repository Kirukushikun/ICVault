<?php

namespace App\Tools\Stack;

use App\Platform\Contracts\ProvidesToolSummary;
use App\Tools\Stack\Models\StackLayer;
use App\Tools\Stack\Models\StackPlaybook;

final class StackTool implements ProvidesToolSummary
{
    public function summary(): ?string
    {
        $layers = StackLayer::count();
        $playbooks = StackPlaybook::count();

        return $layers.' layer'.($layers === 1 ? '' : 's').' · '
            .$playbooks.' playbook'.($playbooks === 1 ? '' : 's');
    }
}
