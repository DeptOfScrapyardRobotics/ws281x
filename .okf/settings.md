---
type: Reference
title: Lights settings
description: Properties and the setters behind them — display, brightness, gamma, color order — and what a refused frame leaves behind.
tags: [settings, properties, brightness, gamma, order, display]
status: draft
generated: { by: claude-fable/5.2, at: 2026-12-20T03:45:00Z }
sources:
  - id: api
    resource: src/Concerns/WS281xAPI.php
    title: WS281xAPI
  - id: lights
    resource: src/WS281x.php
    title: WS281x::codesFor()
  - id: tests
    resource: tests/SettingsTest.php
    title: settings tests
---

# Properties

`settings()` maps each key to its setter; `__get` and `__set` read that one map.[^api]

| Key | Setter | Type |
|---|---|---|
| `display_on` | `setDisplay`, `displayOn`, `displayOff` | bool |
| `brightness` | `setBrightness` | int, 0 to 255 |
| `gamma` | `setGamma` | float, above 0 |
| `order` | `setColorOrder` | `WS281xColorOrder` |

Any other name → `invalidProperty`. Size and the rest: `width()`, `height()`, `count()`, `config()->get()`.

A setter sends a frame drawn with the new value, then keeps the value. A frame the bus refuses throws and leaves the old value, and the next `show()` draws with it. Reads never touch the lights: they answer nothing.[^tests]

# Display

Off sends every light dark and keeps the colors; on sends them back. While off, `show()`, `fill()` and `transmit()` still take colors and still send dark lights. A boot is `setDisplay(true)` over colors that are all dark.

# Brightness and gamma

Both live in the 256 codes a frame is drawn from, one for each value a color byte can have:[^lights]

`level = round(255 × (value ÷ 255) ^ gamma × brightness ÷ 255)`

A change rebuilds the 256 codes once; drawing a frame costs the same at any brightness. `get()` answers what was set, not the level sent.

| `brightness` | 255, 128, 1 are sent as |
|---|---|
| 255 | 255, 128, 1 |
| 128 | 128, 64, 1 |
| 64 | 64, 32, 0 |
| 0 | 0, 0, 0 |

Gamma 2.0 sends 128 as 64. Gamma 1.0, the default, sends colors as given.

# Color order

`WS281xColorOrder`: `RGB`, `RBG`, `GRB` (default), `GBR`, `BRG`, `BGR`, `RGBW`, `GRBW`. `channels()` says which of red, green, blue, white each wire byte is. A change sends the same colors in the new order. A white set under a four-color order is kept and not sent under a three-color one; setting a white under a three-color order is refused.

# Related

* [lighting](/lighting.md) · [the wire](/wire.md)

[^api]: WS281xAPI
[^lights]: WS281x::codesFor()
[^tests]: settings tests
