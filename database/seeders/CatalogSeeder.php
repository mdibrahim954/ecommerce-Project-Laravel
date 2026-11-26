<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Services\ProductVariationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    /** @var array<string, string> */
    private const array COLORS = [
        'Ivory' => '#F5F0E1', 'White' => '#FFFFFF', 'Black' => '#171717', 'Navy' => '#1E2A52', 'Red' => '#C81E2B',
        'Yellow' => '#F2B92F', 'Pink' => '#F2A7B8', 'Green' => '#2F6B4F', 'Blue' => '#5A8FCB', 'Purple' => '#6C3CE9',
        'Lilac' => '#B9A3D6', 'Brown' => '#8A5A3C', 'Camel' => '#BF8F5E', 'Grey' => '#9098A3', 'Teal' => '#2C7A7B',
        'Rust' => '#B4552D', 'Maroon' => '#6E1E2E', 'Mint' => '#A9D6C9', 'Denim' => '#4B6A91', 'Mauve' => '#B48A93',
    ];

    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        $categories = [];
        $tree = [
            ['Women', 'women', 'sidebar', '1768033976371-0e4ef195dfa2', null, false],
            ['Men', 'men', 'sidebar', '1621072156002-e2fccdc0b176', null, false],
            ['Winter', 'winter', 'topbar', '1539533018447-63fcce2678e3', null, false],
            ['Kids', 'kids', 'topbar', '1611003967145-fb3960072424', null, false],
            ['Accessories', 'accessories', 'sidebar', '1594223274512-ad4803739b7c', null, false],
            ['Kurtis', 'kurtis', 'sidebar', '1769063382706-8156b3b33eac', 'women', true],
            ['Salwar sets', 'salwar-sets', 'sidebar', '1759840278381-bf7d5e332050', 'women', true],
            ['Sarees', 'sarees', 'sidebar', '1610189013429-a703f4b245cf', 'women', true],
            ['Tops and dresses', 'tops-dresses', 'sidebar', '1651047566242-1f93897b907a', 'women', false],
            ['T-shirts', 'mens-t-shirts', 'sidebar', '1622445275463-afa2ab738c34', 'men', true],
            ['Shirts', 'mens-shirts', 'sidebar', '1624835567150-0c530a20d8cc', 'men', true],
            ['Suits and blazers', 'suits-blazers', 'sidebar', '1630173250799-2813d34ed14b', 'men', false],
            ['Sweaters', 'sweaters', 'topbar', '1622925492162-98c3760a7080', 'winter', true],
            ['Jackets and coats', 'jackets-coats', 'topbar', '1591047139829-d91aecb6caea', 'winter', true],
            ['Hoodies', 'hoodies', 'topbar', '1617171594207-430a01a9da3f', 'winter', false],
            ['Girls', 'girls', 'topbar', '1578897367107-2828e351c8a8', 'kids', true],
            ['Boys', 'boys', 'topbar', '1724940765488-2c155065db75', 'kids', false],
            ['Bags', 'bags', 'sidebar', '1560891958-68bb1fe7fb78', 'accessories', true],
            ['Wallets', 'wallets', 'sidebar', '1627123424574-724758594e93', 'accessories', false],
            ['Shoes', 'shoes', 'sidebar', '1525966222134-fcfa99b8ae77', 'accessories', true],
        ];

        foreach ($tree as $order => [$name, $slug, $layout, $image, $parent, $isFeatured]) {
            $categories[$slug] = Category::query()->create([
                'parent_id' => $parent ? $categories[$parent]->id : null,
                'name' => $name,
                'slug' => $slug,
                'layout' => $layout,
                'image' => $this->photo($image),
                'is_featured' => $isFeatured,
                'is_active' => true,
                'show_in_menu' => true,
                'sort_order' => $order,
            ]);
        }

        foreach ($this->products() as $index => [$category, $name, $price, $salePrice, $colors, $isNew, $images, $fabric, $blurb]) {
            $this->createProduct($categories[$category], $index, $name, $price, $salePrice, $colors, $isNew, $images, $fabric, $blurb);
        }
    }

    /**
     * @param  list<string>  $colors
     * @param  list<string>  $images
     */
    private function createProduct(Category $category, int $index, string $name, int $price, ?int $salePrice, array $colors, bool $isNew, array $images, string $fabric, string $blurb): void
    {
        $sku = 'NS'.(1001 + $index);
        $sizes = match ($category->slug) {
            'sarees', 'bags', 'wallets' => ['One size'],
            'shoes' => ['38', '39', '40', '41', '42'],
            'girls', 'boys' => ['2-3Y', '4-5Y', '6-7Y', '8-9Y'],
            default => ['S', 'M', 'L', 'XL', 'XXL'],
        };
        $isApparel = count($sizes) === 5 && $category->slug !== 'shoes';

        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Product::uniqueSlug($name),
            'sku' => $sku,
            'short_description' => $blurb,
            'description' => $blurb."\n\nCut for a relaxed, easy fit and finished by hand in our own workshop. Style it with pieces you already own, from weekday basics to festive layers.",
            'fabric' => $fabric,
            'care' => in_array($category->slug, ['bags', 'wallets', 'shoes'], true)
                ? "Wipe with a soft dry cloth\nKeep away from direct sunlight\nStore in the dust bag"
                : "Wash inside out in cold water\nDo not bleach\nDo not tumble dry\nIron at low heat",
            'size_chart' => $isApparel ? [
                ['Size', 'S', 'M', 'L', 'XL', 'XXL'],
                ['Shoulder', '14.5', '15', '15.5', '16', '16.5'],
                ['Chest (half)', '19', '20', '21', '22', '23'],
                ['Body length', '26', '27', '28', '29', '30'],
                ['Sleeve length', '22', '22.5', '23', '23.5', '24'],
            ] : null,
            'price' => $price,
            'sale_price' => $salePrice,
            'is_active' => true,
            'is_featured' => $index % 5 === 0,
            'is_new' => $isNew,
        ]);

        $product->forceFill(['created_at' => now()->subDays(60 - $index)])->saveQuietly();

        foreach ($images as $order => $image) {
            $product->images()->create(['path' => $this->photo($image), 'sort_order' => $order]);
        }

        $isVariable = count($sizes) * count($colors) > 1;
        $variants = [];

        foreach ($colors as $colorIndex => $color) {
            foreach ($sizes as $sizeIndex => $size) {
                $variants[] = [
                    'key' => "v{$colorIndex}-{$sizeIndex}",
                    'options' => ['size' => $size === 'One size' ? '' : $size, 'color' => $color],
                    'sku' => $sku.'-'.Str::upper(Str::substr(Str::slug($color), 0, 3)).'-'.Str::upper(Str::slug($size)),
                    'stock' => ($index * 7 + $sizeIndex * 5 + $colorIndex * 3) % 11 === 0 ? 0 : 6 + ($index * 3 + $sizeIndex * 4) % 25,
                ];
            }
        }

        $product->update(['type' => $isVariable ? 'variable' : 'simple']);
        app(ProductVariationService::class)->save($product, array_values(array_filter([
            $sizes === ['One size'] ? null : ['key' => 'size', 'id' => $this->attribute('Size', 'button')->id, 'values' => $sizes, 'is_variation' => true],
            ['key' => 'color', 'id' => $this->attribute('Color', 'color')->id, 'values' => $colors, 'is_variation' => true],
        ])), $variants, ['stock' => $variants[0]['stock']]);

        foreach ($colors as $color) {
            $this->attribute('Color', 'color')->valueNamed($color)->update(['color_hex' => self::COLORS[$color]]);
        }
    }

    private function attribute(string $name, string $type): ProductAttribute
    {
        return ProductAttribute::query()->firstOrCreate(['product_id' => null, 'slug' => Str::slug($name)], ['name' => $name, 'type' => $type, 'sort_order' => $type === 'color' ? 2 : 1]);
    }

    private function photo(string $id): string
    {
        return "https://images.unsplash.com/photo-{$id}";
    }

    /** @return list<array{string, string, int, ?int, list<string>, bool, list<string>, string, string}> */
    private function products(): array
    {
        return [
            ['kurtis', 'Marigold Tiered Kurti', 2490, 1490, ['Yellow'], false, ['1760287363878-1a09af715b80', '1760287363699-a08d553fb8a9', '1760287363750-1c888c75578f'], 'Viscose', 'A tiered kurti in warm marigold with an embroidered neckline.'],
            ['kurtis', 'Ivory Floral Kurta', 1890, null, ['Ivory'], true, ['1745313452052-0e4e341f326c', '1604436607823-d721dfe2df46', '1769063382706-8156b3b33eac'], 'Cotton voile', 'Block-printed flowers on soft ivory cotton, with a straight easy cut.'],
            ['kurtis', 'Sky Chikan Kurta', 2190, 1533, ['Blue', 'Ivory'], true, ['1604436607823-d721dfe2df46', '1745313452052-0e4e341f326c'], 'Cotton', 'Light cotton kurta with tonal chikan embroidery from collar to hem.'],
            ['kurtis', 'Coral Garden Kurta', 1790, null, ['Teal', 'Rust'], true, ['1769063382706-8156b3b33eac', '1767785829347-cc13bd969514'], 'Linen blend', 'Oversized coral and leaf print on a breathable linen blend.'],
            ['kurtis', 'Indigo Paisley Kurti', 2290, 1603, ['Navy'], false, ['1760287364219-160c234ded00', '1760287363699-a08d553fb8a9'], 'Cotton satin', 'Deep indigo paisley with a button placket and full sleeves.'],
            ['kurtis', 'Slate Button-down Kurti', 1690, 1290, ['Grey'], false, ['1760287363750-1c888c75578f', '1760287364219-160c234ded00'], 'Cotton', 'A plain slate kurti with a flared skirt and fabric buttons.'],
            ['kurtis', 'Ruby Embroidered Tunic', 2650, null, ['Red'], true, ['1790601118775-41de130c5f95', '1759840278478-826c0d0f110e'], 'Georgette', 'Bright ruby tunic with fine thread embroidery along the yoke.'],
            ['salwar-sets', 'Rose Printed Co-ord', 3490, null, ['Pink'], true, ['1768033976371-0e4ef195dfa2', '1745313452052-0e4e341f326c'], 'Viscose', 'A matching top and trouser in rose print, made for long days out.'],
            ['salwar-sets', 'Scarlet Festive Kurta', 3890, 2723, ['Red'], true, ['1759840278478-826c0d0f110e', '1759840278381-bf7d5e332050', '1759840278471-462cf3fcebd3'], 'Silk blend', 'A three-piece in scarlet with a printed floral scarf.'],
            ['salwar-sets', 'Forest Print Salwar Set', 3290, null, ['Green'], false, ['1767785829347-cc13bd969514', '1597983073750-16f5ded1321f'], 'Lawn cotton', 'Dense botanical print on lawn cotton, with straight trousers.'],
            ['salwar-sets', 'Emerald Two-piece', 2990, 2093, ['Green', 'Maroon'], false, ['1597983073750-16f5ded1321f', '1708534246055-d7b149acb731'], 'Cotton', 'Emerald kameez with a contrast hem and a light dupatta.'],
            ['salwar-sets', 'Wine Velvet Set', 4290, null, ['Maroon'], true, ['1708534246055-d7b149acb731', '1759840278862-ef629e9b0f64'], 'Velvet', 'Wine velvet kameez with gold thread work for winter weddings.'],
            ['sarees', 'Royal Blue Katan Saree', 6490, 5192, ['Blue'], true, ['1610189013429-a703f4b245cf', '1609748513078-9ff6232781c5'], 'Katan silk', 'Royal blue katan with a wide gold border and contrast blouse piece.'],
            ['sarees', 'Midnight Jamdani Saree', 7890, null, ['Black'], true, ['1610030469839-f909584b43f1', '1646979200020-941e1deb2670'], 'Cotton jamdani', 'Handwoven jamdani in midnight black with rose and gold motifs.'],
            ['sarees', 'Leaf Green Silk Saree', 5990, 4193, ['Green', 'Rust'], false, ['1708182564325-fb1d3a3864d3', '1770838447151-05a876cdee3d'], 'Half silk', 'Leaf green half silk with a burnt orange border.'],
            ['tops-dresses', 'White Off-shoulder Dress', 2790, null, ['White'], true, ['1651047566242-1f93897b907a', '1572491548306-f8c78240284f'], 'Cotton poplin', 'Soft white poplin with gathered sleeves and an easy waist.'],
            ['tops-dresses', 'Charcoal Tailored Blazer', 4490, 3143, ['Grey'], true, ['1604904612715-47bf9d9bc670', '1616065297556-f05bc00c9a3e'], 'Wool blend', 'Single-breasted charcoal blazer with a nipped waist.'],
            ['mens-t-shirts', 'Essential White Tee', 690, null, ['White', 'Black'], false, ['1622445275463-afa2ab738c34', '1553859943-a02c5418b798'], '180 GSM cotton', 'A heavyweight white tee that keeps its shape wash after wash.'],
            ['mens-t-shirts', 'Signal Red Tee', 690, 483, ['Red'], false, ['1624373607006-348f61ea2d76', '1605949405965-d49ada3f9189'], '180 GSM cotton', 'Regular-fit crew neck in a clear signal red.'],
            ['mens-t-shirts', 'Sunflower Tee', 690, null, ['Yellow'], true, ['1605949405965-d49ada3f9189', '1622445275463-afa2ab738c34'], '180 GSM cotton', 'Warm sunflower yellow in soft combed cotton.'],
            ['mens-t-shirts', 'Trident Graphic Tee', 890, 623, ['Black'], true, ['1554140727-f6bc789245d5', '1553859943-a02c5418b798'], 'Cotton jersey', 'Black crew neck with a small chest graphic.'],
            ['mens-shirts', 'Crisp White Shirt', 1690, null, ['White'], true, ['1621072156002-e2fccdc0b176', '1552252059-9d77e4059ad1'], 'Giza cotton', 'A white shirt with a sharp collar that works with or without a tie.'],
            ['mens-shirts', 'Sky Blue Formal Shirt', 1790, 1253, ['Blue', 'White'], true, ['1620012253295-c15cc3e65df4', '1624835567150-0c530a20d8cc'], 'Oxford cotton', 'Easy-iron oxford in sky blue with a slim fit.'],
            ['mens-shirts', 'Lilac Office Shirt', 1890, null, ['Lilac'], false, ['1598032895455-526c9e347a87', '1624835567150-0c530a20d8cc'], 'Twill cotton', 'Pale lilac twill with double cuffs.'],
            ['suits-blazers', 'Stone Grey Suit Jacket', 5990, 4193, ['Grey'], true, ['1630173250799-2813d34ed14b', '1552252059-9d77e4059ad1'], 'Poly viscose', 'A two-button jacket in stone grey with a soft shoulder.'],
            ['sweaters', 'Lilac Cable Sweater', 1995, null, ['Lilac'], true, ['1687275164205-732738f0c7bc', '1622925492162-98c3760a7080'], 'Acrylic wool', 'Chunky cable knit in lilac with ribbed cuffs.'],
            ['sweaters', 'Mauve Mohair Pullover', 2195, 1537, ['Mauve', 'Ivory'], true, ['1622925492162-98c3760a7080', '1687275164205-732738f0c7bc'], 'Mohair blend', 'Soft brushed pullover with a relaxed shoulder.'],
            ['sweaters', 'Ivory Rib Knit', 1795, null, ['Ivory'], true, ['1587999882859-34b3f313df77', '1687275161342-8699c61e4364'], 'Cotton knit', 'A light ivory rib for layering under coats.'],
            ['sweaters', 'Cinnamon Turtleneck', 1895, 1326, ['Rust'], false, ['1673199911035-ec5153074fb2', '1674847059583-3c475bd75246'], 'Acrylic wool', 'Thick cinnamon turtleneck with a wide rib.'],
            ['sweaters', 'Pine Wool Sweater', 1995, null, ['Green'], false, ['1580331451062-99ff652288d7', '1629580626780-7fe7fb0523e9'], 'Wool blend', 'Pine green crew neck with a slouchy fit.'],
            ['jackets-coats', 'Camel Wrap Coat', 5490, 3843, ['Camel'], true, ['1539533113208-f6df8cc8b543', '1539533018447-63fcce2678e3', '1584574967307-36f3720d006f'], 'Wool blend', 'A knee-length wrap coat with a tie belt and patch pockets.'],
            ['jackets-coats', 'Rust Suede Jacket', 4890, null, ['Rust'], true, ['1617114919297-3c8ddb01f599', '1620228922597-cca58f177310'], 'Faux suede', 'Trucker-style jacket in rust suede with a warm lining.'],
            ['jackets-coats', 'Terracotta Bomber', 3290, 2303, ['Rust', 'Navy'], true, ['1591047139829-d91aecb6caea', '1624548140129-74786c5f1279'], 'Nylon', 'Lightweight bomber with ribbed collar and cuffs.'],
            ['jackets-coats', 'Navy Zip Jacket', 2990, null, ['Navy'], false, ['1624548140129-74786c5f1279', '1629353689974-af4d5c70440f'], 'Polyester', 'A simple navy zip jacket for cool evenings.'],
            ['jackets-coats', 'Washed Denim Jacket', 2790, 1953, ['Denim'], true, ['1587155471946-9e8d4d1132fa', '1546961342-ea5f71b193f3', '1577660002965-04865592fc60'], 'Cotton denim', 'Mid-wash denim with a cropped body and chest pockets.'],
            ['hoodies', 'Mint Pullover Hoodie', 1690, 1183, ['Mint'], true, ['1617171594207-430a01a9da3f', '1615397587950-3cbb55f95b77'], 'Fleece', 'Brushed fleece hoodie in mint with a front pocket.'],
            ['hoodies', 'Taupe Oversized Hoodie', 1790, null, ['Mauve', 'Grey'], true, ['1611817757591-c3f345024273', '1632073143817-8cd5b2165e20'], 'Fleece', 'A heavy oversized hoodie with dropped shoulders.'],
            ['hoodies', 'White Street Hoodie', 1690, null, ['White'], false, ['1615397587950-3cbb55f95b77', '1564557287817-3785e38ec1f5'], 'French terry', 'Clean white hoodie with a boxy street fit.'],
            ['girls', 'Red Tiered Frock', 1490, 1043, ['Red'], true, ['1578897366846-358bb1c2412a', '1578897367107-2828e351c8a8'], 'Cotton', 'A twirly tiered frock in festive red.'],
            ['girls', 'Sunny Button Dress', 1190, null, ['Yellow'], true, ['1611003967145-fb3960072424', '1759313560250-3bb4bc1d10bc'], 'Cotton', 'Sunny yellow dress with front buttons and pockets.'],
            ['girls', 'Starry Night Dress', 1390, null, ['Navy'], true, ['1759313560250-3bb4bc1d10bc', '1611003967145-fb3960072424'], 'Tulle', 'Navy tulle dress scattered with little stars.'],
            ['girls', 'Pink Padded Jacket', 1890, 1323, ['Pink'], true, ['1513589669142-c71a6de1ed20', '1759313560250-3bb4bc1d10bc'], 'Polyester', 'Warm padded jacket with a fleece collar.'],
            ['boys', 'Crimson Panjabi Set', 1690, null, ['Red'], true, ['1724940765488-2c155065db75', '1725147874938-7904e3362841'], 'Cotton silk', 'Embroidered panjabi with white pajama for festive days.'],
            ['boys', 'Little Gentleman Vest Set', 1990, 1393, ['Navy'], true, ['1725147874938-7904e3362841', '1695336555985-6abf3c053ec2'], 'Poly viscose', 'Vest, shirt and trousers with a clip-on tie.'],
            ['bags', 'Cobalt Structured Handbag', 3290, 2303, ['Navy'], true, ['1560891958-68bb1fe7fb78', '1594223274512-ad4803739b7c'], 'Full-grain leather', 'A structured top-handle bag in deep cobalt.'],
            ['bags', 'Teal Flap Satchel', 2990, null, ['Teal'], true, ['1594223274512-ad4803739b7c', '1713425885188-f1daa057691f'], 'Full-grain leather', 'Compact flap satchel with a gold turn lock.'],
            ['bags', 'Chestnut Leather Tote', 3890, null, ['Brown'], false, ['1624687943971-e86af76d57de', '1571254165288-99dd71f0e352'], 'Full-grain leather', 'An everyday tote that fits a laptop and softens with age.'],
            ['wallets', 'Bifold Leather Wallet', 1290, 903, ['Brown'], true, ['1627123424574-724758594e93', '1614330315526-166f2d71e544'], 'Full-grain leather', 'Slim bifold with six card slots and a coin pocket.'],
            ['shoes', 'Maroon Canvas Sneakers', 1890, null, ['Maroon'], true, ['1525966222134-fcfa99b8ae77', '1560769629-975ec94e6a86'], 'Canvas and rubber', 'Low-top canvas sneakers on a grippy waffle sole.'],
            ['shoes', 'Sprint Runner', 2990, 2093, ['White'], true, ['1560769629-975ec94e6a86', '1525966222134-fcfa99b8ae77'], 'Mesh', 'Light mesh runners with a cushioned sole.'],
        ];
    }
}
