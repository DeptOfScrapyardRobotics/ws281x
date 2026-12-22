---
type: Runbook
title: Hardware smoke
description: Proving the lights on a real string with a scratch script booted through the real provider, and what to watch them do.
tags: [hardware, smoke, raspberry-pi, ft232h, spi]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T06:40:00Z }
sources:
  - id: factory
    resource: src/Concerns/ConjuresOverSPI.php
    title: ConjuresOverSPI
  - id: wire
    resource: src/Enums/WS281xEncoding.php
    title: WS281xEncoding
---

# Rule

The Pest suite stays hardware-free. Lights are proven by scratch scripts outside the repo, never committed. Someone watches the lights: a run with no eyes on it proves only that the bus took the bytes. The lights answer nothing, so nothing but eyes can tell.

# Bench

| Lights | Bus | Driver | Watched |
|---|---|---|---|
| The 4 WS2812 case lights of a SunFounder Pironman 5 Max, a strip of 4, on its IO board's GPIO10 jumper; Raspberry Pi 5 (`pi5`), PHP 8.4.28 ZTS | spidev0.0 | `native` | 2026-12-20, Angel: checks 1 to 6 and 8 as written, `FOUR_BITS`, `latch_us` 300, order `GRB` |
| A 32×8 WS2812B matrix, serpentine columns from the top left, on a Raspberry Pi 5 (`pi5`), PHP 8.4.28 ZTS | spidev0.0 | `native` | 2026-12-20, Angel: boot, fills, first and last light, the walk, brightness, display off and on, the four corners by `setAt()`, a `transmit()` picture, and a minute of frames, all as written, at `brightness` 32 |

The Pi's kernel `mipi-dbi-spi` display overlay shares that bus's data-out pin, and was off for the run. A hand-placed shape, `THREE_BITS` and a white channel have not been watched.

Wiring: the first light's data-in on the bus's data-out (MOSI); clock and chip select not wired to the lights; no other device's traffic on that bus.

# Scratch project

A Composer project outside the repo: this package, the framework's `gpio/*` components and the adapter by path repository, pinned as the [testing](/runbooks/testing.md) workbench has them. A container with `config`, `circuit` and `gpio.spi`, then this package's provider, then `app('circuit')->conjure('ws281x')`.[^factory] Announce each run with `say` before the lights change. Remove the copy from the board after.

# Checks

Each is watched, and each names what a wrong result looks like.

1. `conjure()`: every light dark. Lights left lit: the frame was not taken.
2. `fill()` red, then green, then blue: the color named. Two colors swapped: the `order` is another.
3. `set(0, …)` white and `show()`: the first light only, steady white. A wrong color on light 0, or flicker: the bit times do not suit these lights; try the other `encoding` ([the wire](/wire.md)).[^wire]
4. `set(count − 1, …)` and `show()`: the last light only. A light before it lit: the count is wrong. Nothing lit, or the far lights wrong while the near ones are right: the frame was cut on the way, which is the adapter's to answer.
5. One light at a time from 0 to the last, 50 ms apart: a single light walking the string in wired order, none skipped.
6. `brightness` 255, 64, 0, 255: dimmer, dark, back. `display_on` false, then true: dark, then the same colors back.
7. On a matrix: `setAt(0, 0, …)`, then each other corner, then `transmit()` of a picture with a red top row and a green left column. A corner or an edge in the wrong place: `corner` or `wiring` is another ([shapes](/shapes.md)).
8. A frame every 20 ms for a minute: no light flickers and none holds a wrong color.

What was watched goes in the bench table and [log.md](/log.md), with the encoding and `latch_us` it ran at.

# Related

* [the wire](/wire.md) · [connecting](/connecting.md) · [shapes](/shapes.md)

[^factory]: ConjuresOverSPI
[^wire]: WS281xEncoding
