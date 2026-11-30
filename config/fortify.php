<?php

use Laravel\Fortify\Features;

return [
    'home' => '/',
    'lowercase_usernames' => true,
    'limiters' => ['login' => 'login'],
    'features' => [Features::registration()],
];
