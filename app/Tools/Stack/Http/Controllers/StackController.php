<?php

namespace App\Tools\Stack\Http\Controllers;

use App\Tools\Stack\Models\StackLayer;
use App\Tools\Stack\Models\StackPlaybook;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** JSON backend for the Stack Vault page. */
final class StackController
{
    public function state()
    {
        return response()->json([
            'layers' => StackLayer::with('playbooks')
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map->payload(),
        ]);
    }

    public function storeLayer(Request $request)
    {
        return $this->saveLayer($request, new StackLayer);
    }

    public function updateLayer(Request $request, StackLayer $layer)
    {
        return $this->saveLayer($request, $layer);
    }

    public function destroyLayer(StackLayer $layer)
    {
        // Deleting a layer would cascade, so its playbooks have to go first,
        // one deliberate delete at a time.
        if ($layer->playbooks()->exists()) {
            throw ValidationException::withMessages([
                'layer' => 'This layer still has playbooks. Delete them first.',
            ]);
        }

        $layer->delete();

        return response()->noContent();
    }

    public function storePlaybook(Request $request, StackLayer $layer)
    {
        $data = $this->validatePlaybook($request, $layer);

        // New files go to the bottom of the list.
        $playbook = $layer->playbooks()->create([
            ...$data,
            'position' => $layer->playbooks()->reorder()->max('position') + 1,
        ]);

        return response()->json($playbook->payload());
    }

    public function updatePlaybook(Request $request, StackPlaybook $playbook)
    {
        $data = $this->validatePlaybook($request, $playbook->layer, $playbook);

        // The same text under the same name is no change, so "last updated" stays
        // put. A file stored with Windows line endings still counts as the same.
        if ($data['filename'] !== $playbook->filename || $data['content'] !== $this->plain($playbook->content)) {
            $playbook->update($data);
        }

        return response()->json($playbook->payload());
    }

    public function orderPlaybooks(Request $request, StackLayer $layer)
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer', 'distinct'],
        ])['ids'];

        // Only a complete list of this layer's files makes sense as an order.
        $owned = $layer->playbooks()->pluck('id')->all();

        if (count($ids) !== count($owned) || array_diff($owned, $ids)) {
            throw ValidationException::withMessages([
                'ids' => 'The list of playbooks has changed. Reload the page and try again.',
            ]);
        }

        // The base query leaves updated_at alone: moving a file doesn't change it.
        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                StackPlaybook::whereKey($id)->toBase()->update(['position' => $position]);
            }
        });

        return response()->noContent();
    }

    /** Moves a playbook to the bottom of another stage's list. */
    public function movePlaybook(Request $request, StackPlaybook $playbook)
    {
        $target = StackLayer::findOrFail($request->validate(['layer' => ['required', 'integer']])['layer']);

        if ($target->is($playbook->layer)) {
            throw ValidationException::withMessages(['layer' => 'The playbook is already in this stage.']);
        }

        if ($target->playbooks()->where('filename', $playbook->filename)->exists()) {
            throw ValidationException::withMessages([
                'layer' => "{$target->name} already has a playbook called {$playbook->filename}. Rename one first.",
            ]);
        }

        // The base query leaves updated_at alone: moving a file doesn't change it.
        StackPlaybook::whereKey($playbook->id)->toBase()->update([
            'stack_layer_id' => $target->id,
            'position' => $target->playbooks()->reorder()->max('position') + 1,
        ]);

        return response()->noContent();
    }

    public function destroyPlaybook(StackPlaybook $playbook)
    {
        $playbook->delete();

        return response()->noContent();
    }

    private function saveLayer(Request $request, StackLayer $layer)
    {
        $rules = [
            'name' => ['required', 'string', 'max:60'],
            'zone' => ['required', Rule::in(StackLayer::ZONES)],
            'icon' => ['required', Rule::in(array_keys(StackLayer::ABOUT))],
            'accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'status' => ['required', Rule::in(StackLayer::STATUSES)],
            'tech' => ['nullable', 'string', 'max:120'],
            'version' => ['nullable', 'string', 'max:40'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['required', 'string', 'max:40'],
            // 1-based depth, as the form shows it.
            'position' => ['required', 'integer', 'min:1'],
        ];

        // An update may send only the fields it changes.
        $data = $request->validate($layer->exists
            ? array_map(fn (array $rule) => ['sometimes', ...$rule], $rules)
            : $rules);

        DB::transaction(function () use ($layer, $data) {
            $layer->fill(Arr::except($data, 'position'));

            if (! isset($data['position'])) {
                $layer->save();

                return;
            }

            $layer->fill(['position' => $data['position'] - 1])->save();

            // Slot it in at the chosen depth and renumber everything else.
            $order = StackLayer::whereKeyNot($layer->id)->orderBy('position')->orderBy('id')->pluck('id')->all();
            array_splice($order, $data['position'] - 1, 0, [$layer->id]);

            foreach ($order as $position => $id) {
                StackLayer::whereKey($id)->update(['position' => $position]);
            }
        });

        return response()->json($layer->fresh('playbooks')->payload());
    }

    /** @return array{filename: string, content: string} */
    private function validatePlaybook(Request $request, StackLayer $layer, ?StackPlaybook $playbook = null): array
    {
        $filename = trim((string) $request->input('filename'));

        if ($filename !== '' && ! Str::endsWith(strtolower($filename), ['.md', '.markdown'])) {
            $filename .= '.md';
        }

        $request->merge(['filename' => $filename]);

        $data = $request->validate([
            'filename' => [
                'required', 'string', 'max:120',
                Rule::unique('stack_playbooks')->where('stack_layer_id', $layer->id)->ignore($playbook),
            ],
            'content' => ['present', 'nullable', 'string', 'max:500000'],
        ], [
            'filename.unique' => "This layer already has a playbook called {$filename}.",
        ]);

        return ['filename' => $data['filename'], 'content' => $this->plain($data['content'] ?? '')];
    }

    /** One kind of line ending and no space around the file, so equal text compares as equal. */
    private function plain(string $content): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $content));
    }
}
