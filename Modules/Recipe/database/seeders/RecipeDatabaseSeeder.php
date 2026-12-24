<?php

declare(strict_types=1);

namespace Modules\Recipe\Database\Seeders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Modules\Recipe\Models\DishType;
use Modules\Recipe\Models\Meal;
use Spatie\Tags\Tag;

/**
 * The base meals, dish types and tags from the Ramadan screens. Running it again adds only what is missing, matched
 * on the Arabic name. Meals and dish types get no image: the admin adds one in the dashboard.
 */
class RecipeDatabaseSeeder extends Seeder
{
    /**
     * @var array<int, array{ar: string, en: string}>
     */
    private const array MEALS = [
        ['ar' => 'سحور', 'en' => 'Suhoor'],
        ['ar' => 'فطار', 'en' => 'Iftar'],
        ['ar' => 'غداء', 'en' => 'Lunch'],
        ['ar' => 'عشاء', 'en' => 'Dinner'],
    ];

    /**
     * @var array<int, array{ar: string, en: string}>
     */
    private const array DISH_TYPES = [
        ['ar' => 'مقبلات', 'en' => 'Appetizers'],
        ['ar' => 'شوربة', 'en' => 'Soup'],
        ['ar' => 'سلطة', 'en' => 'Salad'],
        ['ar' => 'طبق رئيسي', 'en' => 'Main dish'],
        ['ar' => 'حلو', 'en' => 'Dessert'],
        ['ar' => 'مشروب', 'en' => 'Drink'],
    ];

    /**
     * @var array<int, array{ar: string, en: string}>
     */
    private const array TAGS = [
        ['ar' => 'شيف لينا', 'en' => 'Chef Lina'],
        ['ar' => 'وجبات سريعة', 'en' => 'Quick meals'],
        ['ar' => 'مميز', 'en' => 'Special'],
    ];

    public function run(): void
    {
        $this->seedNames(Meal::class, self::MEALS);
        $this->seedNames(DishType::class, self::DISH_TYPES);
        $this->seedNames(Tag::class, self::TAGS);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  array<int, array{ar: string, en: string}>  $names
     */
    private function seedNames(string $model, array $names): void
    {
        foreach ($names as $name) {
            $model::query()->firstOrCreate(['name->ar' => $name['ar']], ['name' => $name]);
        }
    }
}
