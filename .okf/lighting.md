---
type: Reference
title: Lighting
description: set(), setAt(), show(), fill(), transmit() and layout(), what is sent and when.
tags: [lights, set, show, fill, transmit, layout, panel]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T03:45:00Z }
sources:
  - id: lights
    resource: src/WS281x.php
    title: WS281x
  - id: order
    resource: src/Enums/WS281xColorOrder.php
    title: WS281xColorOrder
  - id: lights-tests
    resource: tests/LightsTest.php
    title: lights tests
  - id: panel-tests
    resource: tests/PanelTest.php
    title: panel tests
---

# The colors

The lights' colors are held as four bytes a light, red, green, blue, white, in wired order. They are what was set: brightness, gamma and color order change only what a frame is drawn as ([settings](/settings.md)).[^lights]

# By number, by place

| Call | Sent |
|---|---|
| `set($light, $red, $green, $blue, $white = 0): static` | at `show()` |
| `setAt($x, $y, $red, $green, $blue, $white = 0): static` | at `show()` |
| `get($light): [red, green, blue, white]` | never |
| `show(): void` | now |
| `fill($red, $green, $blue, $white = 0): void` | now |
| `clear(): void` | now |
| `count(): int` | never |

Refused before anything is sent: a light past the string (`lightNotOnString`), a place with no light (`noLightAt`), a color outside 0 to 255 (`ensureBetween`), a white on a three-color order (`noWhiteChannel`).[^lights-tests]

# As a panel

`layout()` → `PanelLayout::BGR888`: three bytes a pixel, blue, green, red; rows top to bottom, pixels left to right. Topside's `RGB888` (DRM's, pixman's `r8g8b8`) has these bytes.

`transmit($origin_x, $origin_y, $raw_data, $frame_width = null, $frame_height = null)`:

1. Origin (0, 0) and the whole picture, or `wholeFrameOnly`. The lights are not `WindowAddressable`: the whole string streams every time.
2. `width × height × 3` bytes, or `wrongByteCount`.
3. Each light takes the three bytes at its place ([shapes](/shapes.md)); its white is set dark. A pixel with no light is dropped.
4. `show()`.

`transmitFrom($origin_x, $origin_y, $spans, …)`: the same picture as `[address, length]` spans in this process. Checked as `transmit()` is, plus no empty span; then the spans are copied in order into one ext-posi buffer of the lights' own (`memcpy()`, made at the first call, freed with the lights), read back with `posi_mem_read()`, and shown the same way. Without ext-posi it refuses (`cannotReadMemory`) before anything is sent. Pinned by `tests/TransmitFromMemoryTest.php`: memory and list give the same wire bytes, whole and a span a row.

The bytes are counted, not read. Pinned per corner and wiring, for a hand-placed shape, and for a white order.[^panel-tests]

# Drawing a frame

`present()`: for each light, for each channel in `WS281xColorOrder::channels()`, the code for that color byte from the 256 the lights hold; then quiet, data, quiet to the transport ([the wire](/wire.md)).[^order] With `display_on` false the data is every channel's code for 0.

# Related

* [shapes](/shapes.md) · [settings](/settings.md) · [the wire](/wire.md)

[^lights]: WS281x
[^order]: WS281xColorOrder
[^lights-tests]: lights tests
[^panel-tests]: panel tests
