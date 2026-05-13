<?php

declare(strict_types=1);

return [
    'name'        => 'FixDropdown',
    'description' => 'Fixes select/country field autofill when cached HTML places attributes before id or option tags have whitespace before >.',
    'version'     => '1.0.1',
    'author'      => 'Ricardo Martins',
    'services'    => [
        'events'  => [],
        'forms'   => [],
        'helpers' => [],
    ],
];
