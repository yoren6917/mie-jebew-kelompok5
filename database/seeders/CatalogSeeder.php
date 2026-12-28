<?php

namespace Database\Seeders;

use App\Enums\OrderChannel;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPlatformPrice;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Mie Jebew Signature', 'slug' => 'mie-jebew-signature', 'description' => 'Varian mie jebew andalan dengan racikan chili oil khas Aulia Subkot.', 'sort_order' => 1],
            ['name' => 'Mie Jebew Spesial', 'slug' => 'mie-jebew-spesial', 'description' => 'Kreasi mie jebew dengan topping ekstra dan keju lumer.', 'sort_order' => 2],
            ['name' => 'Dimsum & Pendamping', 'slug' => 'dimsum-pendamping', 'description' => 'Pangsit goreng, siomay, dan pelengkap kriuk teman makan mie.', 'sort_order' => 3],
            ['name' => 'Minuman Segar', 'slug' => 'minuman-segar', 'description' => 'Penawar pedas yang dingin dan menyegarkan.', 'sort_order' => 4],
        ];

        $categoryMap = [];
        foreach ($categories as $cat) {
            $model = Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                $cat + ['is_active' => true]
            );
            $categoryMap[$cat['slug']] = $model->id;
        }

        $products = [
            [
                'category' => 'mie-jebew-signature',
                'name' => 'Mie Jebew Original',
                'slug' => 'mie-jebew-original',
                'description' => 'Mie kenyal berbalut bumbu racikan chili oil khas Aulia Subkot, taburan ayam cincang gurih, pangsit kriuk, dan sawi segar.',
                'base_price' => 15000,
                'image_path' => 'images/menu/mie-jebew-original.jpg',
                'spice_level' => 'Level 1 - 5',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'mie-jebew-signature',
                'name' => 'Mie Jebew Extra Pedas',
                'slug' => 'mie-jebew-extra-pedas',
                'description' => 'Diracik khusus untuk pecinta sensasi pedas maksimal dengan double chili oil, taburan cabai kering sangrai, dan ayam gurih.',
                'base_price' => 17000,
                'image_path' => 'images/menu/mie-jebew-original.jpg',
                'spice_level' => 'Extra Pedas',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'category' => 'mie-jebew-spesial',
                'name' => 'Mie Jebew Komplit Spesial',
                'slug' => 'mie-jebew-komplit-spesial',
                'description' => 'Porsi mantap dengan bakso urat, siomay ayam lembut, pangsit goreng renyah, dan telur rebus setengah matang.',
                'base_price' => 23000,
                'image_path' => 'images/menu/mie-jebew-komplit.jpg',
                'spice_level' => 'Level 1 - 5',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'category' => 'mie-jebew-spesial',
                'name' => 'Mie Jebew Lava Keju',
                'slug' => 'mie-jebew-lava-keju',
                'description' => 'Perpaduan unik pedasnya Mie Jebew dengan siraman saus keju creamy lumer dan potongan chicken katsu renyah.',
                'base_price' => 25000,
                'image_path' => 'images/menu/mie-jebew-keju.jpg',
                'spice_level' => 'Sedang / Pedas',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'category' => 'dimsum-pendamping',
                'name' => 'Pangsit Goreng Chili Oil (Isi 5)',
                'slug' => 'pangsit-goreng-chili-oil',
                'description' => 'Pangsit ayam goreng renyah di luar dan lembut di dalam, disajikan bersama cocolan chili oil khas Subkot.',
                'base_price' => 12000,
                'image_path' => 'images/menu/dimsum-pangsit.jpg',
                'spice_level' => 'Cocolan Pedas',
                'is_featured' => false,
                'sort_order' => 5,
            ],
            [
                'category' => 'dimsum-pendamping',
                'name' => 'Dimsum Siomay Ayam (Isi 4)',
                'slug' => 'dimsum-siomay-ayam',
                'description' => 'Siomay ayam kukus premium dengan topping wortel dan cocolan saus pedas gurih.',
                'base_price' => 14000,
                'image_path' => 'images/menu/dimsum-pangsit.jpg',
                'spice_level' => 'Opsional Pedas',
                'is_featured' => false,
                'sort_order' => 6,
            ],
            [
                'category' => 'minuman-segar',
                'name' => 'Es Teh Lemon Segar',
                'slug' => 'es-teh-lemon-segar',
                'description' => 'Teh racikan wangi dipadu perasan lemon segar dan es batu kristal untuk meredakan sensasi pedas.',
                'base_price' => 7000,
                'image_path' => 'images/menu/es-teh-lemon.jpg',
                'spice_level' => 'Tidak Pedas',
                'is_featured' => false,
                'sort_order' => 7,
            ],
            [
                'category' => 'minuman-segar',
                'name' => 'Es Teh Leci Subkot',
                'slug' => 'es-teh-leci-subkot',
                'description' => 'Kesegaran teh manis dingin dengan sirup dan buah leci utuh.',
                'base_price' => 9000,
                'image_path' => 'images/menu/es-teh-lemon.jpg',
                'spice_level' => 'Tidak Pedas',
                'is_featured' => false,
                'sort_order' => 8,
            ],
        ];

        foreach ($products as $item) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categoryMap[$item['category']],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'base_price' => $item['base_price'],
                    'stock_portions' => $item['stock_portions'] ?? 50,
                    'image_path' => $item['image_path'],
                    'spice_level' => $item['spice_level'],
                    'is_featured' => $item['is_featured'],
                    'is_active' => true,
                    'is_discontinued' => false,
                    'sort_order' => $item['sort_order'],
                ]
            );

            $base = (float) $item['base_price'];
            $platformMarkup = round($base * 1.25 / 500) * 500;

            foreach (OrderChannel::priceableChannels() as $channel) {
                $price = in_array($channel, [OrderChannel::GoFood, OrderChannel::GrabFood, OrderChannel::ShopeeFood], true)
                    ? $platformMarkup
                    : $base;

                ProductPlatformPrice::query()->updateOrCreate(
                    ['product_id' => $product->id, 'channel' => $channel->value],
                    ['price' => $price, 'is_available' => true]
                );
            }
        }
    }
}
