<?php
$key = "2UiwsOgPkZc1KWAd57e34c35a996460165d0f25008d2d6339";
$urls = [
    "https://chrome.browserless.io/stats?token=$key",
    "https://chrome.browserless.io/pdf?token=$key",
    "https://chrome.browserless.io/screenshot?token=$key",
];
foreach ($urls as $url) {
    echo "URL: $url\n";
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_POST, false);
    if (strpos($url, '/pdf') !== false || strpos($url, '/screenshot') !== false) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['html' => '<html><body>ok</body></html>']));
    }
    $res = curl_exec($ch);
    $info = curl_getinfo($ch);
    echo json_encode($info), "\n";
    echo substr($res, 0, 500), "\n\n";
}
?>
