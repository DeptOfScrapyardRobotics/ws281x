---
type: Reference
title: The wire
description: How a light's bit is drawn as bus bits, the two encodings, the quiet around a frame, what a frame costs.
tags: [encoding, timing, spi, latch, frame]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T03:45:00Z }
sources:
  - id: encoding
    resource: src/Enums/WS281xEncoding.php
    title: WS281xEncoding
  - id: transport
    resource: src/Transports/WS281xSPITransport.php
    title: WS281xSPITransport
  - id: lights
    resource: src/WS281x.php
    title: WS281x::present()
  - id: tests
    resource: tests/EncodingTest.php
    title: encoding tests
  - id: datasheet
    resource: https://www.tme.com/Document/d87a66dbfac3d345a0fb7c8b6f8618b6/WS2812B-2121-V6_V1.0_EN.pdf
    title: Worldsemi WS2812B V6 datasheet
---

# A bit

A light reads a bit by how long its data line is high inside one bit time: short for a zero, long for a one. An SPI bus cannot hold a line for a chosen time, but it sends bus bits at a steady clock, so each bit of a light goes out as several bus bits, high first.[^encoding]

| `WS281xEncoding` | Zero, one | Bus clock at 800 kHz | High of a zero, of a one | Bus bytes a color byte |
|---|---|---|---|---|
| `FOUR_BITS` (default) | `1000`, `1110` | 3.2 MHz | 312 ns, 937 ns | 4 |
| `THREE_BITS` | `100`, `110` | 2.4 MHz | 417 ns, 833 ns | 3 |

Bus clock = data rate × the case's value: `clock()`. `codeOf($byte)` draws one color byte, high bit first; pinned byte for byte, and every byte read back from its own drawing.[^tests]

What the lights ask for, by datasheet revision:[^datasheet]

| | High of a zero | High of a one | Low before a frame is taken |
|---|---|---|---|
| WS2812B, earlier sheets | 0.4 µs ± 150 ns | 0.85 µs ± 150 ns | above 50 µs |
| WS2812B V5 / V6 | 220 to 380 ns | 580 ns to 1 µs | above 280 µs |

`FOUR_BITS` at 800 kHz is inside both rows. `THREE_BITS` is inside the earlier row; its 417 ns zero is past the later row's 380 ns.

An adapter that cannot make the asked clock runs at the nearest one below it (`microscrap/scrapyard-ftdi`: 30 MHz over a whole number), and every time in the table stretches by the same ratio.

# A frame

`quiet` + every light's coded bytes + `quiet`, as one write in one transaction.[^lights]

- `quiet` is zero bytes: the line held low for at least `latch_us` (default 300) at the bus clock. `WS281xSPITransport::quiet()` counts them in whole numbers, the clock taken in kHz rounded up, so the count is never short and is the same on a 32-bit PHP.[^transport] 300 µs: 120 bytes at 3.2 MHz, 90 at 2.4 MHz.
- A coded byte is never zero, so the lights' data and the quiet cannot be mistaken for each other.
- Lights' bytes: lights × channels (3, or 4 with a white) × the encoding's value.

| Lights | `FOUR_BITS`, three colors | Time on the wire at 3.2 MHz |
|---|---|---|
| 8 | 96 + 240 = 336 bytes | 0.84 ms |
| 60 | 720 + 240 = 960 bytes | 2.4 ms |
| 256 | 3 072 + 240 = 3 312 bytes | 8.3 ms |

One write means one segment of one `Transaction`: the package never cuts a frame. How a bus carries a write of that length is the adapter's own business ([hardware smoke](/runbooks/hardware-smoke.md) watches a full string).

# Related

* [lighting](/lighting.md) · [connecting](/connecting.md)

[^encoding]: WS281xEncoding
[^transport]: WS281xSPITransport
[^lights]: WS281x::present()
[^tests]: encoding tests
[^datasheet]: Worldsemi WS2812B V6 datasheet
