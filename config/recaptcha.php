<?php
return [
    'Recaptcha' => [
        'enable'  => true,
        'sitekey' => env('RECAPTCHA_SITE_KEY', ''),
        'secret'  => env('RECAPTCHA_SECRET', ''),
        'type'    => 'image',
        'theme'   => 'light',
        'lang'    => 'en',
        'size'    => 'normal',
    ],
];
