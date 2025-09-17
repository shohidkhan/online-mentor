<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class CountryHelper
{

    public static function getFlagUrl(string $countryName): ?string
    {
        if (empty($countryName)) {
            return null;
        }

        $cacheKey = 'country_flag_' . strtolower(str_replace(' ', '_', $countryName));
        // if($countryName == 'Saudi Arabia'){

        //             dd($countryName);
        //         }

        return Cache::rememberForever($cacheKey, function () use ($countryName) {
            try {

                $response = Http::timeout(10)->get("https://restcountries.com/v3.1/name/" . urlencode($countryName));
                if ($response->failed()) {
                    return null;
                }
                $data = $response->json();


                if (!empty($data) && isset($data[0]['cca2'])) {
                    $iso2 = strtolower($data[0]['cca2']);
                //    dd($iso2);
                    return "https://flagcdn.com/w80/{$iso2}.png";
                }
            } catch (\Exception $e) {
                \Log::error("Country flag fetch failed: " . $e->getMessage());
            }

            return null;
        });
    }
}

