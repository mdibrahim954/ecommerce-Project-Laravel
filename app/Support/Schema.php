<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/** Builds schema.org structured data for search engines. */
class Schema
{
    /** @param array<string, mixed> $data */
    public static function script(array $data): HtmlString
    {
        $json = json_encode(
            ['@context' => 'https://schema.org', ...$data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR,
        );

        return new HtmlString('<script type="application/ld+json">'.$json.'</script>');
    }

    /** @return array<string, mixed> */
    public static function store(): array
    {
        return [
            '@graph' => [
                array_filter([
                    '@type' => 'OnlineStore',
                    '@id' => route('home').'#store',
                    'name' => setting('store_name'),
                    'url' => route('home'),
                    'logo' => asset('images/icon-512.png'),
                    'description' => setting('meta_description') ?: setting('tagline'),
                    'email' => setting('email'),
                    'telephone' => setting('phone'),
                    'address' => setting('address') ? ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressCountry' => 'BD'] : null,
                    'sameAs' => array_values(array_filter(array_map(setting(...), ['facebook', 'instagram', 'youtube', 'tiktok']))),
                ]),
                [
                    '@type' => 'WebSite',
                    '@id' => route('home').'#website',
                    'name' => setting('store_name'),
                    'url' => route('home'),
                    'publisher' => ['@id' => route('home').'#store'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search').'?q={search_term_string}'],
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, string|null>  $trail  label => URL, the current page last with null
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $trail): array
    {
        $position = 0;

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect(['Home' => route('home'), ...$trail])
                ->map(function (?string $url, string $label) use (&$position): array {
                    return array_filter(['@type' => 'ListItem', 'position' => ++$position, 'name' => $label, 'item' => $url]);
                })
                ->values()
                ->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function product(Product $product, float $rating): array
    {
        $reviews = $product->approvedReviews;

        return array_filter([
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->meta_description ?: $product->short_description ?: $product->name,
            'sku' => $product->sku,
            'url' => route('product.show', $product),
            'image' => $product->images->map->url(1200)->values()->all() ?: [asset('images/placeholder.svg')],
            'category' => $product->category->name,
            'material' => $product->fabric,
            'color' => $product->productAttributes->where('type', 'color')->map(fn ($attribute): string => $product->valuesOf($attribute)->pluck('name')->implode(', '))->first(),
            'brand' => ['@type' => 'Brand', 'name' => setting('store_name')],
            'offers' => array_filter([
                '@type' => $product->hasPriceRange() ? 'AggregateOffer' : 'Offer',
                'url' => route('product.show', $product),
                'price' => $product->hasPriceRange() ? null : $product->currentPrice(),
                'lowPrice' => $product->hasPriceRange() ? $product->min_price : null,
                'highPrice' => $product->hasPriceRange() ? $product->max_price : null,
                'offerCount' => $product->hasPriceRange() ? $product->variants->where('is_active', true)->count() : null,
                'priceCurrency' => 'BDT',
                'itemCondition' => 'https://schema.org/NewCondition',
                'availability' => 'https://schema.org/'.($product->isInStock() ? 'InStock' : 'OutOfStock'),
                'seller' => $product->vendor ? ['@type' => 'Organization', 'name' => $product->vendor->name, 'url' => route('store.show', $product->vendor)] : ['@id' => route('home').'#store'],
            ]),
            'aggregateRating' => $reviews->isEmpty() ? null : ['@type' => 'AggregateRating', 'ratingValue' => $rating, 'reviewCount' => $reviews->count()],
            'review' => $reviews->sortByDesc('id')->take(5)->map(fn (Review $review): array => [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $review->user->name],
                'datePublished' => $review->created_at->toDateString(),
                'reviewBody' => $review->body,
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating, 'bestRating' => 5],
            ])->values()->all(),
        ]);
    }

    /**
     * @param  Collection<int, Product>  $products
     * @return array<string, mixed>
     */
    public static function collection(string $name, string $url, Collection $products): array
    {
        return [
            '@type' => 'CollectionPage',
            'name' => $name,
            'url' => $url,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->count(),
                'itemListElement' => $products->values()->map(fn (Product $product, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $product->name,
                    'url' => route('product.show', $product),
                ])->all(),
            ],
        ];
    }
}
