<?php
// Calls the Python face service (face_service/app.py) on 127.0.0.1.
// Throws RuntimeException with a message that can be shown to the user.

function face_service(string $method, string $path, ?string $body = null): array
{
    $ch = curl_init(rtrim(config()['face_service_url'], '/') . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT        => 30,   // training on many images can take a few seconds
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/octet-stream']);
    }
    $out = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($out === false || $code === 0) {
        throw new RuntimeException('The face service is not running. Double-click start.bat in the FaceAttend folder, then try again.');
    }
    $json = json_decode($out, true);
    if ($code >= 400 || !is_array($json)) {
        throw new RuntimeException($json['error'] ?? "The face service returned an error ($code).");
    }
    return $json;
}
