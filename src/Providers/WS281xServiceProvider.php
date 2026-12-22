<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Providers;

use DeptOfScrapyardRobotics\Displays\WS281x\WS281x;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * The lights' wiring config lives under the circuits tree: config('circuits.ws281x'),
 * published to config/circuits/ws281x.php, which the config loader keys the same way.
 */
class WS281xServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/ws281x.php', 'circuits.ws281x');
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__, 2).'/config/ws281x.php' => $this->app->configPath('circuits/ws281x.php'),
        ], 'ws281x-config');

        // With the GPIO catalog installed, the lights are conjurable by slug:
        // app('circuit')->conjure('ws281x').
        if ($this->app->isBound('circuit')) {
            $this->app->make('circuit')->addCircuit('ws281x', WS281x::class);
        }
    }
}
