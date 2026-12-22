<?php

/*
| conjure('ws281x') builds the lights from default_config, or the config named.
| A config is named after its protocol unless it carries 'protocol'. 'speed' is
| the rate the lights read data at, in bits a second; the bus is clocked at that
| times the encoding. 'panel' holds WS281xConfiguration's constructor arguments
| by name: width, height, order, corner, wiring, map, brightness, gamma,
| encoding and latch_us.
*/
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'none',
            'device' => '',
            'chip_select' => 0,
            'mode' => 0,
            'speed' => 800_000,
            'panel' => [
                'width' => 8,
                'height' => 1,
            ],
        ],
    ],
];
