<?php

namespace DeptOfScrapyardRobotics\Actuators\WS281x;

use DeptOfScrapyardRobotics\Actuators\WS281x\Enums\Ws281xSpiTiming;
use GeneralPurposeIO\SPI\SPIDevice;

class WS281xCarrierTransport
{
    public readonly string $active_transport;

    public function __construct(
        protected ?SPIDevice $spi = null,
    ) {
        $this->active_transport = $this->detectTransport();
    }

    /**
     * Encode each WS281x data bit into one 1.25 µs SPI byte.
     *
     * @param list<int> $bytes
     */
    public function transmit(array $bytes): int
    {
        $encoded = array_fill(0, Ws281xSpiTiming::RESET_BYTES->value, 0);

        foreach ($bytes as $byte) {
            for ($bit = 7; $bit >= 0; $bit--) {
                $encoded[] = (($byte >> $bit) & 1) === 1
                    ? Ws281xSpiTiming::SPI_ONE->value
                    : Ws281xSpiTiming::SPI_ZERO->value;
            }
        }

        array_push(
            $encoded,
            ...array_fill(0, Ws281xSpiTiming::RESET_BYTES->value, 0),
        );

        return $this->spi->write($encoded);
    }

    public function close(): void
    {
        $this->spi?->close();
    }

    protected function detectTransport(): string
    {
        if (! is_null($this->spi)) {
            return 'spi';
        }

        throw WS281xException::transportMissingProtocol();
    }
}
