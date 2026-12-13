<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storefront Order Defaults
    |--------------------------------------------------------------------------
    |
    | Server-controlled shipping fee applied to storefront checkouts.
    |
    */
    'shipping_cost' => (float) env('STOREFRONT_SHIPPING_COST', 85.0),

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

];
