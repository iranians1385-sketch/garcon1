<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuExtraGroup extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'translations' => 'object',
    ];

    public function getTitleAttribute($value)
    {
        if (!empty($_COOKIE['Quick_user_lang_code'])
            && !empty($this->translations->{$_COOKIE['Quick_user_lang_code']}->title)) {
            return $this->translations->{$_COOKIE['Quick_user_lang_code']}->title;
        }

        return $value;
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function extras()
    {
        return $this->hasMany(MenuExtra::class, 'extra_group_id')->orderBy('position');
    }
}
