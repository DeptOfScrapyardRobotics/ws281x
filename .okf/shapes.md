---
type: Reference
title: Shapes
description: WS281xShape — grids by corner and wiring, lights placed by hand, how a picture reaches the lights.
tags: [shape, matrix, serpentine, ring, map]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T03:45:00Z }
sources:
  - id: shape
    resource: src/WS281xShape.php
    title: WS281xShape
  - id: config
    resource: src/WS281xConfiguration.php
    title: WS281xConfiguration
  - id: tests
    resource: tests/ShapeTest.php
    title: shape tests
---

# What a shape is

The lights are one string, numbered in the order the data reaches them. A picture is rows of pixels. `WS281xShape` is the table between them: `places[light]` = `y × width + x`.[^shape] `transmit()` and `setAt()` read it; nothing else knows where a light sits.

The configuration builds it: `map` given → `mapped()`, else `grid()` from `width`, `height`, `corner`, `wiring`.[^config]

# Grids

`grid($width, $height, WS281xCorner $corner, WS281xWiring $wiring)`. A strip is a grid one row high.

| `WS281xCorner` | First light |
|---|---|
| `TOP_LEFT` (default), `TOP_RIGHT`, `BOTTOM_LEFT`, `BOTTOM_RIGHT` | in that corner of the picture |

| `WS281xWiring` | From there the string runs |
|---|---|
| `ROWS` (default) | row after row, every row the same way |
| `SERPENTINE_ROWS` | row after row, each row back the way the last came |
| `COLUMNS` | column after column, every column the same way |
| `SERPENTINE_COLUMNS` | column after column, each column back the way the last came |

A 3×2 picture's places are `0 1 2` over `3 4 5`. Pinned:[^tests]

| Corner, wiring | `places` |
|---|---|
| top left, rows | 0 1 2 3 4 5 |
| top left, rows back and forth | 0 1 2 5 4 3 |
| top left, columns back and forth | 0 3 4 1 2 5 |
| bottom left, columns back and forth | 3 0 1 4 5 2 |
| bottom right, rows back and forth | 5 4 3 0 1 2 |

Every corner with every wiring gives each place exactly one light.

# Placed by hand

`mapped($width, $height, $map)`: `[x, y]` for each light in wired order. A place may hold no light; none may hold two. Refused: no lights, a light that is not two whole numbers, one outside the picture, a place given twice.

A ring of four in a 3×3 picture, clockwise from the top: `[[1, 0], [2, 1], [1, 2], [0, 1]]` → `places` 1 5 7 3. A picture sent to it lights each light with the pixel under it and drops the other five.

`lightAt($x, $y)` → the light there, or null.

# Related

* [lighting](/lighting.md)

[^shape]: WS281xShape
[^config]: WS281xConfiguration
[^tests]: shape tests
