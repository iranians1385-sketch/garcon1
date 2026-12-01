<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuCategory extends Model
{
    use HasFactory;

    public $timestamps = false;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<string>|bool
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'translations' => 'object',
    ];


    /**
     * Override the name attribute
     *
     * @param $value
     * @return mixed
     */
    public function getNameAttribute($value)
    {
        if (!empty($_COOKIE['Quick_user_lang_code'])
            && !empty($this->translations->{$_COOKIE['Quick_user_lang_code']}->title)) {
            return $this->translations->{$_COOKIE['Quick_user_lang_code']}->title;
        } else {
            return $value;
        }
    }

    /**
     * Relationships
     */
    public function parentCategory()
    {
        return $this->belongsTo(MenuCategory::class, 'parent');
    }

    public function subcategories()
    {
        return $this->hasMany(MenuCategory::class, 'parent')
            ->with('menus')
            ->orderBy('position');
    }

    public function menus()
    {
        return $this->hasMany(Menu::class, 'category_id')
            ->orderBy('position');
    }

    /**
     * Main (counter) category id — subcategories roll up to their parent.
     */
    public function mainCategoryId(): int
    {
        if (!empty($this->parent)) {
            return (int) $this->parent;
        }

        return (int) $this->id;
    }

    /**
     * Resolve any category id to its main (counter) category id.
     */
    public static function resolveMainCategoryId(?int $categoryId): ?int
    {
        if (empty($categoryId)) {
            return null;
        }

        $category = static::query()->find($categoryId);
        if (!$category) {
            return (int) $categoryId;
        }

        return $category->mainCategoryId();
    }

    /**
     * Bootstrap the model and its traits.
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        self::deleting(function ($category) {

            /* Delete category's menus */
            $category->menus->each(function ($menu) {
                $menu->delete();
            });

            /* Delete category's image */
            if (!empty($category->image) && $category->image != 'default.png') {
                remove_file('storage/menu/'.$category->image);
            }
        });
    }
}
