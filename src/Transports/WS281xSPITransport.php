<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Transports;

use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;
use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\SPI\SPITransport;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;

/**
 * The lights on an SPI bus's data-out line: the clock and chip select lines are not wired to them. A frame is one
 * write in one transaction, so nothing else on the bus comes between its bytes. The lights answer nothing, so a
 * string that is not there cannot be told from one that is.
 */
class WS281xSPITransport
{
    /**
     * @param  int  $clock  the bus clock in Hz this chip select runs at: the lights' data rate times their encoding
     *
     * @throws WS281xException for a clock below 1 Hz
     */
    public function __construct(
        protected SPITransport $transport,
        protected int $clock,
    ) {
        if ($clock < 1) {
            throw WS281xException::invalidClock($clock);
        }

        $transport->speed($clock);
    }

    public function clock(): int
    {
        return $this->clock;
    }

    /**
     * The bytes that hold the data line low for at least $microseconds at this clock. Whole numbers throughout, the
     * clock taken in kHz rounded up, so the count is the same on a 32-bit PHP and never short.
     */
    public function quiet(int $microseconds): string
    {
        $kilohertz = intdiv($this->clock + 999, 1000);

        return str_repeat("\x00", max(1, intdiv($microseconds * $kilohertz + 7999, 8000)));
    }

    /**
     * One frame, already drawn as bus bytes.
     *
     * @throws WS281xException when the bus refuses the frame, or cannot perform the write at all
     */
    public function send(string $frame): void
    {
        $transaction = (new Transaction)->write($frame);

        try {
            $outcome = TransactionRunner::run($this->transport, $transaction);
        } catch (GPIOLevelException $refusal) {
            throw WS281xException::busCannotSend($this->transport::class, $refusal);
        }

        if (! $outcome->completed) {
            throw WS281xException::writeFailed();
        }
    }
}
