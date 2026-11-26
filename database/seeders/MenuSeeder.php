<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /** Build a starting header menu from the demo categories; never touches an existing menu. */
    public function run(): void
    {
        if (MenuItem::query()->exists()) {
            return;
        }

        $this->add(null, 'New in', url: '/new-in');
        $this->add(null, 'Winter sale', url: '/sale', extra: ['badge' => 'Up to 40%', 'text_color' => 'sale']);

        $women = $this->add(null, 'Women', 'women', extra: ['layout' => 'mega']);

        if ($women) {
            $ethnic = $this->add($women, 'Ethnic wear', extra: ['type' => 'heading']);
            $this->add($ethnic, 'Kurtis', 'kurtis');
            $this->add($ethnic, 'Salwar sets', 'salwar-sets');
            $this->add($ethnic, 'Sarees', 'sarees');
            $western = $this->add($women, 'Western wear', extra: ['type' => 'heading']);
            $this->add($western, 'Tops and dresses', 'tops-dresses');
            $this->add($western, 'Sweaters', 'sweaters');
            $this->add($western, 'Jackets and coats', 'jackets-coats');
            $finish = $this->add($women, 'Finish the look', extra: ['type' => 'heading']);
            $this->add($finish, 'Bags', 'bags');
            $this->add($finish, 'Shoes', 'shoes');
            $this->add($women, 'Festive sets', 'salwar-sets', extra: ['image' => 'https://images.unsplash.com/photo-1759840278381-bf7d5e332050']);
        }

        foreach (['men', 'winter', 'kids', 'accessories'] as $slug) {
            $category = Category::query()->with('children')->firstWhere('slug', $slug);

            if ($category === null) {
                continue;
            }

            $item = $this->add(null, $category->name, $slug);

            foreach ($category->children as $child) {
                $this->add($item, $child->name, $child->slug);
            }
        }
    }

    /** @param array<string, mixed> $extra */
    private function add(?MenuItem $parent, string $label, ?string $categorySlug = null, ?string $url = null, array $extra = []): ?MenuItem
    {
        $categoryId = $categorySlug ? Category::query()->where('slug', $categorySlug)->value('id') : null;

        if ($categorySlug && $categoryId === null) {
            return null;
        }

        return MenuItem::query()->create([
            'parent_id' => $parent?->id,
            'label' => $label,
            'type' => $categoryId ? 'category' : 'custom',
            'category_id' => $categoryId,
            'url' => $url,
            'sort_order' => MenuItem::query()->where('parent_id', $parent?->id)->count() + 1,
            ...$extra,
        ]);
    }
}
