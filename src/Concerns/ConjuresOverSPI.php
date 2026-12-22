<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Concerns;

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xDataRate;
use DeptOfScrapyardRobotics\Displays\WS281x\Transports\WS281xSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xConfiguration;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;
use GeneralPurposeIO\Contracts\SPI\SPIEndianness;
use GeneralPurposeIO\Contracts\SPI\SPIMode;
use Voyager\Vessel\ControlPanel;

/**
 * The spi() protocol factory the circuit catalog calls. Its parameters are the keys of a config/circuits/ws281x.php
 * entry, so app('circuit')->conjure('ws281x') builds wired, booted lights from the app's config alone. A bus that is
 * not connected yet is connected here; one the app already connected is shared as it is. $panel holds the
 * configuration's constructor arguments by name.
 */
trait ConjuresOverSPI
{
    /**
     * $speed is the rate the lights read their data at, in bits a second; this chip select is clocked at that times
     * the encoding, whatever the bus runs at. A bus that is not connected yet is opened in $mode; one the app already
     * opened in another mode, or with the low bit first, is refused.
     *
     * @param  array<string, mixed>  $panel
     *
     * @throws WS281xException
     */
    public static function spi(
        string $driver,
        string|int $device,
        int $chip_select = 0,
        int $mode = 0,
        int $speed = WS281xDataRate::KHZ_800->value,
        array $panel = [],
        bool $boot_now = true,
    ): static {
        $spi_mode = SPIMode::tryFrom($mode) ?? throw WS281xException::invalidSpiMode($mode);

        if ($speed < 1) {
            throw WS281xException::invalidDataRate($speed);
        }

        $config = WS281xConfiguration::fromArray($panel);
        $clock = $config->get('encoding')->clock($speed);
        $bus = static::gpio('gpio.spi')->driver($driver);
        $spi = $bus->device($device, $chip_select)
            ?? $bus->connectTo($device)->mode($spi_mode)->speed($clock)->register()->device($device, $chip_select);

        if (is_null($spi)) {
            throw WS281xException::notConnected('SPI', $driver, $device);
        }

        $settings = $bus->settingsOf($device);

        if (! is_null($settings) && $settings->mode !== $spi_mode) {
            throw WS281xException::wrongSpiMode($device, $settings->mode->value, $mode);
        }

        if (! is_null($settings) && $settings->endianness !== SPIEndianness::MSB) {
            throw WS281xException::wrongBitOrder($device);
        }

        return new static(new WS281xSPITransport($spi, $clock), $config, $boot_now);
    }

    /** A protocol manager from the app's container: gpio.spi. */
    protected static function gpio(string $manager): mixed
    {
        return ControlPanel::getInstance()->make($manager);
    }
}
