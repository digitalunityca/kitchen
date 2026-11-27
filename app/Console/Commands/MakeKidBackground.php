<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Homework\KidBackground;
use Illuminate\Console\Command;

/**
 * Turn a picture into a kid's background (1800 × 1170 WebP). Run it where PHP has
 * GD (the Mac), then copy the result into the hub's storage, e.g.
 * docker compose cp out.webp home-hub:/var/www/html/storage/app/private/kid-backgrounds/theo.webp
 */
class MakeKidBackground extends Command
{
    protected $signature = 'hub:make-kid-background {source : the picture (PNG, JPEG or WebP)} {target : the WebP to write}';

    protected $description = 'Make an 1800 × 1170 kid background from a picture (scaled to cover, lightly softened)';

    public function handle(): int
    {
        KidBackground::make((string) $this->argument('source'), (string) $this->argument('target'));
        $this->info('Written: '.$this->argument('target').' ('.round(filesize((string) $this->argument('target')) / 1024).' KB)');

        return self::SUCCESS;
    }
}
