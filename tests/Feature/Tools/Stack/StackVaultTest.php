<?php

namespace Tests\Feature\Tools\Stack;

use App\Models\User;
use App\Platform\Support\TechLogo;
use App\Tools\Stack\Models\StackLayer;
use App\Tools\Stack\Models\StackPlaybook;
use App\Tools\Stack\StackTool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StackVaultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    /** @return array<string, mixed> */
    private function layerInput(array $overrides = []): array
    {
        return [
            'name' => 'Queues', 'zone' => 'server', 'icon' => 'backend', 'accent' => '#14a38b',
            'status' => 'stable', 'tech' => 'Redis', 'version' => '', 'tags' => ['redis'], 'position' => 1,
            ...$overrides,
        ];
    }

    private function names(): array
    {
        return array_column($this->getJson(route('stack.state'))->json('layers'), 'name');
    }

    public function test_migrating_provides_planning_and_eight_empty_layers_in_depth_order(): void
    {
        $this->get(route('stack.index'))->assertOk()->assertSee('My Stack, Surface to Metal');

        $names = $this->names();
        $this->assertCount(9, $names);
        $this->assertNotContains('State & data', $names);
        $this->assertSame('Planning', $names[0]);
        $this->assertSame('Observability', $names[8]);
        $this->assertSame('9 layers · 0 playbooks', app(StackTool::class)->summary());
    }

    public function test_a_state_stage_holding_playbooks_is_not_removed(): void
    {
        $layer = StackLayer::create(['position' => 3, 'name' => 'State & data', 'zone' => 'client', 'icon' => 'state', 'accent' => '#b98900', 'status' => 'stable']);
        $layer->playbooks()->create(['filename' => 'state.md', 'content' => 'Keep me']);
        $migration = require database_path('migrations/2026_12_14_100000_remove_state_and_data_stack_layer.php');

        $migration->up();
        $this->assertSame(1, $layer->playbooks()->count());

        $layer->playbooks()->delete();
        $migration->up();
        $this->assertModelMissing($layer);
        $this->assertSame(range(0, 8), StackLayer::stages()->pluck('position')->all());
    }

    public function test_technologies_show_as_logos_or_as_names_when_there_is_no_logo(): void
    {
        $frontend = StackLayer::where('icon', 'frontend')->firstOrFail();
        $frontend->update(['tech' => 'Blade, Livewire 4 · <b>Homemade</b>,, Blade, Eloquent']);

        // Blade and Eloquent share Laravel's logo, so the journey shows it once.
        $this->get(route('stack.index'))
            ->assertSeeInOrder(['title="Blade, Eloquent"', 'title="Livewire 4"', '<li>&lt;b&gt;Homemade&lt;/b&gt;</li>'], false);

        $this->get(route('stack.show', $frontend))->assertSeeInOrder(['</svg>Blade</li>', '</svg>Livewire 4</li>', '</svg>Eloquent</li>'], false);
    }

    public function test_a_technology_finds_its_logo_however_it_is_typed(): void
    {
        $expected = [
            'Alpine.js' => 'alpinedotjs', 'Alpine Linux 3.20' => 'alpinelinux', 'Vite 8' => 'vite', 'Tailwind CSS 4' => 'tailwindcss',
            'Lucide Icons' => 'lucide', 'GitHub Actions' => 'githubactions', 'HTML5' => 'html5', 'PHP 8.3' => 'php', 'Linux VM' => 'linux',
            'Go 1.23' => 'go', 'Go live checklist' => null, 'Spatie Backup' => null, '4' => null,
        ];

        $this->assertSame($expected, array_combine(
            array_keys($expected),
            array_map(fn ($name) => TechLogo::find((string) $name)['slug'] ?? null, array_keys($expected)),
        ));
    }

    public function test_a_stage_page_shows_its_playbooks_and_links_to_its_neighbours(): void
    {
        [$planning, $frontend, $styling] = StackLayer::orderBy('position')->take(3)->get();
        $frontend->playbooks()->create(['filename' => 'forms.md', 'content' => '"quotes" </script>']);

        $this->get(route('stack.index'))->assertSee('1 playbook →')->assertSee(route('stack.show', $frontend));

        $this->get(route('stack.show', $frontend))
            ->assertOk()
            ->assertSee('forms.md')
            ->assertSee('<div class="sv-no">01</div>', false)
            ->assertSee(route('stack.show', $planning))
            ->assertSee(route('stack.show', $styling))
            ->assertDontSee('"quotes" </script>', false);
    }

    public function test_every_stage_has_a_drawing_a_description_and_a_page(): void
    {
        $journey = $this->get(route('stack.index'))->assertOk();

        foreach (StackLayer::all() as $stage) {
            $journey->assertSee($stage->about())->assertSee(route('stack.show', $stage));
            $this->get(route('stack.show', $stage))->assertOk()->assertSee($stage->about());
        }
    }

    public function test_an_update_can_change_one_field_and_keep_the_rest(): void
    {
        $styling = StackLayer::where('icon', 'styling')->firstOrFail();

        $this->patchJson(route('stack.layers.update', $styling), ['tech' => 'Tailwind CSS 4'])->assertOk();

        $this->assertSame(['Styling', 2, 'Tailwind CSS 4'], array_values($styling->refresh()->only('name', 'position', 'tech')));
    }

    public function test_the_api_requires_a_login(): void
    {
        auth()->logout();

        $this->getJson(route('stack.state'))->assertUnauthorized();
    }

    public function test_a_playbook_can_be_added_edited_and_deleted(): void
    {
        $layer = StackLayer::firstOrFail();

        $id = $this->postJson(route('stack.playbooks.store', $layer), ['filename' => 'setup', 'content' => '# Hi'])
            ->assertOk()
            ->assertJsonPath('filename', 'setup.md')
            ->json('id');

        $this->patchJson(route('stack.playbooks.update', $id), ['filename' => 'setup.md', 'content' => "1. one\n2. two"])
            ->assertOk();
        $this->assertStringContainsString('<ol>', StackPlaybook::find($id)->html());

        $this->deleteJson(route('stack.playbooks.destroy', $id))->assertNoContent();
        $this->assertSame(0, StackPlaybook::count());
    }

    public function test_a_playbook_reports_when_it_last_changed(): void
    {
        $this->travelTo('2026-01-05 10:00:00');
        $playbook = StackLayer::firstOrFail()->playbooks()->create(['filename' => 'a.md', 'content' => 'one']);

        $this->travelTo('2026-02-06 10:00:00');
        $save = fn (string $content) => $this->patchJson(route('stack.playbooks.update', $playbook), ['filename' => 'a.md', 'content' => $content])->json('updated');

        // Saving without a change isn't an update.
        $this->assertStringStartsWith('2026-01-05', $save('one'));
        $this->assertStringStartsWith('2026-02-06', $save('two'));
    }

    public function test_saving_the_same_text_leaves_last_updated_alone(): void
    {
        $this->travelTo('2026-12-01 09:00:00');
        // As an uploaded Windows file was stored before line endings were evened out.
        $playbook = StackLayer::first()->playbooks()->create(['filename' => 'deploy.md', 'content' => "# Deploy\r\nRun it.\r\n"]);

        $this->travelTo('2026-12-05 09:00:00');
        foreach (["# Deploy\nRun it.", "# Deploy\r\nRun it.\r\n", "\n# Deploy\nRun it.\n\n"] as $same) {
            $this->patchJson(route('stack.playbooks.update', $playbook), ['filename' => 'deploy.md', 'content' => $same])->assertOk();
        }
        $this->assertSame('2026-12-01', $playbook->fresh()->updated_at->toDateString());

        $this->patchJson(route('stack.playbooks.update', $playbook), ['filename' => 'deploy.md', 'content' => "# Deploy\nRun it twice."])->assertOk();
        $this->assertSame('2026-12-05', $playbook->fresh()->updated_at->toDateString());
        $this->assertSame("# Deploy\nRun it twice.", $playbook->fresh()->content);
    }

    public function test_a_duplicate_filename_is_refused_within_a_layer_only(): void
    {
        [$first, $second] = StackLayer::take(2)->get();
        $body = ['filename' => 'notes.md', 'content' => 'original'];

        $this->postJson(route('stack.playbooks.store', $first), $body)->assertOk();
        $this->postJson(route('stack.playbooks.store', $first), [...$body, 'content' => 'other'])->assertUnprocessable();
        $this->postJson(route('stack.playbooks.store', $second), $body)->assertOk();

        $this->assertSame('original', $first->playbooks()->first()->content);
    }

    public function test_playbooks_can_be_rearranged(): void
    {
        $layer = StackLayer::firstOrFail();
        $add = fn (string $name) => $this->postJson(route('stack.playbooks.store', $layer), ['filename' => $name, 'content' => $name])->json('id');
        $this->travelTo('2026-12-01');
        [$a, $b, $c] = [$add('a'), $add('b'), $add('c')];
        $listed = fn () => $layer->playbooks()->pluck('id')->all();
        $this->assertSame([$a, $b, $c], $listed());

        $this->travelTo('2026-12-05');
        $this->patchJson(route('stack.playbooks.order', $layer), ['ids' => [$c, $a, $b]])->assertNoContent();

        $this->assertSame([$c, $a, $b], $listed());
        $this->assertSame('2026-12-01', StackPlaybook::find($c)->updated_at->toDateString());

        $d = $add('d');
        $this->assertSame([$c, $a, $b, $d], $listed());
    }

    public function test_an_order_must_list_exactly_the_layers_playbooks(): void
    {
        [$layer, $other] = StackLayer::stages()->take(2)->get();
        $mine = $layer->playbooks()->create(['filename' => 'a.md', 'content' => 'a']);
        $second = $layer->playbooks()->create(['filename' => 'b.md', 'content' => 'b']);
        $theirs = $other->playbooks()->create(['filename' => 'a.md', 'content' => 'a']);

        foreach ([[$second->id], [$second->id, $theirs->id], [$second->id, $second->id]] as $ids) {
            $this->patchJson(route('stack.playbooks.order', $layer), ['ids' => $ids])->assertUnprocessable();
        }

        $this->assertSame([$mine->id, $second->id], $layer->playbooks()->pluck('id')->all());
    }

    public function test_html_and_unsafe_links_in_a_playbook_are_not_rendered(): void
    {
        $html = $this->postJson(route('stack.playbooks.store', StackLayer::firstOrFail()), [
            'filename' => 'x.md', 'content' => "<script>alert(1)</script>\n\n[x](javascript:alert(1))",
        ])->json('html');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_layers_can_be_inserted_and_moved_to_any_depth(): void
    {
        $id = $this->postJson(route('stack.layers.store'), $this->layerInput(['position' => 2]))->assertOk()->json('id');
        $this->assertSame(['Planning', 'Queues', 'Frontend'], array_slice($this->names(), 0, 3));

        $this->patchJson(route('stack.layers.update', $id), $this->layerInput(['position' => 10]))->assertOk();
        $this->assertSame('Queues', $this->names()[9]);
        $this->assertSame(range(0, 9), StackLayer::orderBy('position')->pluck('position')->all());
    }

    public function test_an_invalid_layer_is_rejected(): void
    {
        $this->postJson(route('stack.layers.store'), $this->layerInput([
            'zone' => 'space', 'icon' => 'rocket', 'accent' => 'red"><script>',
        ]))->assertJsonValidationErrors(['zone', 'icon', 'accent']);
    }

    public function test_a_layer_with_playbooks_cannot_be_deleted(): void
    {
        $layer = StackLayer::firstOrFail();
        $playbook = $layer->playbooks()->create(['filename' => 'a.md', 'content' => 'a']);

        $this->deleteJson(route('stack.layers.destroy', $layer))->assertUnprocessable();
        $this->assertModelExists($layer);

        $playbook->delete();
        $this->deleteJson(route('stack.layers.destroy', $layer))->assertNoContent();
        $this->assertModelMissing($layer);
    }
}
