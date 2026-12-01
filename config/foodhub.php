<?php

return [

    /*
    | Development administrator account created by DatabaseSeeder.
    | Change these in .env before seeding; never reuse them in production.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'System Administrator'),
        'email' => env('ADMIN_EMAIL', 'admin@foodhub.test'),
        'password' => env('ADMIN_PASSWORD', 'Admin@12345'),
    ],

    // Demo customer account created by the seeder (development only).
    'demo_customer' => [
        'name' => 'Nimal Perera',
        'email' => 'customer@foodhub.test',
        'password' => 'Customer@123',
    ],

];
