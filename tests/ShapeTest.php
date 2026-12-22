<?php

use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xCorner;
use DeptOfScrapyardRobotics\Displays\WS281x\Enums\WS281xWiring;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xException;
use DeptOfScrapyardRobotics\Displays\WS281x\WS281xShape;

/*
| A 3×2 picture's places, counted row by row:
|   0 1 2
|   3 4 5
*/
it('places a grid\'s lights from its corner, the way the string runs', function (WS281xCorner $corner, WS281xWiring $wiring, array $places): void {
    expect(WS281xShape::grid(3, 2, $corner, $wiring)->places)->toBe($places);
})->with([
    'top left, rows' => [WS281xCorner::TOP_LEFT, WS281xWiring::ROWS, [0, 1, 2, 3, 4, 5]],
    'top left, rows back and forth' => [WS281xCorner::TOP_LEFT, WS281xWiring::SERPENTINE_ROWS, [0, 1, 2, 5, 4, 3]],
    'top left, columns' => [WS281xCorner::TOP_LEFT, WS281xWiring::COLUMNS, [0, 3, 1, 4, 2, 5]],
    'top left, columns back and forth' => [WS281xCorner::TOP_LEFT, WS281xWiring::SERPENTINE_COLUMNS, [0, 3, 4, 1, 2, 5]],
    'top right, rows' => [WS281xCorner::TOP_RIGHT, WS281xWiring::ROWS, [2, 1, 0, 5, 4, 3]],
    'top right, rows back and forth' => [WS281xCorner::TOP_RIGHT, WS281xWiring::SERPENTINE_ROWS, [2, 1, 0, 3, 4, 5]],
    'bottom left, rows' => [WS281xCorner::BOTTOM_LEFT, WS281xWiring::ROWS, [3, 4, 5, 0, 1, 2]],
    'bottom left, columns back and forth' => [WS281xCorner::BOTTOM_LEFT, WS281xWiring::SERPENTINE_COLUMNS, [3, 0, 1, 4, 5, 2]],
    'bottom right, rows back and forth' => [WS281xCorner::BOTTOM_RIGHT, WS281xWiring::SERPENTINE_ROWS, [5, 4, 3, 0, 1, 2]],
    'bottom right, columns' => [WS281xCorner::BOTTOM_RIGHT, WS281xWiring::COLUMNS, [5, 2, 4, 1, 3, 0]],
]);

it('gives every place of a grid exactly one light', function (WS281xCorner $corner, WS281xWiring $wiring): void {
    $places = WS281xShape::grid(5, 4, $corner, $wiring)->places;
    sort($places);

    expect($places)->toBe(range(0, 19));
})->with(WS281xCorner::cases())->with(WS281xWiring::cases());

it('is a strip when it is one row high', function (): void {
    $strip = WS281xShape::grid(8, 1);

    expect($strip->places)->toBe(range(0, 7))
        ->and($strip->count())->toBe(8)
        ->and($strip->lightAt(5, 0))->toBe(5)
        ->and($strip->lightAt(8, 0))->toBeNull()
        ->and($strip->lightAt(0, 1))->toBeNull()
        ->and($strip->lightAt(-1, 0))->toBeNull();
});

it('finds the light at a column and row', function (): void {
    $matrix = WS281xShape::grid(3, 2, WS281xCorner::TOP_LEFT, WS281xWiring::SERPENTINE_ROWS);

    expect([$matrix->lightAt(0, 0), $matrix->lightAt(2, 0), $matrix->lightAt(2, 1), $matrix->lightAt(0, 1)])->toBe([0, 2, 3, 5]);
});

it('places lights by hand, leaving places empty', function (): void {
    // four lights at the middle of each edge of a 3×3 picture, clockwise from the top
    $ring = WS281xShape::mapped(3, 3, [[1, 0], [2, 1], [1, 2], [0, 1]]);

    expect($ring->places)->toBe([1, 5, 7, 3])
        ->and($ring->count())->toBe(4)
        ->and($ring->lightAt(2, 1))->toBe(1)
        ->and($ring->lightAt(1, 1))->toBeNull()
        ->and($ring->lightAt(0, 0))->toBeNull();
});

it('refuses a map it cannot place', function (array $map, string $message): void {
    expect(fn () => WS281xShape::mapped(3, 3, $map))->toThrow(WS281xException::class, $message);
})->with([
    'no lights' => [[], 'must place at least one'],
    'one number' => [[[1]], 'Light 0 of the map needs its column and row'],
    'not numbers' => [[[0, 0], ['a', 1]], 'Light 1 of the map needs its column and row'],
    'not a pair' => [[[0, 0], 4], 'Light 1 of the map needs its column and row'],
    'past the right edge' => [[[3, 0]], 'Light 0 of the map sits at (3, 0), outside the 3×3 picture'],
    'above the top' => [[[0, 0], [1, -1]], 'Light 1 of the map sits at (1, -1), outside the 3×3 picture'],
    'a place twice' => [[[1, 1], [0, 0], [1, 1]], 'Light 2 of the map sits at (1, 1), where another light already is'],
]);
