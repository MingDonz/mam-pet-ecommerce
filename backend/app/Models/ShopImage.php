<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopImage extends Model
{
    public $timestamps = false;
    protected $fillable = ['path', 'sort_order'];

    public function shop() { return $this->belongsTo(Shop::class); }
}
