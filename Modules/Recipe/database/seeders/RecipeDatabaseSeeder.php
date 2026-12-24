<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Modules\Recipe\Models\Tag;

/**
 * The base meals, dish types and tags from the Ramadan screens. Running it again adds only what is missing, matched
 * on the Arabic name. Meals and dish types get no image: the admin adds one in the dashboard.
 */
class RecipeDatabaseSeeder extends Seeder
{
    /**
     * @var array<int, array{name: array{ar: string, en: string}, slug: string}>
     */
    private const array MEALS = [
        ['name' => ['ar' => 'سحور', 'en' => 'Suhoor'], 'slug' => 'suhoor'],
        ['name' => ['ar' => 'فطار', 'en' => 'Iftar'], 'slug' => 'iftar'],
        ['name' => ['ar' => 'غداء', 'en' => 'Lunch'], 'slug' => 'lunch'],
        ['name' => ['ar' => 'عشاء', 'en' => 'Dinner'], 'slug' => 'dinner'],
    ];

    /**
     * @var array<int, array{name: array{ar: string, en: string}}>
     */
    private const array DISH_TYPES = [
        ['name' => ['ar' => 'مقبلات', 'en' => 'Appetizers']],
        ['name' => ['ar' => 'شوربة', 'en' => 'Soup']],
        ['name' => ['ar' => 'سلطة', 'en' => 'Salad']],
        ['name' => ['ar' => 'طبق رئيسي', 'en' => 'Main dish']],
        ['name' => ['ar' => 'حلو', 'en' => 'Dessert']],
        ['name' => ['ar' => 'مشروب', 'en' => 'Drink']],
    ];

    /**
     * @var array<int, array{name: array{ar: string, en: string}, slug: string}>
     */
    private const array TAGS = [
        ['name' => ['ar' => 'شيف لينا', 'en' => 'Chef Lina'], 'slug' => 'lina'],
        ['name' => ['ar' => 'وجبات سريعة', 'en' => 'Quick meals'], 'slug' => 'quick-meals'],
        ['name' => ['ar' => 'مميز', 'en' => 'Special'], 'slug' => 'special'],
    ];

    public function run(): void
    {
        $this->seedNames(Meal::class, self::MEALS);
        $this->seedNames(DishType::class, self::DISH_TYPES);
        $this->seedNames(Tag::class, self::TAGS);
    }

    /**
     * Creates each row that has no record with its Arabic name yet; existing records are left as they are.
     *
     * @param  class-string<Model>  $model
     * @param  array<int, array{name: array{ar: string, en: string}, slug?: string}>  $rows
     */
    private function seedNames(string $model, array $rows): void
    {
        foreach ($rows as $row) {
            $model::query()->firstOrCreate(['name->ar' => $row['name']['ar']], $row);
        }
    }
}
