<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Tests\Support;

use GeneralPurposeIO\SPI\SPITransport;

/** Records every write as the bytes the data line would carry, and every chip select it was held under. */
class FakeSPITransport extends SPITransport
{
    /** @var list<string> each write, whole */
    public array $writes = [];

    /** How many times chip select went down. */
    public int $selections = 0;

    /** Every write answers this when set, as a failed spidev ioctl answers -1. */
    public ?int $answer = null;

    public bool $released = false;

    public function __construct(int $chip_select = 0)
    {
        parent::__construct($chip_select);
    }

    public function handle(): string
    {
        return 'fake';
    }

    public function read(int $len): array|false
    {
        return false;
    }

    public function transfer(array|string $data): array|false
    {
        return false;
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        return false;
    }

    public function write(array|string $data): int
    {
        $bytes = is_array($data) ? pack('C*', ...$data) : $data;
        $this->writes[] = $bytes;

        return $this->answer ?? strlen($bytes);
    }

    public function speed(int $hz): static
    {
        $this->hz = $hz;

        return $this;
    }

    public function clock(): ?int
    {
        return $this->hz;
    }

    /** Drops what was written so far, so a test reads only what it caused. */
    public function forget(): void
    {
        $this->writes = [];
        $this->selections = 0;
    }

    protected function beginSelection(): void
    {
        $this->selections++;
    }

    /** Chip select going up changes nothing a test reads: the count is taken as it goes down. */
    protected function endSelection(): void {}

    protected function release(): void
    {
        $this->released = true;
    }
}
