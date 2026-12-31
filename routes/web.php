<?php

use App\Platform\Http\Controllers\BackupController;
use App\Platform\Livewire\Auth\LoginPage;
use App\Platform\Livewire\Hub\HubPage;
use App\Platform\Livewire\Settings\SettingsPage;
use App\Tools\Lab\Http\Controllers\IdpTrackerController;
use App\Tools\Lab\Http\Controllers\ProjectFrameController;
use App\Tools\Lab\Http\Controllers\StemSongController;
use App\Tools\Lab\Http\Controllers\StemSplitQueueController;
use App\Tools\Lab\Http\Controllers\StemSplitterController;
use App\Tools\Lab\Livewire\ProjectIndex;
use App\Tools\Lab\Livewire\ProjectViewer;
use App\Tools\Quiz\Livewire\ImportPage;
use App\Tools\Quiz\Livewire\QuestionBrowser;
use App\Tools\Quiz\Livewire\QuizDashboard;
use App\Tools\Quiz\Livewire\QuizRunner;
use App\Tools\Stack\Http\Controllers\StackController;
use App\Tools\Stack\Livewire\StackMap;
use App\Tools\Stack\Livewire\StackStage;
use App\Tools\Visualizer\Livewire\GuideIndex;
use App\Tools\Visualizer\Livewire\GuideViewer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Platform
|--------------------------------------------------------------------------
*/

Route::get('/login', LoginPage::class)->middleware('guest')->name('login');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', HubPage::class)->name('hub');
    Route::get('/settings/backup/download', [BackupController::class, 'export'])->name('backup.export');
    Route::post('/settings/backup', [BackupController::class, 'import'])->name('backup.import');
    Route::get('/settings/{section?}', SettingsPage::class)->name('settings');

    /*
    |----------------------------------------------------------------------
    | Tools
    |----------------------------------------------------------------------
    |
    | One prefixed, name-spaced group per tool. A tool's routes never leak
    | outside its group, which is what lets the registry's `route_pattern`
    | match them wholesale for sidebar highlighting.
    |
    */

    Route::prefix('quiz')->name('quiz.')->group(function () {
        Route::get('/', QuizDashboard::class)->name('dashboard');
        Route::get('/session', QuizRunner::class)->name('session');
        Route::get('/import', ImportPage::class)->name('import');
        Route::get('/library', QuestionBrowser::class)->name('library');
        Route::redirect('/settings', '/settings/quiz');
    });

    Route::prefix('visualizer')->name('visualizer.')->group(function () {
        Route::get('/', GuideIndex::class)->name('index');
        Route::get('/{guide}', GuideViewer::class)->name('guide');
    });

    Route::prefix('stack')->name('stack.')->group(function () {
        Route::get('/', StackMap::class)->name('index');
        Route::get('/{layer}', StackStage::class)->whereNumber('layer')->name('show');
        Route::get('/state', [StackController::class, 'state'])->name('state');
        Route::post('/layers', [StackController::class, 'storeLayer'])->name('layers.store');
        Route::patch('/layers/{layer}', [StackController::class, 'updateLayer'])->name('layers.update');
        Route::delete('/layers/{layer}', [StackController::class, 'destroyLayer'])->name('layers.destroy');
        Route::post('/layers/{layer}/playbooks', [StackController::class, 'storePlaybook'])->name('playbooks.store');
        Route::patch('/layers/{layer}/playbooks/order', [StackController::class, 'orderPlaybooks'])->name('playbooks.order');
        Route::patch('/playbooks/{playbook}', [StackController::class, 'updatePlaybook'])->name('playbooks.update');
        Route::patch('/playbooks/{playbook}/move', [StackController::class, 'movePlaybook'])->name('playbooks.move');
        Route::delete('/playbooks/{playbook}', [StackController::class, 'destroyPlaybook'])->name('playbooks.destroy');
    });

    Route::prefix('lab')->name('lab.')->group(function () {
        Route::get('/', ProjectIndex::class)->name('index');

        // IDP Tracker's JSON backend — declared before the {project}
        // wildcard below so an extra path segment (e.g. /idp-tracker/state)
        // never has a chance to be swallowed by it.
        Route::prefix('idp-tracker')->name('idp.')->group(function () {
            Route::get('/state', [IdpTrackerController::class, 'state'])->name('state');
            Route::put('/order', [IdpTrackerController::class, 'reorder'])->name('reorder');
            Route::patch('/activities/{activity}', [IdpTrackerController::class, 'updateActivity'])->name('activities.update');
            Route::post('/activities/{activity}/sources', [IdpTrackerController::class, 'storeSource'])->name('sources.store');
            Route::delete('/sources/{source}', [IdpTrackerController::class, 'destroySource'])->name('sources.destroy');
            Route::post('/activities/{activity}/attachments', [IdpTrackerController::class, 'storeAttachment'])->name('attachments.store');
            Route::get('/attachments/{attachment}', [IdpTrackerController::class, 'showAttachment'])->name('attachments.show');
            Route::delete('/attachments/{attachment}', [IdpTrackerController::class, 'destroyAttachment'])->name('attachments.destroy');
            Route::post('/reviews', [IdpTrackerController::class, 'storeReview'])->name('reviews.store');
            Route::delete('/reviews/{review}', [IdpTrackerController::class, 'destroyReview'])->name('reviews.destroy');
            Route::post('/import', [IdpTrackerController::class, 'import'])->name('import');
            Route::post('/reset', [IdpTrackerController::class, 'reset'])->name('reset');
        });

        // A YouTube link's audio, for the Stem Splitter page to split.
        Route::post('/stem-splitter/audio', [StemSplitterController::class, 'audio'])
            ->middleware('throttle:12,1')->name('stems.audio');

        // Links sent from a phone or tablet, for the computer's splitting station to split.
        Route::prefix('stem-splitter/queue')->name('stems.queue.')->whereUuid('uuid')->group(function () {
            Route::get('/', [StemSplitQueueController::class, 'index'])->name('index');
            Route::post('/', [StemSplitQueueController::class, 'store'])->middleware('throttle:20,1')->name('store');
            Route::post('/claim', [StemSplitQueueController::class, 'claim'])->name('claim');
            Route::post('/station', [StemSplitQueueController::class, 'station'])->name('station');
            Route::delete('/station', [StemSplitQueueController::class, 'leave'])->name('leave');
            Route::patch('/{uuid}', [StemSplitQueueController::class, 'update'])->name('update');
            Route::delete('/{uuid}', [StemSplitQueueController::class, 'destroy'])->name('destroy');
        });

        // Songs the page has split and saved here, to open on any device.
        Route::prefix('stem-splitter/songs')->name('stems.songs.')->whereUuid('uuid')->group(function () {
            Route::get('/', [StemSongController::class, 'index'])->name('index');
            Route::post('/{uuid}', [StemSongController::class, 'store'])->name('store');
            Route::get('/{uuid}', [StemSongController::class, 'show'])->name('show');
            Route::put('/{uuid}', [StemSongController::class, 'update'])->name('update');
            Route::delete('/{uuid}', [StemSongController::class, 'destroy'])->name('destroy');
            Route::get('/{uuid}/audio', [StemSongController::class, 'audio'])->name('audio');
            Route::put('/{uuid}/audio', [StemSongController::class, 'append'])->name('append');
            Route::get('/{uuid}/rhythm', [StemSongController::class, 'rhythm'])->name('rhythm');
            Route::put('/{uuid}/rhythm', [StemSongController::class, 'appendRhythm'])->name('rhythm.append');
            Route::delete('/{uuid}/rhythm', [StemSongController::class, 'dropRhythm'])->name('rhythm.destroy');
            Route::get('/{uuid}/clips', [StemSongController::class, 'clips'])->name('clips');
            Route::put('/{uuid}/clips', [StemSongController::class, 'appendClips'])->name('clips.append');
            Route::delete('/{uuid}/clips', [StemSongController::class, 'dropClips'])->name('clips.destroy');
        });

        // A standalone project's page, loaded by the frame on its project page.
        Route::get('/{project}/frame', ProjectFrameController::class)->name('frame');

        Route::get('/{project}', ProjectViewer::class)->name('project');
    });
});
