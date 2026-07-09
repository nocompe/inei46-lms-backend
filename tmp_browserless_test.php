<?php
$payload = [
    'html' => '<html><body>ok</body></html>',
];
$ch = curl_init('https://chrome.browserless.io/pdf?token=2UiwsOgPkZc1KWAd57e34c35a996460165d0f25008d2d6339');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HEADER, true);
$res = curl_exec($ch);
$err = curl_error($ch);
$info = curl_getinfo($ch);
echo "ERROR:\n" . $err . "\n";
echo "INFO:\n" . json_encode($info) . "\n";
echo "RESP:\n" . $res;
?>
