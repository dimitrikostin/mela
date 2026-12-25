<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\ListingImage;
use App\Services\ImageOptimizer;
use Illuminate\Database\Seeder;

/**
 * Демо-фото: рисуем 24 абстрактные картинки в GD, прогоняем через тот же ImageOptimizer,
 * кладём в MEDIA_DISK (локально или в S3/MinIO) и раздаём объявлениям.
 * Файлы общие (demo/...), поэтому при удалении объявления они не удаляются.
 */
class DemoImageSeeder extends Seeder
{
    public function run(ImageOptimizer $optimizer): void
    {
        $disk = ListingImage::disk();
        $pool = [];

        for ($i = 1; $i <= 24; $i++) {
            $tmp = tempnam(sys_get_temp_dir(), 'demo').'.jpg';
            imagejpeg($this->draw($i), $tmp, 90);

            $res = $optimizer->process($tmp, config('media.sizes'), config('media.quality'));
            @unlink($tmp);

            $base = "demo/{$i}";
            $widths = [];
            foreach ($res['variants'] as $key => $v) {
                $widths[$key] = $v['width'];
                $disk->put("{$base}-{$v['width']}.webp", $v['data'], [
                    'visibility' => 'public', 'ContentType' => 'image/webp', 'CacheControl' => config('media.cache_control'),
                ]);
            }
            $pool[] = ['base' => $base, 'variants' => $widths, 'width' => $res['width'], 'height' => $res['height'], 'color' => $res['color']];
            $this->command?->getOutput()->write('.');
        }
        $this->command?->newLine();

        // ~70% объявлений получают 1–4 фото
        Listing::query()->select('id')->inRandomOrder()->limit((int) (Listing::count() * 0.7))->get()
            ->each(function (Listing $l) use ($pool) {
                foreach ((array) array_rand($pool, random_int(1, 4)) as $pos => $idx) {
                    ListingImage::create($pool[$idx] + ['listing_id' => $l->id, 'status' => 'ready', 'position' => $pos]);
                }
            });
    }

    private function draw(int $seed): \GdImage
    {
        mt_srand($seed * 7919);
        $w = 1600;
        $h = 1200;
        $img = imagecreatetruecolor($w, $h);
        $a = [mt_rand(40, 220), mt_rand(40, 220), mt_rand(40, 220)];
        $b = [mt_rand(40, 220), mt_rand(40, 220), mt_rand(40, 220)];

        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $c = imagecolorallocate($img, ...array_map(fn ($x, $z) => (int) ($x + ($z - $x) * $t), $a, $b));
            imageline($img, 0, $y, $w, $y, $c);
        }

        imagealphablending($img, true);
        for ($k = 0; $k < 7; $k++) {
            $c = imagecolorallocatealpha($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255), mt_rand(50, 95));
            $r = mt_rand(150, 600);
            imagefilledellipse($img, mt_rand(0, $w), mt_rand(0, $h), $r, $r, $c);
        }

        return $img;
    }
}
