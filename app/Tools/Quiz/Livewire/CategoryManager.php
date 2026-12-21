<?php

namespace App\Tools\Quiz\Livewire;

use App\Tools\Quiz\Models\Category;
use Illuminate\Support\Str;
use Livewire\Component;

/** Adds and deletes categories, under the Library's bookcase. */
class CategoryManager extends Component
{
    public string $newCategoryName = '';

    public string $newCategoryColor = '#c3073f';

    public function addCategory(): void
    {
        $this->validate([
            'newCategoryName' => ['required', 'string', 'max:60', 'unique:categories,name'],
            'newCategoryColor' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        Category::create([
            'name' => $this->newCategoryName,
            'slug' => Str::slug($this->newCategoryName),
            'color' => $this->newCategoryColor,
        ]);

        $this->reset(['newCategoryName', 'newCategoryColor']);
        $this->newCategoryColor = '#c3073f';

        $this->dispatch('toast', message: '✓ Category added');
        $this->dispatch('quiz-pool-changed');
    }

    public function deleteCategory(int $id): void
    {
        // Cascade-deletes the category's questions too (see the questions
        // migration's onDelete) — the confirm text on the button already
        // names how many, so this is the reader's informed call.
        Category::findOrFail($id)->delete();

        $this->dispatch('toast', message: 'Category deleted.');
        $this->dispatch('quiz-pool-changed');
    }

    public function render()
    {
        return view('tools.quiz.category-manager', [
            'categories' => Category::withCount('questions')->orderBy('name')->get(),
        ]);
    }
}
