<?php
/**
 * KF Digitals 2.0 - Google Places API Integration
 * Ported from HopSkipLeads public_html/admin/includes/google_places_config.php
 */

class GooglePlacesAPI {
    private $api_key;
    private $base_url = 'https://maps.googleapis.com/maps/api';

    public function __construct($api_key = null) {
        if ($api_key) {
            $this->api_key = $api_key;
        } else {
            // Try loading from config
            $config_path = __DIR__ . '/../../config/api_config.php';
            if (file_exists($config_path)) {
                $config = include $config_path;
                $this->api_key = $config['google_places_api_key'] ?? '';
            } else {
                $this->api_key = getenv('GOOGLE_PLACES_API_KEY') ?: '';
            }
        }
    }

    public function hasApiKey() {
        return !empty($this->api_key);
    }

    /**
     * Convert ZIP code to lat/lng coordinates
     */
    public function zipToCoordinates($zip) {
        $url = "{$this->base_url}/geocode/json?" . http_build_query([
            'address' => $zip,
            'key' => $this->api_key
        ]);

        $response = $this->makeRequest($url);
        if ($response && $response['status'] === 'OK' && !empty($response['results'])) {
            $location = $response['results'][0]['geometry']['location'];
            return ['lat' => $location['lat'], 'lng' => $location['lng']];
        }
        return null;
    }

    /**
     * Search nearby businesses by industry/type
     */
    public function nearbySearch($lat, $lng, $radius = 16093, $keyword = '', $type = '') {
        $params = [
            'location' => "{$lat},{$lng}",
            'radius' => $radius,
            'key' => $this->api_key
        ];
        if ($keyword) $params['keyword'] = $keyword;
        if ($type) $params['type'] = $type;

        $url = "{$this->base_url}/place/nearbysearch/json?" . http_build_query($params);
        $response = $this->makeRequest($url);

        if ($response && $response['status'] === 'OK') {
            return $response['results'] ?? [];
        }
        return [];
    }

    /**
     * Text search for businesses
     */
    public function textSearch($query, $location = null, $radius = null) {
        $params = [
            'query' => $query,
            'key' => $this->api_key
        ];
        if ($location) $params['location'] = $location;
        if ($radius) $params['radius'] = $radius;

        $url = "{$this->base_url}/place/textsearch/json?" . http_build_query($params);
        $response = $this->makeRequest($url);

        if ($response && $response['status'] === 'OK') {
            return $response['results'] ?? [];
        }
        return [];
    }

    /**
     * Get detailed place information
     */
    public function getPlaceDetails($place_id) {
        $params = [
            'place_id' => $place_id,
            'fields' => 'name,formatted_address,formatted_phone_number,website,rating,user_ratings_total,business_status,types,opening_hours,url',
            'key' => $this->api_key
        ];

        $url = "{$this->base_url}/place/details/json?" . http_build_query($params);
        $response = $this->makeRequest($url);

        if ($response && $response['status'] === 'OK') {
            return $response['result'] ?? null;
        }
        return null;
    }

    /**
     * Make HTTP request
     */
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("Google Places API error: {$error}");
            return null;
        }

        return json_decode($response, true);
    }
}

class WebsiteAnalyzer {
    /**
     * Quick website status check
     */
    public static function checkWebsite($url) {
        if (empty($url)) {
            return ['status' => 'none', 'score' => 0];
        }

        if (strpos($url, 'http') !== 0) {
            $url = 'https://' . $url;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_NOBODY => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; KFDigitals/2.0)'
        ]);

        $html = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error || $http_code >= 400) {
            return ['status' => 'none', 'score' => 0, 'error' => $error ?: "HTTP {$http_code}"];
        }

        $score = 50;
        $issues = [];

        // Check for responsive meta tag
        if (stripos($html, 'viewport') !== false) {
            $score += 10;
        } else {
            $issues[] = 'Not mobile-responsive';
        }

        // Check for SSL
        if (strpos($url, 'https') === 0) {
            $score += 10;
        } else {
            $issues[] = 'No SSL certificate';
        }

        // Check for outdated tech
        $outdated = ['<table' => 'Table-based layout', 'flash' => 'Uses Flash', 'marquee' => 'Uses marquee'];
        foreach ($outdated as $tag => $desc) {
            if (stripos($html, $tag) !== false) {
                $score -= 10;
                $issues[] = $desc;
            }
        }

        // Check for modern frameworks
        $modern = ['react', 'vue', 'angular', 'tailwind', 'bootstrap', 'next.js', 'wordpress'];
        foreach ($modern as $fw) {
            if (stripos($html, $fw) !== false) {
                $score += 5;
                break;
            }
        }

        // Determine status
        $status = 'decent';
        if ($score >= 80) $status = 'excellent';
        elseif ($score >= 65) $status = 'good';
        elseif ($score >= 40) $status = 'decent';
        else $status = 'outdated';

        return [
            'status' => $status,
            'score' => min(100, max(0, $score)),
            'issues' => $issues,
            'http_code' => $http_code
        ];
    }
}
