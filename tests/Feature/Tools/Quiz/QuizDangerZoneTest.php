<?php

namespace Tests\Feature\Tools\Quiz;

use App\Models\User;
use App\Platform\Settings\Settings;
use App\Tools\Quiz\Livewire\QuizDangerZone;
use App\Tools\Quiz\Models\Question;
use App\Tools\Quiz\Models\QuizSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuizDangerZoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_delete_all_requires_exact_confirmation_text(): void
    {
        Question::factory()->fillBlank('a')->create();

        Livewire::test(QuizDangerZone::class)
            ->call('startDeleteConfirm')
            ->set('deleteConfirmText', 'delete')
            ->call('confirmDelete')
            ->assertHasErrors(['deleteConfirmText']);

        $this->assertSame(1, Question::count());
    }

    public function test_delete_all_dispatches_the_reset_question_pool_job_once_confirmed(): void
    {
        Question::factory()->fillBlank('a')->create();

        Livewire::test(QuizDangerZone::class)
            ->call('startDeleteConfirm')
            ->set('deleteConfirmText', 'DELETE')
            ->call('confirmDelete')
            ->assertSet('confirmingDelete', false);

        $this->assertSame(0, Question::count());
    }

    public function test_clear_progress_requires_exact_confirmation_text(): void
    {
        $session = QuizSession::factory()->create();

        Livewire::test(QuizDangerZone::class)
            ->call('startClearConfirm')
            ->set('clearConfirmText', 'reset')
            ->call('confirmClear')
            ->assertHasErrors(['clearConfirmText']);

        $this->assertSame(1, QuizSession::count());
    }

    public function test_clear_progress_dispatches_the_reset_mastery_progress_job_once_confirmed(): void
    {
        QuizSession::factory()->create();

        Livewire::test(QuizDangerZone::class)
            ->call('startClearConfirm')
            ->set('clearConfirmText', 'RESET')
            ->call('confirmClear')
            ->assertSet('confirmingClear', false);

        $this->assertSame(0, QuizSession::count());
    }

    public function test_reset_streak_moves_the_streak_cutoff_to_now(): void
    {
        Livewire::test(QuizDangerZone::class)->call('resetStreak');

        $this->assertNotNull(app(Settings::class)->get('quiz', 'streak_broken_at'));
    }
}
