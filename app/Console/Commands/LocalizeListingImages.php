<?php

namespace App\Console\Commands;

use App\Models\ListingImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LocalizeListingImages extends Command
{
    protected $signature = 'listings:localize-images
        {--dry-run : Report what would change without downloading anything}
        {--limit=0 : Only process this many images (0 = all)}';

    protected $description = 'Download externally-hotlinked listing images into local public storage and repoint the DB path.';

    // Detected type of the downloaded bytes => extension it is saved with.
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'image/gif' => 'gif', 'image/avif' => 'avif',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = (int) $this->option('limit');

        $query = ListingImage::query()
            ->where(fn ($q) => $q->where('path', 'like', 'http://%')->orWhere('path', 'like', 'https://%'))
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $images = $query->get();

        if ($images->isEmpty()) {
            $this->info('No externally-hosted listing images found — nothing to localize.');
            return self::SUCCESS;
        }

        $this->info(($dryRun ? '[DRY RUN] ' : '') . "Found {$images->count()} external image(s) to localize.");

        $ok = 0;
        $failed = 0;

        foreach ($images as $image) {
            $url = $image->path;

            if ($dryRun) {
                $this->line("  would download #{$image->id}: {$url}");
                continue;
            }

            try {
                $response = Http::timeout(20)
                    ->withHeaders(['User-Agent' => 'HelloAlibaug/1.0 (+https://helloalibaug.com)'])
                    ->retry(2, 500)
                    ->get($url);

                if (! $response->successful()) {
                    $this->warn("  ✗ #{$image->id} HTTP {$response->status()} — {$url}");
                    $failed++;
                    continue;
                }

                // Trust the bytes, not the URL or Content-Type: only save real images.
                $body = $response->body();
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body) ?: '';
                if (! isset(self::IMAGE_MIMES[$mime])) {
                    $this->warn("  ✗ #{$image->id} not an image ({$mime}) — {$url}");
                    $failed++;
                    continue;
                }

                $ext = self::IMAGE_MIMES[$mime];
                $dir = 'listings/' . $image->listing_id;
                $filename = $dir . '/' . Str::random(20) . '.' . $ext;

                Storage::disk('public')->put($filename, $body);

                $image->update(['path' => $filename]);
                $this->line("  ✓ #{$image->id} → storage/{$filename}");
                $ok++;
            } catch (\Throwable $e) {
                $this->warn("  ✗ #{$image->id} {$e->getMessage()} — {$url}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info("Done. Localized: {$ok}, failed: {$failed}.");

        if ($ok > 0) {
            $this->call('cache:forget', ['key' => 'map.markers.approved']);
        }

        return $failed > 0 && $ok === 0 ? self::FAILURE : self::SUCCESS;
    }
}
