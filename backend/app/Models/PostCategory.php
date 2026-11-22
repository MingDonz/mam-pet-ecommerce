<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostCategory extends Model
{
    protected $table = 'posts_category';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'description',
        'image',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'post_cat_id');
    }
}
