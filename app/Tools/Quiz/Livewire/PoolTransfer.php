<?php

namespace App\Tools\Quiz\Livewire;

use App\Tools\Quiz\Models\Attempt;
use App\Tools\Quiz\Models\Category;
use App\Tools\Quiz\Models\Question;
use App\Tools\Quiz\Models\QuizSession;
use App\Tools\Quiz\Services\PoolExportService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Takes the whole question pool out as a file and back in, on the Import page. */
class PoolTransfer extends Component
{
    use WithFileUploads;

    public $importFile;

    public string $importMode = 'merge';

    public function exportJson()
    {
        $payload = app(PoolExportService::class)->toJson();

        return response()->streamDownload(
            fn () => print ($payload),
            'icvault-export-'.now()->format('Y-m-d_His').'.json',
            ['Content-Type' => 'application/json']
        );
    }

    public function exportCsv()
    {
        $payload = app(PoolExportService::class)->toCsv();

        return response()->streamDownload(
            fn () => print ($payload),
            'icvault-export-'.now()->format('Y-m-d_His').'.csv',
            ['Content-Type' => 'text/csv']
        );
    }

    public function exportMarkdown()
    {
        $payload = app(PoolExportService::class)->toMarkdown();

        return response()->streamDownload(
            fn () => print ($payload),
            'icvault-export-'.now()->format('Y-m-d_His').'.md',
            ['Content-Type' => 'text/markdown']
        );
    }

    public function runImport(): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'extensions:json'],
            'importMode' => ['required', 'in:merge,replace'],
        ]);

        $decoded = json_decode(file_get_contents($this->importFile->getRealPath()), true);

        if (! is_array($decoded) || ! isset($decoded['questions']) || ! is_array($decoded['questions'])) {
            $this->addError('importFile', 'That file does not look like an ICVault export.');

            return;
        }

        $imported = DB::transaction(function () use ($decoded) {
            if ($this->importMode === 'replace') {
                Question::query()->delete();
            }

            $count = 0;

            foreach ($decoded['questions'] as $row) {
                if (empty($row['prompt']) || empty($row['answer']) || empty($row['difficulty']) || empty($row['type'])) {
                    continue;
                }

                if (empty($row['category_slug'])) {
                    continue;
                }

                $category = Category::firstOrCreate(
                    ['slug' => $row['category_slug']],
                    [
                        'name' => $row['category_name'] ?? ucfirst($row['category_slug']),
                        'color' => $row['category_color'] ?? '#666666',
                    ]
                );

                $isDuplicate = $this->importMode === 'merge' && Question::where('prompt', $row['prompt'])
                    ->where('category_id', $category?->id)
                    ->exists();

                if ($isDuplicate) {
                    continue;
                }

                Question::create([
                    'category_id' => $category?->id,
                    'difficulty' => $row['difficulty'],
                    'type' => $row['type'],
                    'prompt' => $row['prompt'],
                    'options_json' => $row['options'] ?? null,
                    'answer' => $row['answer'],
                    'explanation' => $row['explanation'] ?? null,
                ]);

                $count++;
            }

            return $count;
        });

        $this->reset('importFile');

        $this->dispatch('toast', message: "Imported {$imported} question(s).");
        $this->dispatch('quiz-pool-changed');
    }

    public function render()
    {
        $totalAttempts = Attempt::count();

        return view('tools.quiz.pool-transfer', [
            'questionCount' => Question::count(),
            'categoryCount' => Category::count(),
            'sessionCount' => QuizSession::count(),
            'avgRecall' => $totalAttempts > 0 ? (int) round(Attempt::where('correct', true)->count() / $totalAttempts * 100) : 0,
        ]);
    }
}
