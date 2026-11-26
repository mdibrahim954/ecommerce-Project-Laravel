<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());
    }

    public function test_items_can_be_added_edited_hidden_and_removed(): void
    {
        $this->post('/admin/menus', ['label' => 'Eid', 'type' => 'custom', 'url' => '/sale', 'badge' => 'New', 'is_active' => '1'])->assertSessionHasNoErrors();
        $item = MenuItem::query()->firstWhere('label', 'Eid');
        $this->get('/')->assertSee('Eid');

        $this->put("/admin/menus/{$item->id}", ['label' => 'Eid offers', 'type' => 'custom', 'url' => '/sale', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Eid offers');

        $this->patch("/admin/menus/{$item->id}/toggle");
        $this->get('/contact');
        $this->get('/')->assertDontSee('Eid offers');

        $this->delete("/admin/menus/{$item->id}")->assertSessionHas('status');
        $this->assertModelMissing($item);
    }

    public function test_mega_menu_shows_columns_links_and_photos(): void
    {
        $this->post('/admin/menus', ['label' => 'Women', 'type' => 'custom', 'url' => '/shop', 'layout' => 'mega', 'is_active' => '1']);
        $top = MenuItem::query()->firstWhere('label', 'Women');
        $this->post('/admin/menus', ['label' => 'Ethnic', 'type' => 'heading', 'parent_id' => $top->id, 'is_active' => '1'])->assertSessionHasNoErrors();
        $column = MenuItem::query()->firstWhere('label', 'Ethnic');
        $this->post('/admin/menus', ['label' => 'Sarees', 'type' => 'custom', 'url' => '/shop', 'parent_id' => $column->id, 'is_active' => '1']);
        $this->post('/admin/menus', ['label' => 'Photo tile', 'type' => 'custom', 'url' => '/sale', 'parent_id' => $top->id, 'is_active' => '1', 'image' => UploadedFile::fake()->image('a.jpg', 400, 500)])->assertSessionHasNoErrors();

        $image = MenuItem::query()->firstWhere('label', 'Photo tile')->image;
        $this->assertStringEndsWith('.webp', $image);
        Storage::disk('public')->assertExists($image);
        $this->get('/')->assertOk()->assertSeeInOrder(['Women', 'Ethnic', 'Sarees', 'Photo tile']);
        $this->get('/admin/menus')->assertOk()->assertSee('Mega menu');

        $this->delete("/admin/menus/{$top->id}");
        $this->assertSame(0, MenuItem::query()->count());
        Storage::disk('public')->assertMissing($image);
    }

    public function test_items_can_be_reordered_and_nested(): void
    {
        [$first, $second, $third] = collect([1, 2, 3])->map(fn (int $order): MenuItem => MenuItem::factory()->create(['sort_order' => $order]))->all();
        $order = fn (?int $parent = null): array => MenuItem::query()->siblings($parent)->pluck('id')->all();

        $this->patch("/admin/menus/{$third->id}/place", ['target_id' => $first->id, 'position' => 'before'])->assertSessionHasNoErrors();
        $this->assertSame([$third->id, $first->id, $second->id], $order());

        $this->patch("/admin/menus/{$third->id}/place", ['target_id' => $second->id, 'position' => 'after']);
        $this->assertSame([$first->id, $second->id, $third->id], $order());

        $this->patch("/admin/menus/{$second->id}/place", ['target_id' => $first->id, 'position' => 'inside']);
        $this->assertSame([[$first->id, $third->id], [$second->id]], [$order(), $order($first->id)]);
    }

    public function test_menu_never_goes_too_deep_or_in_a_circle(): void
    {
        $top = MenuItem::factory()->create();
        $middle = MenuItem::factory()->create(['parent_id' => $top->id]);
        $bottom = MenuItem::factory()->create(['parent_id' => $middle->id]);
        $loose = MenuItem::factory()->create();

        $this->patch("/admin/menus/{$loose->id}/place", ['target_id' => $bottom->id, 'position' => 'inside'])->assertSessionHasErrors('menu');
        $this->patch("/admin/menus/{$top->id}/place", ['target_id' => $middle->id, 'position' => 'inside'])->assertSessionHasErrors('menu');
        $this->put("/admin/menus/{$top->id}", ['label' => 'X', 'type' => 'custom', 'url' => '/', 'parent_id' => $bottom->id])->assertSessionHasErrors('parent_id');
        $this->patch("/admin/menus/{$top->id}/place", ['target_id' => $loose->id, 'position' => 'inside'])->assertSessionHasErrors('menu');
    }

    public function test_unsafe_links_are_refused(): void
    {
        foreach (['javascript:alert(1)', '//evil.example', ''] as $url) {
            $this->post('/admin/menus', ['label' => 'Bad', 'type' => 'custom', 'url' => $url])->assertSessionHasErrors('url');
        }
    }

    public function test_categories_and_pages_can_be_added_in_one_go(): void
    {
        $parent = Category::factory()->create(['name' => 'Footwear']);
        Category::factory()->create(['name' => 'Sandals', 'parent_id' => $parent->id]);
        $page = Page::query()->create(['title' => 'Careers', 'slug' => 'careers', 'body' => 'Hi', 'is_active' => true]);

        $this->post('/admin/menus/many', [])->assertSessionHasErrors('categories');
        $this->post('/admin/menus/many', ['categories' => [$parent->id], 'pages' => [$page->id], 'with_children' => '1'])->assertSessionHasNoErrors();

        $this->assertSame(3, MenuItem::query()->count());
        $this->get('/')->assertSeeInOrder(['Footwear', 'Sandals', 'Careers']);

        $parent->update(['is_active' => false]);
        $this->get('/contact')->assertDontSee('Footwear');
    }

    public function test_menu_forms_open(): void
    {
        $item = MenuItem::factory()->mega()->create();
        $child = MenuItem::factory()->create(['parent_id' => $item->id]);

        foreach (['/admin/menus', '/admin/menus/create', "/admin/menus/create?parent={$item->id}", "/admin/menus/{$item->id}/edit", "/admin/menus/{$child->id}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
