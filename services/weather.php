<?php

function get_weather($lat, $lon)
{
    if (!is_numeric($lat) || !is_numeric($lon)) {
        return null;
    }

    $url = "https://api.open-meteo.com/v1/forecast?" . http_build_query([
        'latitude'  => $lat,
        'longitude' => $lon,
        'current'   => 'temperature_2m,weather_code',
        'timezone'  => 'auto',
    ]);

    $cache = sys_get_temp_dir() . '/cuaca_' . md5($url) . '.json';

    if (is_file($cache) && (time() - filemtime($cache)) < 900) {
        $json = file_get_contents($cache);
    } else {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $json   = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($json === false || $status !== 200) {
            error_log("Cuaca gagal: HTTP $status " . curl_error($ch));
            return null;
        }

        file_put_contents($cache, $json);
    }

    $data = json_decode($json, true);
    if (!isset($data['current']['temperature_2m'], $data['current']['weather_code'])) {
        return null;
    }

    return [
        'suhu'    => (float)$data['current']['temperature_2m'],
        'kondisi' => weather_label((int)$data['current']['weather_code']),
    ];
}

function weather_label($code)
{
    if ($code === 0) return 'Cerah';
    if ($code <= 2) return 'Cerah berawan';
    if ($code === 3) return 'Mendung';
    if ($code <= 48) return 'Berkabut';
    if ($code <= 57) return 'Gerimis';
    if ($code <= 67) return 'Hujan';
    if ($code <= 77) return 'Salju';
    if ($code <= 82) return 'Hujan deras';
    if ($code <= 86) return 'Hujan salju';
    return 'Badai petir';
}