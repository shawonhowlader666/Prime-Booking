<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Property;
use App\Services\Property\HotelPageData;

class SeoSchemaService
{
    public function __construct(private readonly HotelPageData $hotelData) {}

    /**
     * Google-compliant JSON-LD for a hotel, built only from the listing's own data.
     *
     * Fields the listing does not have are left out instead of being filled with
     * placeholders, and aggregateRating is present only when approved reviews exist.
     */
    public function generateHotelSchema(Property $property): string
    {
        $price = (float) ($property->price_per_night ?? 0);
        $image = $property->primary_image ? media_url($property->primary_image, '') : '';

        $schema = array_filter([
            '@context'    => 'https://schema.org',
            '@type'       => 'Hotel',
            'name'        => $property->name,
            'description' => strip_tags((string) ($property->description ?? '')) ?: null,
            'image'       => $image !== '' && !HotelPageData::isStockPhoto($image) ? [$image] : null,
            'url'         => $property->slug ? url('/hotel/' . $property->slug) : url('/hotels/' . $property->id),
            'telephone'   => $property->contact_phone ?: null,
            'priceRange'  => $price > 0 ? '৳ ' . number_format($price) . '+' : null,
            'address'     => [
                '@type'           => 'PostalAddress',
                'streetAddress'   => $property->address ?: null,
                'addressLocality' => $property->city ?: null,
                'addressCountry'  => 'BD',
            ],
            'starRating'  => $property->star_rating ? ['@type' => 'Rating', 'ratingValue' => (string) $property->star_rating] : null,
        ], fn ($v) => $v !== null);

        $reviews = $this->hotelData->reviewSummary($property);
        if ($reviews['count'] > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => number_format($reviews['score'], 1),
                'reviewCount' => (string) $reviews['count'],
                'bestRating'  => '10',
                'worstRating' => '1',
            ];
        }

        if ($price > 0) {
            $schema['makesOffer'] = [
                '@type'         => 'Offer',
                'price'         => (string) $price,
                'priceCurrency' => 'BDT',
            ];
        }

        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
