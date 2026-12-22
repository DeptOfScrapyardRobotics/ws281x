<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xDataRate;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xEncoding;

it('draws a byte as bus bits, high bit first', function (WS281xEncoding $encoding, int $byte, array $bus): void {
    expect(array_values(unpack('C*', $encoding->codeOf($byte))))->toBe($bus);
})->with([
    // 100 for a zero, 110 for a one: twenty-four bus bits a byte
    'three bits, 0x00' => [WS281xEncoding::THREE_BITS, 0x00, [0b10010010, 0b01001001, 0b00100100]],
    'three bits, 0xFF' => [WS281xEncoding::THREE_BITS, 0xFF, [0b11011011, 0b01101101, 0b10110110]],
    'three bits, 0x80' => [WS281xEncoding::THREE_BITS, 0x80, [0b11010010, 0b01001001, 0b00100100]],
    'three bits, 0x01' => [WS281xEncoding::THREE_BITS, 0x01, [0b10010010, 0b01001001, 0b00100110]],
    // 1000 for a zero, 1110 for a one: two bits of the light a bus byte
    'four bits, 0x00' => [WS281xEncoding::FOUR_BITS, 0x00, [0x88, 0x88, 0x88, 0x88]],
    'four bits, 0xFF' => [WS281xEncoding::FOUR_BITS, 0xFF, [0xEE, 0xEE, 0xEE, 0xEE]],
    'four bits, 0xA5' => [WS281xEncoding::FOUR_BITS, 0xA5, [0xE8, 0xE8, 0x8E, 0x8E]],
    'four bits, 0x01' => [WS281xEncoding::FOUR_BITS, 0x01, [0x88, 0x88, 0x88, 0x8E]],
]);

it('reads every byte back from its own drawing', function (WS281xEncoding $encoding): void {
    foreach (range(0, 0xFF) as $byte) {
        expect(ws281xRead($encoding->codeOf($byte), $encoding))->toBe([$byte]);
    }
})->with([WS281xEncoding::THREE_BITS, WS281xEncoding::FOUR_BITS]);

it('clocks the bus at the data rate times its bus bits', function (): void {
    expect(WS281xEncoding::THREE_BITS->clock(WS281xDataRate::KHZ_800->value))->toBe(2_400_000)
        ->and(WS281xEncoding::FOUR_BITS->clock(WS281xDataRate::KHZ_800->value))->toBe(3_200_000)
        ->and(WS281xEncoding::FOUR_BITS->clock(WS281xDataRate::KHZ_400->value))->toBe(1_600_000);
});

it('says where each wire byte of a color order comes from', function (WS281xColorOrder $order, array $channels, bool $white): void {
    expect($order->channels())->toBe($channels)->and($order->hasWhite())->toBe($white);
})->with([
    [WS281xColorOrder::RGB, [0, 1, 2], false],
    [WS281xColorOrder::RBG, [0, 2, 1], false],
    [WS281xColorOrder::GRB, [1, 0, 2], false],
    [WS281xColorOrder::GBR, [1, 2, 0], false],
    [WS281xColorOrder::BRG, [2, 0, 1], false],
    [WS281xColorOrder::BGR, [2, 1, 0], false],
    [WS281xColorOrder::RGBW, [0, 1, 2, 3], true],
    [WS281xColorOrder::GRBW, [1, 0, 2, 3], true],
]);
