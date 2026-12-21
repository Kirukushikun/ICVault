<?php

namespace App\Tools\Quiz\Livewire;

use App\Platform\Settings\Settings;
use App\Tools\Quiz\Jobs\ResetMasteryProgress;
use App\Tools\Quiz\Jobs\ResetQuestionPool;
use App\Tools\Quiz\Models\Attempt;
use App\Tools\Quiz\Models\Question;
use App\Tools\Quiz\Models\QuizSession;
use Livewire\Component;

/** The quiz's destructive resets, at the bottom of its section on the Settings page. */
class QuizDangerZone extends Component
{
    public bool $confirmingDelete = false;

    public string $deleteConfirmText = '';

    public bool $confirmingClear = false;

    public string $clearConfirmText = '';

    public function startDeleteConfirm(): void
    {
        $this->confirmingDelete = true;
        $this->deleteConfirmText = '';
    }

    public function cancelDeleteConfirm(): void
    {
        $this->reset(['confirmingDelete', 'deleteConfirmText']);
    }

    public function confirmDelete(): void
    {
        if ($this->deleteConfirmText !== 'DELETE') {
            $this->addError('deleteConfirmText', 'Type DELETE exactly to confirm.');

            return;
        }

        // No queue worker runs in this environment — a plain dispatch() would
        // land the job in the `jobs` table and sit there forever, making the
        // button look broken. Sync it, same reasoning as ParseImportBatch.
        ResetQuestionPool::dispatchSync();

        $this->reset(['confirmingDelete', 'deleteConfirmText']);

        $this->dispatch('toast', message: 'Question pool deleted.');
    }

    public function startClearConfirm(): void
    {
        $this->confirmingClear = true;
        $this->clearConfirmText = '';
    }

    public function cancelClearConfirm(): void
    {
        $this->reset(['confirmingClear', 'clearConfirmText']);
    }

    public function confirmClear(): void
    {
        if ($this->clearConfirmText !== 'RESET') {
            $this->addError('clearConfirmText', 'Type RESET exactly to confirm.');

            return;
        }

        ResetMasteryProgress::dispatchSync();

        $this->reset(['confirmingClear', 'clearConfirmText']);

        $this->dispatch('toast', message: 'Progress cleared.');
    }

    /**
     * Breaks the running streak by moving its cutoff to now — QuizDashboard's
     * streak calc ignores any session on or before `streak_broken_at`.
     */
    public function resetStreak(Settings $settings): void
    {
        $settings->set('quiz', 'streak_broken_at', now()->toDateTimeString());

        $this->dispatch('toast', message: 'Streak reset.');
    }

    public function render()
    {
        return view('tools.quiz.danger-zone', [
            'questionCount' => Question::count(),
            'sessionCount' => QuizSession::count(),
            'attemptCount' => Attempt::count(),
        ]);
    }
}
