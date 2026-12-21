<?php

namespace Tests\Feature\Tools\Quiz;

use App\Models\User;
use App\Tools\Quiz\Livewire\CategoryManager;
use App\Tools\Quiz\Models\Category;
use App\Tools\Quiz\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_it_adds_a_category(): void
    {
        Livewire::test(CategoryManager::class)
            ->set('newCategoryName', 'Docker')
            ->set('newCategoryColor', '#1a5f7a')
            ->call('addCategory')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('categories', ['name' => 'Docker', 'slug' => 'docker', 'color' => '#1a5f7a']);
    }

    public function test_it_rejects_a_duplicate_category_name(): void
    {
        Category::factory()->create(['name' => 'Docker']);

        Livewire::test(CategoryManager::class)
            ->set('newCategoryName', 'Docker')
            ->call('addCategory')
            ->assertHasErrors(['newCategoryName']);
    }

    public function test_it_deletes_a_category(): void
    {
        $category = Category::factory()->create();

        Livewire::test(CategoryManager::class)->call('deleteCategory', $category->id);

        $this->assertModelMissing($category);
    }

    /** Categories cascade-delete their questions — see the questions table migration. */
    public function test_deleting_a_category_also_removes_its_questions(): void
    {
        $category = Category::factory()->create();
        $question = Question::factory()->for($category)->create();

        Livewire::test(CategoryManager::class)->call('deleteCategory', $category->id);

        $this->assertModelMissing($question);
    }

    public function test_the_library_shelf_shows_it_and_a_reading_page_does_not(): void
    {
        $category = Category::factory()->create();

        $this->get(route('quiz.library'))->assertOk()->assertSeeLivewire(CategoryManager::class);
        $this->get(route('quiz.library', ['book' => $category->id]))->assertOk()->assertDontSeeLivewire(CategoryManager::class);
    }
}
