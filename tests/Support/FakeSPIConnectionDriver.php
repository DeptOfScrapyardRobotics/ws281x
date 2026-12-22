<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Tests\Support;

use GeneralPurposeIO\SPI\SPIConnectionDriver;
use GeneralPurposeIO\SPI\SPIConnectionFactory;

/** Hands out FakeSPITransports and keeps each one, keyed device:chip_select. */
final class FakeSPIConnectionDriver extends SPIConnectionDriver
{
    /** @var list<string|int> every bus connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeSPITransport> */
    public array $slaves = [];

    protected function newConnection(int|string $device): SPIConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeSPIConnectionFactory($device, $this);
    }

    protected function getTransport(int|string $device, int $chip_select): FakeSPITransport
    {
        return $this->slaves["{$device}:{$chip_select}"] = new FakeSPITransport($chip_select);
    }

    /** The fake factory hands out a string for a handle: there is nothing to close. */
    protected function closeConnection(mixed $handle): void {}
}
