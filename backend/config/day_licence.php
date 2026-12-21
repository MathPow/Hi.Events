<?php

return [
    // Athletisme Quebec's Licence Journaliere, per participant of a sanctioned event.
    'price' => (float)env('DAY_LICENCE_PRICE', 5.00),

    // Free up to and including this age on the event's day.
    'free_age' => (int)env('DAY_LICENCE_FREE_AGE', 12),

    'currency' => 'CAD',

    // Charged on top of the licence, whatever the organizer's own tax registration.
    'taxes' => [
        ['name' => 'TPS', 'rate' => 5.0],
        ['name' => 'TVQ', 'rate' => 9.975],
    ],
];
