<?php

return [
    // PayLater limit is in MYR. Override per deployment with PAYLATER_CREDIT_LIMIT.
    'paylater_credit_limit' => env('PAYLATER_CREDIT_LIMIT', 500),
    // Fees are in MYR; retain the existing zero delivery charge unless configured.
    'couriers' => [
        'jtexpress' => ['name' => 'J&T Express', 'fee' => env('CHECKOUT_JT_FEE', 0)],
        'ninjavan' => ['name' => 'Ninja Van', 'fee' => env('CHECKOUT_NINJA_FEE', 0)],
    ],
];
