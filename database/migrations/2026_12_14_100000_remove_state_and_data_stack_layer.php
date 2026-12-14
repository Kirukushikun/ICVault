<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // With Blade and Livewire, state belongs to the Frontend and Backend stages.
    // A stage holding playbooks is left alone, since deleting it would delete them.
    public function up(): void
    {
        DB::table('stack_layers')
            ->where('icon', 'state')
            ->whereNotIn('id', DB::table('stack_playbooks')->select('stack_layer_id'))
            ->delete();

        // Close the gap, so positions stay 0, 1, 2…
        $ids = DB::table('stack_layers')->orderBy('position')->orderBy('id')->pluck('id');

        foreach ($ids as $position => $id) {
            DB::table('stack_layers')->where('id', $id)->update(['position' => $position]);
        }
    }
};
