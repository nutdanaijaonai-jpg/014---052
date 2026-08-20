<?php
function api_base_url() {
    return getenv('API_URL') ?: 'http://api';
}

function api_request($method, $path, $data = null) {
    $url = rtrim(api_base_url(), '/') . '/' . ltrim($path, '/');
    $ch  = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error    = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['ok' => false, 'status' => 0, 'error' => $error, 'data' => null];
    }

    $decoded = json_decode($response, true);
    return ['ok' => $httpCode >= 200 && $httpCode < 300, 'status' => $httpCode, 'data' => $decoded];
}
