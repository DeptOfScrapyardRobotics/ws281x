<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x;

use DeptOfScrapyardRobotics\Actuators\WS281x\Console\Ws281xMakeProfileCommand;
use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\Ws281xCatalogIc;
use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\Ws281xConsoleCommand;
use Fabricate\NutsAndBolts\ServiceProvider;
use GeneralPurposeIO\Core\MagicAliases\Circuit;

class WS281xServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(Ws281xMakeProfileCommand::class);
        $this->commands([
            Ws281xMakeProfileCommand::class,
        ]);
    }

    public function boot(): void
    {
        Circuit::addCircuit(Ws281xCatalogIc::STRIP->value, LedStrip::class);
        Circuit::addCircuit(Ws281xCatalogIc::JEWEL->value, LedJewel::class);
        Circuit::addCircuit(Ws281xCatalogIc::RING->value, LedRing::class);
        Circuit::addCircuit(Ws281xCatalogIc::GRID->value, LedGrid::class);

        $maker = Ws281xConsoleCommand::MAKE_PROFILE->value;
        foreach (Ws281xCatalogIc::cases() as $ic) {
            Circuit::registerProfileCommand($ic->value, $maker);
        }
    }
}
