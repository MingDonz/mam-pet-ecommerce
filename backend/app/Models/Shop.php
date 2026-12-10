<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shop extends Model
{
    use SoftDeletes;

    public const STATUSES = ['pending', 'approved', 'rejected', 'suspended'];

    protected $fillable = [
        'name', 'description', 'address', 'latitude', 'longitude', 'phone', 'logo', 'opening_time', 'closing_time', 'google_place_id',
    ];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved')->whereHas('owner', fn ($owner) => $owner->where('status', 'active'));
    }

    public function owner() { return $this->belongsTo(User::class, 'user_id'); }
    public function products() { return $this->hasMany(Product::class); }
    public function images() { return $this->hasMany(ShopImage::class)->orderBy('sort_order'); }
    public function reviews() { return $this->hasMany(Review::class); }
    public function favorites() { return $this->hasMany(Favorite::class); }
}
