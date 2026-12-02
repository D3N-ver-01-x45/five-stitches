<?php

/*
 * Shop details used on the checkout, thank-you page and receipt.
 * Real values go in .env (never commit .env — this repo is public).
 */
return [

    'address' => env('SHOP_ADDRESS', 'Barangay 42 – Rawis, Legazpi City, Albay'),

    'contact' => env('SHOP_CONTACT', 'facebook.com/fivestitches'),

    // Video ad on the homepage (public/videos/five-stitches-ad.mp4). Can be
    // switched off in Admin › Shop settings.
    'home_video' => env('SHOP_HOME_VIDEO', true),

    'gcash' => [
        // Account name and number buyers send the down payment to.
        'name' => env('GCASH_NAME'),
        'number' => env('GCASH_NUMBER'),

        // Optional: your GCash "Receive money" QR, saved under public/,
        // e.g. images/gcash-qr.png
        'qr' => env('GCASH_QR'),

        // Optional: a hosted payment link (PayMongo, Xendit, Maya Business…).
        // When set, the thank-you page shows a "Pay with GCash" button.
        'payment_link' => env('GCASH_PAYMENT_LINK'),
    ],

];
