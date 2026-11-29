<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AmenityImage extends Model
{
    use HasFactory;

    protected $table = 'amenities_images';

    protected $fillable = [
        'amenity_id',
        'image_path',
        'sort_order',
    ];

    public function amenity()
    {
        return $this->belongsTo(Amenity::class, 'amenity_id', 'id');
    }
}
