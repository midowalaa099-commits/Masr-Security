<?php

namespace App\Support;

use App\Services\SettingsService;

class CompanyProfile
{
    /** @return array{phone: string, email: string, address: string, facebook: string, instagram: string, tiktok: string, maps: string} */
    public static function contacts(SettingsService $settings): array
    {
        $defaults = [
            'phone' => '01022160604',
            'email' => 'info@masrsecurity.com',
            'address' => __('company.address'),
            'facebook' => 'https://www.facebook.com/profile.php?id=61586652051946',
            'instagram' => 'https://www.instagram.com/masr_security',
            'tiktok' => 'https://www.tiktok.com/@masrsecurity',
        ];

        foreach ($defaults as $key => $default) {
            $configured = trim((string) $settings->get($key));
            $defaults[$key] = $configured !== '' ? $configured : $default;
        }

        // Opens the company's Google Maps listing; searching the street address lands on the wrong building.
        $defaults['maps'] = 'https://www.google.com/maps/search/?api=1&query='.urlencode(__('company.maps_query', [], 'en'));

        return $defaults;
    }

    /** @return list<array{number: int, title: string, thumbnail: string, image: string}> */
    public static function pages(): array
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $pages = [];

        foreach (__('company.pages') as $index => $title) {
            $number = $index + 1;
            $path = '/images/company-profile/'.$locale.'/page-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
            $pages[] = [
                'number' => $number,
                'title' => $title,
                'thumbnail' => asset($path.'-thumb.webp'),
                'image' => asset($path.'.webp'),
            ];
        }

        return $pages;
    }

    /** @return array<string, list<string>> */
    public static function clientGroups(): array
    {
        return [
            'general' => ['amreya-cement', 'sesco-trans', 'sorouh', 'lmd', 'wadi-el-nile', 'king-mariout', 'homzmart', 'chemical-industries', 'maridive', 'up-trend', 'helnan', 'egyptian-black-sand', 'falcon', 'baity-food', 'king-gold'],
            'healthcare' => ['farag-amer', 'ganzouri', 'pharmacists'],
            'education' => ['alexandria-university', 'repton', 'forsan'],
        ];
    }
}
