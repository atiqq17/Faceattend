<?php
// Copy this file to config.php and fill in the values. config.php is not committed.
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3307,
        'name' => 'faceattend',
        'user' => 'faceattend',
        'pass' => '',
    ],
    'face_service_url' => 'http://127.0.0.1:5000',
    'smtp' => [
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'user' => '',          // the Gmail address
        'pass' => '',          // a Gmail app password, not the normal password
        'from_name' => 'FaceAttend',
    ],
    'timezone' => 'Asia/Kuala_Lumpur',
];
