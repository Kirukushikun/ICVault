<?php

namespace Tests\Feature\Tools\Lab;

use App\Models\User;
use App\Tools\Lab\IdpSeedData;
use App\Tools\Lab\Models\IdpActivity;
use App\Tools\Lab\Models\IdpAttachment;
use App\Tools\Lab\Models\IdpReview;
use App\Tools\Lab\Models\IdpSnapshot;
use App\Tools\Lab\Models\IdpSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdpTrackerApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        IdpSeedData::apply();
    }

    // ---------------------------------------------------------------- state

    public function test_state_lists_every_seeded_activity(): void
    {
        $response = $this->getJson(route('lab.idp.state'))->assertOk();

        $response->assertJsonCount(30, 'activities');
        $response->assertJsonPath('activities.0.id', 0);
        $response->assertJsonPath('activities.0.area', 'System Architecture & Solution Design');
        $response->assertJsonStructure([
            'activities' => [['id', 'area', 'obj', 'desc', 'type', 'status', 'target', 'notes', 'sources', 'files']],
            'reviews',
            'history',
        ]);
    }

    // ----------------------------------------------------------- activities

    public function test_updating_status_updates_the_activity_and_records_todays_snapshot(): void
    {
        $this->assertSame(0, IdpSnapshot::count());

        $response = $this->patchJson(route('lab.idp.activities.update', 0), ['status' => 'Completed'])
            ->assertOk();

        $this->assertSame('Completed', $response->json('activity.status'));
        $this->assertSame('Completed', IdpActivity::find(0)->status->value);

        $snapshot = IdpSnapshot::sole();
        $this->assertSame(now()->toDateString(), $snapshot->snapshot_date->toDateString());
        $this->assertSame($response->json('history.0.pct'), $snapshot->overall_pct);
    }

    public function test_a_second_status_change_the_same_day_updates_the_same_snapshot_row(): void
    {
        $this->patchJson(route('lab.idp.activities.update', 0), ['status' => 'Completed'])->assertOk();
        $this->patchJson(route('lab.idp.activities.update', 1), ['status' => 'Completed'])->assertOk();

        $this->assertSame(1, IdpSnapshot::count());
    }

    public function test_updating_notes_or_target_date_does_not_touch_the_snapshot(): void
    {
        $this->patchJson(route('lab.idp.activities.update', 0), [
            'notes' => 'Blocked on review',
            'target_date' => '2026-10-01',
        ])->assertOk();

        $this->assertSame(0, IdpSnapshot::count());
        $this->assertSame('Blocked on review', IdpActivity::find(0)->notes);
        $this->assertSame('2026-10-01', IdpActivity::find(0)->target_date->toDateString());
    }

    public function test_an_unrecognised_status_is_rejected(): void
    {
        $this->patchJson(route('lab.idp.activities.update', 0), ['status' => 'Nope'])
            ->assertInvalid('status');
    }

    // ---------------------------------------------------------------- order

    public function test_reorder_saves_positions_and_topics_and_state_follows_it(): void
    {
        $ids = IdpActivity::orderBy('id')->pluck('id')->reverse()->values();

        $order = $ids->map(fn (int $id) => [
            'id' => $id,
            'area' => $id === 0 ? 'Brand New Topic' : IdpActivity::find($id)->area,
        ])->all();

        $this->putJson(route('lab.idp.reorder'), ['order' => $order])->assertNoContent();

        $state = $this->getJson(route('lab.idp.state'))->assertOk();
        $this->assertSame($ids->all(), array_column($state->json('activities'), 'id'));
        $this->assertSame('Brand New Topic', IdpActivity::find(0)->area);
        $this->assertSame(29, IdpActivity::find(0)->position);
    }

    public function test_reorder_must_include_every_activity(): void
    {
        $this->putJson(route('lab.idp.reorder'), [
            'order' => [['id' => 0, 'area' => 'Only one']],
        ])->assertInvalid('order');
    }

    public function test_reorder_rejects_topic_names_that_would_break_the_page(): void
    {
        $order = IdpActivity::orderBy('id')->get()
            ->map(fn (IdpActivity $a) => ['id' => $a->id, 'area' => $a->id === 0 ? 'Bad "quote"' : $a->area])
            ->all();

        $this->putJson(route('lab.idp.reorder'), ['order' => $order])->assertInvalid('order.0.area');
    }

    // --------------------------------------------------------------- sources

    public function test_a_source_can_be_added_and_deleted(): void
    {
        $source = $this->postJson(route('lab.idp.sources.store', 0), [
            'label' => 'Docs',
            'url' => 'https://example.com',
        ])->assertOk()->json();

        $this->assertDatabaseHas('idp_sources', ['id' => $source['id'], 'activity_id' => 0]);

        $this->deleteJson(route('lab.idp.sources.destroy', $source['id']))->assertNoContent();

        $this->assertDatabaseMissing('idp_sources', ['id' => $source['id']]);
    }

    // ----------------------------------------------------------- attachments

    public function test_an_attachment_can_be_uploaded_downloaded_and_deleted(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf');

        $attachment = $this->postJson(route('lab.idp.attachments.store', 0), ['file' => $file])
            ->assertOk()
            ->json();

        $this->assertSame('notes.pdf', $attachment['name']);
        $this->assertFalse($attachment['isImage']);

        $stored = IdpAttachment::findOrFail($attachment['id']);
        Storage::disk('local')->assertExists($stored->path);

        $this->get($attachment['url'])->assertOk();

        $this->deleteJson(route('lab.idp.attachments.destroy', $attachment['id']))->assertNoContent();

        Storage::disk('local')->assertMissing($stored->path);
        $this->assertDatabaseMissing('idp_attachments', ['id' => $attachment['id']]);
    }

    public function test_an_image_attachment_is_flagged_as_an_image(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('photo.jpg', 50, 'image/jpeg');

        $attachment = $this->postJson(route('lab.idp.attachments.store', 0), ['file' => $file])
            ->assertOk()
            ->json();

        $this->assertTrue($attachment['isImage']);
    }

    // -------------------------------------------------------------- reviews

    public function test_a_review_can_be_added_and_deleted(): void
    {
        $review = $this->postJson(route('lab.idp.reviews.store'), [
            'date' => '2026-09-01',
            'progress' => 'Shipped the migration',
        ])->assertOk()->json();

        $this->assertSame('2026-09-01', $review['date']);
        $this->assertDatabaseHas('idp_reviews', ['id' => $review['id']]);

        $this->deleteJson(route('lab.idp.reviews.destroy', $review['id']))->assertNoContent();

        $this->assertDatabaseMissing('idp_reviews', ['id' => $review['id']]);
    }

    // ---------------------------------------------------------------- reset

    public function test_reset_restores_seed_values_but_keeps_sources_attachments_and_reviews(): void
    {
        Storage::fake('local');

        $this->patchJson(route('lab.idp.activities.update', 0), [
            'status' => 'Completed',
            'notes' => 'My own note',
            'target_date' => '2026-01-01',
        ])->assertOk();

        $source = IdpSource::create(['activity_id' => 0, 'label' => 'Docs', 'url' => 'https://example.com']);
        $attachment = IdpAttachment::create([
            'activity_id' => 0, 'disk' => 'local', 'path' => 'idp/0/keep.txt', 'original_name' => 'keep.txt', 'size' => 3,
        ]);
        $review = IdpReview::create(['review_date' => '2026-09-01', 'progress' => 'Kept across reset']);

        $this->postJson(route('lab.idp.reset'))->assertNoContent();

        $activity = IdpActivity::find(0);
        $this->assertSame('In Progress', $activity->status->value); // seed default for activity 0
        $this->assertNull($activity->notes);
        $this->assertNotSame('2026-01-01', $activity->target_date->toDateString());

        $this->assertDatabaseHas('idp_sources', ['id' => $source->id]);
        $this->assertDatabaseHas('idp_attachments', ['id' => $attachment->id]);
        $this->assertDatabaseHas('idp_reviews', ['id' => $review->id]);
    }

    // --------------------------------------------------------------- import

    public function test_importing_an_export_restores_progress_without_duplicating(): void
    {
        $activity = IdpActivity::find(3);
        $activity->update(['status' => 'Completed', 'notes' => 'Audit done', 'target_date' => '2026-10-01']);
        $activity->sources()->create(['label' => 'OWASP', 'url' => 'https://owasp.org']);
        IdpReview::create(['review_date' => '2026-09-30', 'progress' => 'Good']);
        IdpSnapshot::create(['snapshot_date' => '2026-09-30', 'overall_pct' => 40]);

        $export = $this->getJson(route('lab.idp.state'))->json();

        IdpSeedData::apply();
        IdpSource::query()->delete();
        IdpReview::query()->delete();
        IdpSnapshot::query()->delete();

        $this->postJson(route('lab.idp.import'), $export)->assertNoContent();
        $this->postJson(route('lab.idp.import'), $export)->assertNoContent();

        $activity->refresh();
        $this->assertSame('Completed', $activity->status->value);
        $this->assertSame('Audit done', $activity->notes);
        $this->assertSame('2026-10-01', $activity->target_date->toDateString());
        $this->assertSame(1, IdpSource::count());
        $this->assertSame(1, IdpReview::count());
        $this->assertSame(40, IdpSnapshot::whereDate('snapshot_date', '2026-09-30')->value('overall_pct'));
        $this->assertSame(2, IdpSnapshot::count()); // the imported day plus today
    }

    public function test_an_invalid_import_changes_nothing(): void
    {
        $export = $this->getJson(route('lab.idp.state'))->json();
        $export['activities'][0]['notes'] = 'should not be saved';
        $export['activities'][29]['status'] = 'Nonsense';

        $this->postJson(route('lab.idp.import'), $export)->assertUnprocessable();

        $this->assertNull(IdpActivity::find(0)->notes);
    }
}
