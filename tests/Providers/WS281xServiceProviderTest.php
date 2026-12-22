<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Providers\WS281xServiceProvider;
use DeptOfScrapyardRobotics\Displays\WS281x\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('registers the wiring config under circuits, beside what other chips have there', function (): void {
    $vessel = new ConfigPathVessel;
    $vessel->registerInstance('config', new Repository(['circuits' => [
        'st7789' => ['default_config' => 'spi'],
    ]]));

    (new WS281xServiceProvider($vessel))->register();

    $config = $vessel->make('config');

    expect($config->get('circuits.ws281x'))->toBe([
        'default_config' => 'spi',
        'configs' => ['spi' => [
            'driver' => 'none',
            'device' => '',
            'chip_select' => 0,
            'mode' => 0,
            'speed' => 800_000,
            'panel' => ['width' => 8, 'height' => 1],
        ]],
    ])
        ->and($config->get('circuits.st7789'))->toBe(['default_config' => 'spi'])
        ->and($config->has('ws281x'))->toBeFalse();
});

it('keeps the configs the app already set, whole, and fills in the keys it left out', function (): void {
    $vessel = new ConfigPathVessel;
    $vessel->registerInstance('config', new Repository(['circuits' => [
        'ws281x' => ['configs' => ['spi' => ['driver' => 'native', 'device' => 0, 'panel' => ['width' => 60]]]],
    ]]));

    (new WS281xServiceProvider($vessel))->register();

    $config = $vessel->make('config');

    expect($config->get('circuits.ws281x.default_config'))->toBe('spi')
        ->and($config->get('circuits.ws281x.configs'))->toBe(['spi' => ['driver' => 'native', 'device' => 0, 'panel' => ['width' => 60]]]);
});

it('publishes the config into config/circuits under the ws281x-config tag', function (): void {
    $app = new ConfigPathVessel('/app/config');
    $app->registerInstance('config', new Repository);

    $provider = new WS281xServiceProvider($app);
    $provider->register();
    $provider->boot();

    $root = dirname(__DIR__, 2);

    expect(ServiceProvider::pathsToPublish(WS281xServiceProvider::class, 'ws281x-config'))->toBe([
        "{$root}/config/ws281x.php" => '/app/config/circuits/ws281x.php',
    ]);
});

it('adds the lights to the circuit catalog when one is bound', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);
    $app->registerInstance('circuit', $catalog = new CircuitRegistry);

    $provider = new WS281xServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect($catalog->listCircuits())->toBe(['ws281x' => WS281x::class]);
});

it('boots without a circuit catalog', function (): void {
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository);

    $provider = new WS281xServiceProvider($app);
    $provider->register();
    $provider->boot();

    expect($app->isBound('circuit'))->toBeFalse();
});
