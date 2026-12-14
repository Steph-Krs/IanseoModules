<?php
/**
 * The weather of the competition's place, from Open-Meteo (free, no key): the sky, the
 * temperature and the wind, put in the weather picture instead of typing them.
 *
 * Only the control page calls it (action "meteo" of api/control.php), with a short timeout:
 * the outputs never wait for the network. A reading is kept 15 minutes per competition; the
 * found place (latitude, longitude, name) is kept until the place asked for changes, so a
 * refresh costs one request.
 *
 * Where the competition is, in this order: the place the operator typed; the point of the
 * federal calendar (table FftaEvents, when another module made it); its town; the parts of the
 * venue field of the competition, each one tried as a town name.
 */

const GFX_METEO_TTL = 900;
const GFX_METEO_GAP = 60;

/**
 * GET a JSON document, a few seconds at most.
 *
 * @param string $url
 * @return array|null
 */
function gfx_meteo_get($url) {
    $ctx = stream_context_create([
        'http' => ['method' => 'GET', 'timeout' => 5, 'ignore_errors' => true,
                   'header' => "User-Agent: ianseo-gfx\r\nAccept: application/json\r\n"],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false || $body === '') return null;
    $json = json_decode($body, true);
    return is_array($json) && empty($json['error']) ? $json : null;
}

/**
 * A town name looked up by Open-Meteo's geocoding service.
 *
 * @param string $name
 * @param string $lang Two letters, for the name returned.
 * @param string $country ISO code to look in first, or ''.
 * @return array|null ['lat', 'lon', 'name'], [] when not found, null when the service did not answer.
 */
function gfx_meteo_geocode($name, $lang, $country) {
    // The geocoder knows "Saint Avertin", not "ST AVERTIN".
    $name = trim(preg_replace(['/\bSTES?\b\.?[\s-]*/iu', '/\bST\b\.?[\s-]*/iu'], ['Sainte ', 'Saint '], $name));
    if (mb_strlen($name) < 2) return [];
    $q = ['name' => $name, 'count' => 1, 'language' => $lang, 'format' => 'json'];
    if ($country !== '') $q['countryCode'] = $country;
    $json = gfx_meteo_get('https://geocoding-api.open-meteo.com/v1/search?' . http_build_query($q));
    if ($json === null) return null;
    $r = $json['results'][0] ?? null;
    if (!is_array($r) || !isset($r['latitude'], $r['longitude'])) return [];
    return ['lat' => (float)$r['latitude'], 'lon' => (float)$r['longitude'], 'name' => (string)($r['name'] ?? $name)];
}

/**
 * The names worth trying as a town, from a venue field: "Gymnase X, 12 rue Y, 37550 Saint-Avertin"
 * gives "Saint-Avertin", then the other parts; the whole field comes last.
 *
 * @param string $where
 * @return string[]
 */
function gfx_meteo_names($where) {
    $parts = preg_split('/\s*[,;\/]\s*|\s+-\s+/u', (string)$where) ?: [];
    $out = [];
    foreach (array_reverse($parts) as $p) {
        $p = trim(preg_replace('/\b\d{4,6}\b/u', '', $p));
        if ($p !== '' && !preg_match('/\d/u', $p)) $out[] = $p;
    }
    $out[] = trim((string)$where);
    return array_values(array_unique(array_filter($out)));
}

/**
 * Where the competition is.
 *
 * @param int $t
 * @param string $typed The place the operator typed, or ''.
 * @param string $lang
 * @return array|null ['lat', 'lon', 'name'], [] when nothing was found, null when the service did
 *                    not answer: the next names are not tried, each would wait as long.
 */
function gfx_meteo_place($t, $typed, $lang) {
    $rs = safe_r_sql("SELECT ToCode, ToWhere, ToVenue, ToCountry FROM Tournament WHERE ToId = " . (int)$t);
    $to = $rs ? safe_fetch($rs) : null;
    if (!$to) return [];
    // ianseo keeps the IOC code of the country; the geocoder wants the ISO one.
    $country = ['FRA' => 'FR', 'BEL' => 'BE', 'SUI' => 'CH', 'GER' => 'DE', 'ITA' => 'IT', 'ESP' => 'ES', 'NED' => 'NL',
                'GBR' => 'GB', 'LUX' => 'LU', 'MON' => 'MC', 'POR' => 'PT', 'AUT' => 'AT', 'CAN' => 'CA', 'USA' => 'US'][(string)$to->ToCountry] ?? '';
    if ($typed !== '') return gfx_meteo_geocode($typed, $lang, '');

    $names = [];
    $rs = safe_r_sql("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'FftaEvents'");
    if ($rs && safe_fetch($rs)) {
        $rs = safe_r_sql("SELECT FeLatitude, FeLongitude, FeVenueCity, FeCity FROM FftaEvents
            WHERE FeCode = " . StrSafe_DB($to->ToCode) . " COLLATE utf8mb4_unicode_ci", false, true);
        $fe = $rs ? safe_fetch($rs) : null;
        if ($fe) {
            $city = trim((string)($fe->FeVenueCity ?: $fe->FeCity));
            if ($fe->FeLatitude !== null && $fe->FeLongitude !== null) {
                return ['lat' => (float)$fe->FeLatitude, 'lon' => (float)$fe->FeLongitude, 'name' => $city];
            }
            if ($city !== '') $names[] = $city;
        }
    }
    // ToVenue is the town ("City" of the competition form), ToWhere the venue or its address.
    $venue = trim((string)$to->ToVenue);
    if ($venue !== '') {
        $names[] = $venue;
        $names = array_merge($names, array_reverse(gfx_meteo_names($venue)));
    }
    $names = array_values(array_unique(array_merge($names, gfx_meteo_names((string)$to->ToWhere))));
    // A few names at most: each one is a request.
    foreach (array_slice($names, 0, 4) as $n) {
        $g = gfx_meteo_geocode($n, $lang, $country);
        if ($g === null || $g) return $g;
    }
    return [];
}

/**
 * The sky of the weather picture for a WMO weather code.
 *
 * @param int $code
 * @param bool $day
 * @param float $windKmh
 * @return string One of gfx_skies().
 */
function gfx_meteo_sky($code, $day, $windKmh) {
    $code = (int)$code;
    if ($code <= 1) $sky = $day ? ($code ? 'partly' : 'sun') : 'night';
    elseif ($code === 2) $sky = 'partly';
    elseif ($code === 3) $sky = 'overcast';
    elseif ($code === 45 || $code === 48) $sky = 'fog';
    elseif ($code >= 51 && $code <= 57) $sky = 'drizzle';
    elseif ($code === 66 || $code === 67) $sky = 'sleet';
    elseif ($code >= 61 && $code <= 65) $sky = 'rain';
    elseif (($code >= 71 && $code <= 77) || $code === 85 || $code === 86) $sky = 'snow';
    elseif ($code >= 80 && $code <= 82) $sky = 'showers';
    elseif ($code >= 95) $sky = 'storm';
    else $sky = 'cloud';
    // A strong wind changes the picture of a dry or rainy sky.
    if ($windKmh >= 30) {
        $windy = ['sun' => 'sunwind', 'partly' => 'cloudwind', 'cloud' => 'cloudwind', 'overcast' => 'cloudwind',
                  'drizzle' => 'rainwind', 'rain' => 'rainwind', 'showers' => 'rainwind'];
        $sky = $windy[$sky] ?? $sky;
    }
    return $sky;
}

/**
 * The weather now at a point, in the units of the picture.
 *
 * @param float $lat
 * @param float $lon
 * @param string $unit C | F
 * @param string $windUnit km/h | m/s | kn | mph
 * @return array ['temp', 'sky', 'windSpeed', 'windDir'] or [] when the service did not answer.
 */
function gfx_meteo_now($lat, $lon, $unit, $windUnit) {
    $units = ['km/h' => 'kmh', 'm/s' => 'ms', 'kn' => 'kn', 'mph' => 'mph'];
    $q = [
        'latitude' => round($lat, 4), 'longitude' => round($lon, 4),
        'current' => 'temperature_2m,weather_code,wind_speed_10m,wind_direction_10m,is_day',
        'temperature_unit' => $unit === 'F' ? 'fahrenheit' : 'celsius',
        'wind_speed_unit' => $units[$windUnit] ?? 'kmh', 'timezone' => 'auto',
    ];
    $json = gfx_meteo_get('https://api.open-meteo.com/v1/forecast?' . http_build_query($q));
    $c = $json['current'] ?? null;
    if (!is_array($c) || !isset($c['temperature_2m'], $c['weather_code'])) return [];
    $speed = (float)($c['wind_speed_10m'] ?? 0);
    $kmh = ['kmh' => 1, 'ms' => 3.6, 'kn' => 1.852, 'mph' => 1.609][$q['wind_speed_unit']] * $speed;
    $dirs = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
    return [
        'temp' => (string)round((float)$c['temperature_2m']),
        'sky' => gfx_meteo_sky((int)$c['weather_code'], !empty($c['is_day']), $kmh),
        'windSpeed' => (string)($windUnit === 'm/s' ? round($speed, 1) : round($speed)),
        // The service gives where the wind comes from, as the operator does.
        'windDir' => isset($c['wind_direction_10m']) ? $dirs[(int)round((float)$c['wind_direction_10m'] / 45) % 8] : '',
    ];
}

/**
 * Refresh the weather picture of a competition from the service.
 *
 * @param int $t
 * @param array $w The weather texts as stored (texts.weather).
 * @param bool $force The operator asked (a minute between two asks), else the timer of the
 *                    control page (a quarter of an hour).
 * @param string $lang
 * @return array ['weather' => the new texts.weather, 'msg' => '' or the key of an error text,
 *               'fresh' => whether the service was asked]
 */
function gfx_meteo_refresh($t, array $w, $force, $lang) {
    $age = time() - (int)($w['at'] ?? 0);
    if ($age < ($force ? GFX_METEO_GAP : GFX_METEO_TTL)) return ['weather' => $w, 'msg' => '', 'fresh' => false];
    $typed = trim((string)($w['place'] ?? ''));
    $geo = (array)($w['geo'] ?? []);
    if (!isset($geo['lat'], $geo['lon']) || ($geo['for'] ?? null) !== $typed) {
        $found = gfx_meteo_place($t, $typed, $lang);
        if ($found === null) return ['weather' => $w, 'msg' => 'MeteoNoAnswer', 'fresh' => true];
        if (!$found) return ['weather' => $w, 'msg' => 'MeteoNoPlace', 'fresh' => true];
        $geo = $found + ['for' => $typed];
    }
    $now = gfx_meteo_now((float)$geo['lat'], (float)$geo['lon'], (string)($w['unit'] ?? 'C') ?: 'C', (string)($w['windUnit'] ?? 'km/h') ?: 'km/h');
    if (!$now) return ['weather' => $w + ['geo' => $geo], 'msg' => 'MeteoNoAnswer', 'fresh' => true];
    // The text under the temperature: the town, unless the operator wrote something else.
    $text = (string)($w['text'] ?? '');
    if ($text === '' || $text === (string)(($w['geo'] ?? [])['name'] ?? '')) $text = (string)$geo['name'];
    $w = array_merge($w, $now, ['text' => mb_substr($text, 0, 60), 'geo' => $geo, 'at' => time()]);
    return ['weather' => $w, 'msg' => '', 'fresh' => true];
}
