<?php

// Test direct API request to diagnose the redirect issue
$html = '<h1>Test PDF from PHP</h1>';
$url = 'http://127.0.0.1:8000/api/browserless/pdf';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['html' => $html]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_VERBOSE, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "=== DEBUG REPORT ===\n";
echo "HTTP Code: $httpCode\n";
echo "Error: $error\n";
echo "\nFull Response (first 1000 chars):\n";
echo substr($response, 0, 1000) . "\n";

// Extract body from headers
$parts = explode("\r\n\r\n", $response, 2);
if (isset($parts[1])) {
    echo "\n=== BODY ONLY ===\n";
    echo substr($parts[1], 0, 500) . "\n";
}
