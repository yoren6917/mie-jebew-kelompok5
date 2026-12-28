<?php

namespace App\Services;

use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class DeliveryDistanceService
{
    /**
     * @return array{
     *     api_key: ?string,
     *     outlet_lat: float,
     *     outlet_lng: float,
     *     outlet_address: string,
     *     base_fee: float,
     *     rate_per_km: float,
     *     max_radius_km: float,
     *     suggested_areas: array<int, array{name: string, address: string, lat: float, lng: float}>
     * }
     */
    public function config(): array
    {
        $settings = BusinessSetting::allCached();

        $apiKey = trim((string) ($settings['google_maps_api_key'] ?? config('services.google_maps.api_key', '')));
        $outletLat = (float) ($settings['outlet_latitude'] ?? config('services.google_maps.default_lat', -6.571589));
        $outletLng = (float) ($settings['outlet_longitude'] ?? config('services.google_maps.default_lng', 107.758736));
        $baseFee = max(0.0, (float) ($settings['delivery_base_fee'] ?? config('services.google_maps.delivery_base_fee', 3000)));
        $ratePerKm = max(0.0, (float) ($settings['delivery_rate_per_km'] ?? config('services.google_maps.delivery_rate_per_km', 2500)));
        $maxRadiusKm = max(1.0, (float) ($settings['delivery_max_radius_km'] ?? config('services.google_maps.delivery_max_radius_km', 15)));

        return [
            'api_key' => $apiKey !== '' ? $apiKey : null,
            'outlet_lat' => $outletLat,
            'outlet_lng' => $outletLng,
            'outlet_address' => (string) ($settings['address'] ?? 'Outlet Mie Jebew Aulia Subkot, Subang'),
            'base_fee' => $baseFee,
            'rate_per_km' => $ratePerKm,
            'max_radius_km' => $maxRadiusKm,
            'suggested_areas' => $this->suggestedAreas(),
        ];
    }

    /**
     * Calculate road-route distance (km) and rounded delivery fee (Rp) from outlet to destination coordinates.
     *
     * @return array{
     *     distance_km: float,
     *     delivery_fee: float,
     *     within_radius: bool,
     *     max_radius_km: float,
     *     route_source: string,
     *     duration_minutes: ?int,
     *     route_coordinates: array<int, array{0: float, 1: float}>
     * }
     */
    public function calculateForCoordinates(float $destLat, float $destLng): array
    {
        $cfg = $this->config();
        $route = $this->resolveRoadRoute(
            $cfg['outlet_lat'],
            $cfg['outlet_lng'],
            $destLat,
            $destLng,
            $cfg['api_key']
        );

        $roundedDistance = round($route['distance_km'], 2);

        $rawFee = $cfg['base_fee'] + ($roundedDistance * $cfg['rate_per_km']);
        // Round up to nearest Rp 500 for clean nominal
        $deliveryFee = $roundedDistance <= 0.1
            ? $cfg['base_fee']
            : (float) (ceil($rawFee / 500) * 500);

        return [
            'distance_km' => $roundedDistance,
            'delivery_fee' => max(0.0, $deliveryFee),
            'within_radius' => $roundedDistance <= $cfg['max_radius_km'],
            'max_radius_km' => $cfg['max_radius_km'],
            'route_source' => $route['source'],
            'duration_minutes' => $route['duration_minutes'],
            'route_coordinates' => $route['coordinates'],
        ];
    }

    /**
     * Resolve actual driving road distance & geometry using Google Directions (if API key configured)
     * or OSRM public road routing, with Haversine fallback when external routing is unavailable.
     *
     * @return array{
     *     distance_km: float,
     *     duration_minutes: ?int,
     *     source: string,
     *     coordinates: array<int, array{0: float, 1: float}>
     * }
     */
    public function resolveRoadRoute(
        float $originLat,
        float $originLng,
        float $destLat,
        float $destLng,
        ?string $googleApiKey = null
    ): array {
        $cacheKey = sprintf(
            'delivery_route:%s:%.4f,%.4f:%.4f,%.4f',
            $googleApiKey ? 'g' : 'o',
            $originLat,
            $originLng,
            $destLat,
            $destLng
        );

        /** @var array{distance_km: float, duration_minutes: ?int, source: string, coordinates: array<int, array{0: float, 1: float}>}|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        if ($googleApiKey !== null && $googleApiKey !== '') {
            $googleRoute = $this->fetchGoogleDirections($originLat, $originLng, $destLat, $destLng, $googleApiKey);
            if ($googleRoute !== null) {
                Cache::put($cacheKey, $googleRoute, now()->addMinutes(10));

                return $googleRoute;
            }
        }

        $osrmRoute = $this->fetchOsrmRoute($originLat, $originLng, $destLat, $destLng);
        if ($osrmRoute !== null) {
            Cache::put($cacheKey, $osrmRoute, now()->addMinutes(10));

            return $osrmRoute;
        }

        return [
            'distance_km' => $this->haversineKm($originLat, $originLng, $destLat, $destLng),
            'duration_minutes' => null,
            'source' => 'haversine_fallback',
            'coordinates' => [
                [$originLat, $originLng],
                [$destLat, $destLng],
            ],
        ];
    }

    /**
     * @return array{distance_km: float, duration_minutes: ?int, source: string, coordinates: array<int, array{0: float, 1: float}>}|null
     */
    private function fetchGoogleDirections(float $originLat, float $originLng, float $destLat, float $destLng, string $apiKey): ?array
    {
        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->get('https://maps.googleapis.com/maps/api/directions/json', [
                    'origin' => "{$originLat},{$originLng}",
                    'destination' => "{$destLat},{$destLng}",
                    'mode' => 'driving',
                    'language' => 'id',
                    'region' => 'id',
                    'key' => $apiKey,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $data = $response->json();
            $leg = $data['routes'][0]['legs'][0] ?? null;
            if (! is_array($leg) || ! isset($leg['distance']['value'])) {
                return null;
            }

            $distanceKm = max(0.0, ((float) $leg['distance']['value']) / 1000);
            $durationMin = isset($leg['duration']['value']) ? max(1, (int) ceil(((float) $leg['duration']['value']) / 60)) : null;
            $encodedPolyline = $data['routes'][0]['overview_polyline']['points'] ?? '';
            $coords = is_string($encodedPolyline) && $encodedPolyline !== ''
                ? $this->decodeGooglePolyline($encodedPolyline)
                : [[$originLat, $originLng], [$destLat, $destLng]];

            return [
                'distance_km' => $distanceKm,
                'duration_minutes' => $durationMin,
                'source' => 'google_directions',
                'coordinates' => $coords,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{distance_km: float, duration_minutes: ?int, source: string, coordinates: array<int, array{0: float, 1: float}>}|null
     */
    private function fetchOsrmRoute(float $originLat, float $originLng, float $destLat, float $destLng): ?array
    {
        try {
            $url = sprintf(
                'https://router.project-osrm.org/route/v1/driving/%.6f,%.6f;%.6f,%.6f',
                $originLng,
                $originLat,
                $destLng,
                $destLat
            );

            $response = Http::timeout(4)
                ->acceptJson()
                ->get($url, [
                    'overview' => 'simplified',
                    'geometries' => 'geojson',
                ]);

            if (! $response->successful()) {
                return null;
            }

            $route = $response->json('routes.0');
            if (! is_array($route) || ! isset($route['distance'])) {
                return null;
            }

            $distanceKm = max(0.0, ((float) $route['distance']) / 1000);
            $durationMin = isset($route['duration']) ? max(1, (int) ceil(((float) $route['duration']) / 60)) : null;

            $coords = [];
            $rawCoords = $route['geometry']['coordinates'] ?? [];
            if (is_array($rawCoords)) {
                foreach ($rawCoords as $pair) {
                    if (is_array($pair) && count($pair) >= 2) {
                        $coords[] = [(float) $pair[1], (float) $pair[0]];
                    }
                }
            }
            if ($coords === []) {
                $coords = [[$originLat, $originLng], [$destLat, $destLng]];
            }

            return [
                'distance_km' => $distanceKm,
                'duration_minutes' => $durationMin,
                'source' => 'osrm_road',
                'coordinates' => $coords,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private function decodeGooglePolyline(string $encoded): array
    {
        $points = [];
        $index = 0;
        $len = strlen($encoded);
        $lat = 0;
        $lng = 0;

        while ($index < $len) {
            $b = 0;
            $shift = 0;
            $result = 0;
            do {
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlat = ($result & 1) !== 0 ? ~($result >> 1) : ($result >> 1);
            $lat += $dlat;

            $shift = 0;
            $result = 0;
            do {
                if ($index >= $len) {
                    break;
                }
                $b = ord($encoded[$index++]) - 63;
                $result |= ($b & 0x1F) << $shift;
                $shift += 5;
            } while ($b >= 0x20 && $index < $len);
            $dlng = ($result & 1) !== 0 ? ~($result >> 1) : ($result >> 1);
            $lng += $dlng;

            $points[] = [$lat / 1e5, $lng / 1e5];
        }

        return $points;
    }

    /**
     * Suggest Indonesian address points from presets + geocoding providers (Google / Photon / Nominatim).
     *
     * @return array<int, array{name: string, address: string, lat: float, lng: float, source: string}>
     */
    public function suggestAddresses(string $query): array
    {
        $rawQuery = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if (mb_strlen($rawQuery) < 2) {
            return [];
        }

        $cfg = $this->config();
        $results = [];
        $lower = mb_strtolower($rawQuery);

        foreach ($this->suggestedAreas() as $area) {
            if (
                str_contains(mb_strtolower($area['name']), $lower)
                || str_contains(mb_strtolower($area['address']), $lower)
            ) {
                $results[] = [
                    'name' => $area['name'],
                    'address' => $area['address'],
                    'lat' => (float) $area['lat'],
                    'lng' => (float) $area['lng'],
                    'source' => 'preset',
                ];
            }
        }

        $searchQueries = $this->buildAddressSearchVariants($rawQuery);

        foreach ($searchQueries as $variant) {
            if ($cfg['api_key'] !== null) {
                $googleSuggestions = $this->fetchGoogleAddressSuggestions($variant, $cfg['api_key']);
                $results = array_merge($results, $googleSuggestions);
            }

            if (count($results) < 5) {
                $photonSuggestions = $this->fetchPhotonSuggestions($variant, $cfg['outlet_lat'], $cfg['outlet_lng']);
                $results = array_merge($results, $photonSuggestions);
            }

            if (count($results) < 3) {
                $nominatimSuggestions = $this->fetchNominatimSuggestions($variant);
                $results = array_merge($results, $nominatimSuggestions);
            }

            if (count($results) >= 4) {
                break;
            }
        }

        $deduped = [];
        $seen = [];
        foreach ($results as $item) {
            $key = sprintf('%.4f,%.4f', $item['lat'], $item['lng']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $deduped[] = $item;
            if (count($deduped) >= 8) {
                break;
            }
        }

        return $deduped;
    }

    /**
     * Expand Indonesian address abbreviations (Ds, Kec, Kp, Jl) and strip RT/RW for fallback lookup.
     *
     * @return array<int, string>
     */
    private function buildAddressSearchVariants(string $rawQuery): array
    {
        $expanded = preg_replace(
            [
                '/\bds\.?\s*/i',
                '/\bkec\.?,?\s*/i',
                '/\bkab\.?,?\s*/i',
                '/\bkp\.?,?\s*/i',
                '/\bjl\.?\s*/i',
                '/\bjln\.?\s*/i',
                '/\bgg\.?\s*/i',
            ],
            [
                'Desa ',
                'Kecamatan ',
                'Kabupaten ',
                'Kampung ',
                'Jalan ',
                'Jalan ',
                'Gang ',
            ],
            $rawQuery
        ) ?? $rawQuery;

        $expanded = trim(preg_replace('/\s+/', ' ', str_replace([',,', '..'], ',', $expanded)) ?? '');
        $withoutRtRw = trim(preg_replace('/\b(?:rt|rw)\s*0*\d+\b/i', '', $expanded) ?? '');
        $withoutRtRw = trim(preg_replace('/[\s,]+/', ' ', $withoutRtRw) ?? '');

        $variants = array_values(array_unique(array_filter([
            $expanded,
            $withoutRtRw !== '' && $withoutRtRw !== $expanded ? $withoutRtRw : null,
        ])));

        // Add broader sub-parts (e.g. Desa + Kecamatan) if the full kampung string has no exact match
        $parts = array_values(array_filter(array_map('trim', preg_split('/[,.]+/', $withoutRtRw) ?: [])));
        if (count($parts) >= 2) {
            $broader = implode(', ', array_slice($parts, 0, 2));
            if (! in_array($broader, $variants, true)) {
                $variants[] = $broader;
            }
        }

        return $variants;
    }

    /**
     * @return array<int, array{name: string, address: string, lat: float, lng: float, source: string}>
     */
    private function fetchGoogleAddressSuggestions(string $query, string $apiKey): array
    {
        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $query,
                    'components' => 'country:ID',
                    'language' => 'id',
                    'key' => $apiKey,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $items = [];
            foreach (($response->json('results') ?? []) as $row) {
                $lat = $row['geometry']['location']['lat'] ?? null;
                $lng = $row['geometry']['location']['lng'] ?? null;
                $formatted = $row['formatted_address'] ?? null;
                if (! is_numeric($lat) || ! is_numeric($lng) || ! is_string($formatted)) {
                    continue;
                }
                $firstPart = trim(explode(',', $formatted)[0] ?? $formatted);
                $items[] = [
                    'name' => $firstPart,
                    'address' => $formatted,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'source' => 'google',
                ];
            }

            return $items;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array{name: string, address: string, lat: float, lng: float, source: string}>
     */
    private function fetchPhotonSuggestions(string $query, float $biasLat, float $biasLng): array
    {
        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->get('https://photon.komoot.io/api/', [
                    'q' => $query,
                    'limit' => 6,
                    'lat' => $biasLat,
                    'lon' => $biasLng,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $items = [];
            foreach (($response->json('features') ?? []) as $feature) {
                $coords = $feature['geometry']['coordinates'] ?? null;
                $props = $feature['properties'] ?? [];
                if (! is_array($coords) || count($coords) < 2) {
                    continue;
                }
                $name = (string) ($props['name'] ?? $props['street'] ?? $props['village'] ?? $props['district'] ?? 'Lokasi');
                $parts = array_values(array_unique(array_filter([
                    $props['name'] ?? null,
                    $props['street'] ?? null,
                    $props['village'] ?? $props['suburb'] ?? null,
                    $props['district'] ?? $props['county'] ?? null,
                    $props['city'] ?? $props['state'] ?? null,
                    $props['country'] ?? null,
                ])));
                $address = implode(', ', $parts);
                if ($address === '') {
                    continue;
                }
                $items[] = [
                    'name' => $name,
                    'address' => $address,
                    'lat' => (float) $coords[1],
                    'lng' => (float) $coords[0],
                    'source' => 'osm',
                ];
            }

            return $items;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array{name: string, address: string, lat: float, lng: float, source: string}>
     */
    private function fetchNominatimSuggestions(string $query): array
    {
        try {
            $response = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'MieJebewAuliaSubkot/1.0'])
                ->acceptJson()
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'countrycodes' => 'id',
                    'limit' => 5,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $items = [];
            foreach (($response->json() ?? []) as $row) {
                if (! isset($row['lat'], $row['lon'], $row['display_name'])) {
                    continue;
                }
                $display = (string) $row['display_name'];
                $firstPart = trim(explode(',', $display)[0] ?? $display);
                $items[] = [
                    'name' => $firstPart,
                    'address' => $display,
                    'lat' => (float) $row['lat'],
                    'lng' => (float) $row['lon'],
                    'source' => 'osm',
                ];
            }

            return $items;
        } catch (Throwable) {
            return [];
        }
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    /**
     * Preset popular areas around Subang & Sadang so users get instant suggestions
     * even before typing full addresses or when Maps JS API key is being configured.
     *
     * @return array<int, array{name: string, address: string, lat: float, lng: float}>
     */
    public function suggestedAreas(): array
    {
        return [
            [
                'name' => 'Subang Kota / Alun-Alun Subang',
                'address' => 'Alun-Alun Subang, Karanganyar, Kec. Subang, Kabupaten Subang, Jawa Barat',
                'lat' => -6.571589,
                'lng' => 107.758736,
            ],
            [
                'name' => 'Sadang, Subang (Cibogo / Sadang)',
                'address' => 'Sadang, Kec. Cibogo, Kabupaten Subang, Jawa Barat',
                'lat' => -6.563840,
                'lng' => 107.798510,
            ],
            [
                'name' => 'Sadang, Purwakarta (Gerbang Tol Sadang)',
                'address' => 'Sadang, Kec. Bungursari / Cibatu, Purwakarta, Jawa Barat',
                'lat' => -6.511210,
                'lng' => 107.472850,
            ],
            [
                'name' => 'Pasirkareumbi, Subang',
                'address' => 'Pasirkareumbi, Kec. Subang, Kabupaten Subang, Jawa Barat',
                'lat' => -6.576420,
                'lng' => 107.745890,
            ],
            [
                'name' => 'Soklat, Subang',
                'address' => 'Soklat, Kec. Subang, Kabupaten Subang, Jawa Barat',
                'lat' => -6.557920,
                'lng' => 107.759140,
            ],
            [
                'name' => 'Dangdeur, Subang',
                'address' => 'Dangdeur, Kec. Subang, Kabupaten Subang, Jawa Barat',
                'lat' => -6.583150,
                'lng' => 107.749210,
            ],
            [
                'name' => 'Cigadung, Subang',
                'address' => 'Cigadung, Kec. Subang, Kabupaten Subang, Jawa Barat',
                'lat' => -6.561290,
                'lng' => 107.772340,
            ],
        ];
    }
}
