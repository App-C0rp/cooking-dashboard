<?php

namespace Modules\Core\Console;

use Illuminate\Console\Command;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\FileRemover\DefaultFileRemover;

class RemoveUnUsedMedia extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'media:remove-unused';

    /**
     * The console command description.
     */
    protected $description = 'Remove un used media files from the media library.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Media::query()
            ->whereIn('collection_name', [config('model-media-library.collection_name'), 'trashed'])
            ->where('created_at', '<', now()->subMinutes(config('model-media-library.un_used_file_life_time_minutes')))
            ->chunk(100, function ($mediaFiles) {
                foreach ($mediaFiles as $mediaFile) {
                    app(DefaultFileRemover::class)->removeAllFiles($mediaFile);
                }

                Media::query()->whereIn('id', $mediaFiles->pluck('id')->toArray())->delete();
            });

        return self::SUCCESS;
    }
}
