<?php

return [
    'seed_demo' => env('SEED_DEMO_DATA', false),
    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'username' => env('SUPER_ADMIN_USERNAME'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'media' => [
        'image_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'document_extensions' => ['pdf', 'docx', 'xlsx'],
        'mime_types' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        ],
        'max_image_bytes' => 5 * 1024 * 1024,
        'max_image_pixels' => 8_000_000,
        'max_image_side' => 6000,
        'max_document_bytes' => 10 * 1024 * 1024,
    ],

    'visit_hash_salt' => env('VISIT_HASH_SALT'),
];
