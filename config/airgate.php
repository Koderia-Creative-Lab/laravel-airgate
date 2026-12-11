<?php

return [
    'token' => env('AIRGATE_TOKEN'),
    'api_url' => env('AIRGATE_API_URL', 'https://pay-api.airgate.ng'),
    'checkout_url' => env('AIRGATE_CHECKOUT_URL', 'https://checkout-v2.airgate.ng/pay'),
    'timeout' => (int) env('AIRGATE_TIMEOUT', 30),
];
