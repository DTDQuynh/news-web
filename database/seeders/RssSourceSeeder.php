<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\RssSource;

class RssSourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $thoiSuId = Category::where('slug', 'thoi-su')->value('id') ?? 1;
        $congNgheId = Category::where('slug', 'cong-nghe')->value('id') ?? 1;

        RssSource::updateOrCreate(
            ['slug' => 'vnexpress-thoi-su'],
            [
                'name' => 'VnExpress Thời sự',
                'url' => 'https://vnexpress.net/rss/thoi-su.rss',
                'category_id' => $thoiSuId,
                'publish_mode' => 'auto',
                'is_active' => true,
            ]
        );

        RssSource::updateOrCreate(
            ['slug' => 'vnexpress-so-hoa'],
            [
                'name' => 'VnExpress Số hóa',
                'url' => 'https://vnexpress.net/rss/so-hoa.rss',
                'category_id' => $congNgheId,
                'publish_mode' => 'auto',
                'is_active' => true,
            ]
        );
    }
    
}
