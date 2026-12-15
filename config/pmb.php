<?php

return [
    'payment' => [
        'bank_name' => env('PMB_PAYMENT_BANK_NAME', 'Bank Syariah Indonesia'),
        'account_number' => env('PMB_PAYMENT_ACCOUNT_NUMBER', '1234567890'),
        'account_name' => env('PMB_PAYMENT_ACCOUNT_NAME', 'Universitas Abdurahman'),
        'instructions' => env('PMB_PAYMENT_INSTRUCTIONS', 'Cantumkan nomor pendaftaran pada berita transfer.'),
    ],
];
