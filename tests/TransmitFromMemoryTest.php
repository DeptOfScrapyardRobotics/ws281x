<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xColorOrder;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;

/** A picture's bytes in an ext-posi buffer, as a muxer's frame would be: blue n, green n + 100, red n + 200 for pixel n. */
function ws281xPictureInMemory(int $pixels): array
{
    $bytes = pack('C*', ...array_merge(...array_map(fn (int $pixel): array => [$pixel, $pixel + 100, $pixel + 200], range(0, $pixels - 1))));
    $address = posi_mem_alloc(strlen($bytes));
    posi_mem_write($address, $bytes);

    return [$address, strlen($bytes), array_values(unpack('C*', $bytes))];
}

it('sends a picture in memory exactly as it sends the same picture as a list', function (array $panel, int $pixels): void {
    [$address, $length, $list] = ws281xPictureInMemory($pixels);
    [$from_memory, $memory_bus] = ws281xLights($panel);
    [$from_list, $list_bus] = ws281xLights($panel);

    $from_memory->transmitFrom(0, 0, [[$address, $length]]);
    $from_list->transmit(0, 0, $list);

    expect($memory_bus->writes)->toHaveCount(1)
        ->and($memory_bus->writes)->toBe($list_bus->writes)
        ->and($from_memory->get(1))->toBe($from_list->get(1));

    posi_mem_free($address);
})->with([
    'a strip' => [['width' => 3, 'order' => WS281xColorOrder::RGB], 3],
    'a matrix wired back and forth' => [['width' => 3, 'height' => 2, 'wiring' => WS281xWiring::SERPENTINE_ROWS], 6],
])->skip(! function_exists('posi_mem_alloc'), 'ext-posi is not loaded');

it('gathers a picture given a span a row, in order', function (): void {
    [$address, $length, $list] = ws281xPictureInMemory(6);
    [$from_rows, $rows_bus] = ws281xLights(['width' => 3, 'height' => 2]);
    [$from_list, $list_bus] = ws281xLights(['width' => 3, 'height' => 2]);

    $from_rows->transmitFrom(0, 0, [[$address, 9], [$address + 9, 9]]);
    $from_list->transmit(0, 0, $list);

    expect($rows_bus->writes)->toBe($list_bus->writes);

    posi_mem_free($address);
})->skip(! function_exists('posi_mem_alloc'), 'ext-posi is not loaded');

it('takes a whole picture in memory only, counted before anything is read or sent', function (array $call, string $message): void {
    [$lights, $spi] = ws281xLights(['width' => 4, 'height' => 2]);

    expect(fn () => $lights->transmitFrom(...$call))->toThrow(WS281xException::class, $message)
        ->and($spi->writes)->toBe([]);
})->with([
    'an origin across' => [[1, 0, [[0x1000, 24]]], 'a whole picture at a time, and were given 4×2 at (1, 0)'],
    'a narrower window' => [[0, 0, [[0x1000, 12]], 2, 2], 'a whole picture at a time, and were given 2×2 at (0, 0)'],
    'too few bytes' => [[0, 0, [[0x1000, 12], [0x2000, 9]]], 'need 24 bytes for their picture, three a pixel, and were given 21'],
    'too many bytes' => [[0, 0, [[0x1000, 25]]], 'need 24 bytes for their picture, three a pixel, and were given 25'],
    'an empty span' => [[0, 0, [[0x1000, 24], [0x2000, 0]]], 'must hold at least one byte, and was given 0'],
]);

it('says it cannot read memory without ext-posi', function (): void {
    [$lights, $spi] = ws281xLights(['width' => 1]);

    expect(fn () => $lights->transmitFrom(0, 0, [[0x1000, 3]]))->toThrow(WS281xException::class, 'through ext-posi, and it is not loaded')
        ->and($spi->writes)->toBe([]);
})->skip(function_exists('posi_mem_alloc'), 'ext-posi is loaded here');
