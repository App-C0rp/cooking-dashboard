<?php

declare(strict_types=1);

return [
    'user' => ['singular' => 'User', 'plural' => 'Users'],
    'fields' => [
        'id' => 'ID',
        'name' => 'Name',
        'phone' => 'Phone number',
        'type' => 'Account type',
        'created_at' => 'Created',
    ],
    'types' => [
        'all' => 'All',
        'registered' => 'Registered',
        'guest' => 'Guest',
    ],
];
