<?php

declare(strict_types=1);

namespace Modules\Recipe\Console;

use Illuminate\Console\Command;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Tag;
use Modules\Recipe\Rules\Slug;

/**
 * Run once after the slug migrations: gives existing tags and meals a slug. A tag still holding spatie's old json
 * (`{"ar": "lyna", "en": "lina"}`) gets its English slug, else its Arabic one; a meal without a slug gets one from its
 * name. Safe to run again: valid slugs are left alone.
 */
class FillSlugsCommand extends Command
{
    protected $signature = 'recipe:fill-slugs';

    protected $description = 'Give existing tags and meals a slug (after the slug migrations)';

    public function handle(): int
    {
        $tags = Tag::query()
            ->get()
            ->reject(fn (Tag $tag): bool => preg_match(Slug::PATTERN, (string) $tag->slug) === 1)
            ->each(function (Tag $tag): void {
                $oldSlugs = (array) json_decode((string) $tag->slug, associative: true);
                $tag->slug = $tag->freeSlugFrom(Tag::firstSlugOf($oldSlugs) ?? $tag->slugFromName());
                $tag->save();
            });

        $meals = Meal::query()
            ->whereNull('slug')
            ->get()
            ->each(function (Meal $meal): void {
                $meal->slug = $meal->freeSlugFrom($meal->slugFromName());
                $meal->save();
            });

        $this->components->info("Tags given a slug: {$tags->count()}. Meals given a slug: {$meals->count()}.");

        return self::SUCCESS;
    }
}
