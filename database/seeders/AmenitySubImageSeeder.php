<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\AmenityImage;
use Illuminate\Database\Seeder;

class AmenitySubImageSeeder extends Seeder
{
    /**
     * Seed category-based sub-images for all A-Houses, Payags, and Cottages.
     */
    public function run(): void
    {
        $categoryImages = [
            'ahouse' => [
                'ameinities_sub_images/ahouse_sub1.jpg',
                'ameinities_sub_images/ahouse_sub2.jpg',
            ],
            'payag' => [
                'ameinities_sub_images/payag_sub1.jpg',
                'ameinities_sub_images/payag_sub2.jpg',
            ],
            'cottage' => [
                'ameinities_sub_images/cottage_sub1.jpg',
                'ameinities_sub_images/cottage_sub2.jpg',
            ],
        ];

        $amenities = Amenity::all();

        foreach ($amenities as $amenity) {
            $name = strtolower((string) $amenity->amenities_name);
            $category = null;

            if (str_contains($name, 'a-house') || str_contains($name, 'ahouse') || str_contains($name, 'a house')) {
                $category = 'ahouse';
            } elseif (str_contains($name, 'payag')) {
                $category = 'payag';
            } elseif (str_contains($name, 'cottage')) {
                $category = 'cottage';
            }

            if ($category === null) {
                continue;
            }

            foreach ($categoryImages[$category] as $index => $imagePath) {
                AmenityImage::firstOrCreate(
                    [
                        'amenity_id' => $amenity->id,
                        'image_path' => $imagePath,
                    ],
                    [
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}
