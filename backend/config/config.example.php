<?php

return [
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'termin_ba',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'jwt' => [
        'secret' => '1f4af03e3a2449f9a94665bd8b1764ab8a38ed80192d4b4a531b260aa19a5abb',
        'issuer' => 'termin.ba',
        'expiration' => 3600,
    ],
];
