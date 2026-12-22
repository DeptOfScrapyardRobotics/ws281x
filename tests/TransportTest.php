<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Tests\Support\FakeSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\Transports\WS281xSPITransport;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;
use GeneralPurposeIO\Contracts\Core\GPIOLevelException;

it('clocks its chip select when it is built', function (): void {
    [$transport, $spi] = ws281xWire(2_400_000);

    expect($spi->clock())->toBe(2_400_000)
        ->and($transport->clock())->toBe(2_400_000)
        ->and($spi->writes)->toBe([]);
});

it('refuses a clock below 1 Hz before it touches the bus', function (): void {
    $spi = new FakeSPITransport;

    expect(fn () => new WS281xSPITransport($spi, 0))->toThrow(WS281xException::class, 'bus clock 0 Hz')
        ->and($spi->clock())->toBeNull();
});

it('sends a frame as one write under one chip select', function (): void {
    [$transport, $spi] = ws281xWire();

    $transport->send("\x00\xEE\x88\x00");

    expect($spi->writes)->toBe(["\x00\xEE\x88\x00"])
        ->and($spi->selections)->toBe(1);
});

it('holds the line quiet for whole bytes, never short', function (int $clock, int $microseconds, int $bytes): void {
    [$transport] = ws281xWire($clock);

    expect($transport->quiet($microseconds))->toBe(str_repeat("\x00", $bytes));
})->with([
    // bytes × 8 bus bits ÷ the clock is the time held
    '300 µs at 3.2 MHz' => [3_200_000, 300, 120],
    '300 µs at 2.4 MHz' => [2_400_000, 300, 90],
    '280 µs at 2.4 MHz' => [2_400_000, 280, 84],
    '50 µs at 2.4 MHz' => [2_400_000, 50, 15],
    '50 µs at 3 MHz, between two bytes' => [3_000_000, 50, 19],
    '300 µs at a clock between two kHz' => [2_307_692, 300, 87],
    '1 µs' => [3_200_000, 1, 1],
]);

it('throws when the bus does not take the frame', function (int $answer): void {
    [$transport, $spi] = ws281xWire();
    $spi->answer = $answer;

    expect(fn () => $transport->send("\x00\x88"))->toThrow(WS281xException::class, 'the bus did not take the frame');
})->with([
    'refused' => [-1],
    'cut short' => [1],
]);

it('names the bus that cannot send at all', function (): void {
    [$transport, $spi] = ws281xWire();
    $spi->close();

    expect(fn () => $transport->send("\x00\x88"))
        ->toThrow(function (WS281xException $refusal): void {
            expect($refusal->getMessage())->toContain('cannot send this on their bus ['.FakeSPITransport::class.']')
                ->and($refusal->getPrevious())->toBeInstanceOf(GPIOLevelException::class);
        });
});
