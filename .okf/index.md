---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/ws281x Knowledge Bundle

Package knowledge for `dept-of-scrapyard-robotics/ws281x` (WS281x / SK6812 addressable LED driver, v0.7.x).
Read this index first; open only the concepts needed for the task.

**Trust rule:** Prefer `status: stable`. Treat `deprecated` as historical only. New agent-written concepts stay `status: draft` until a human verifies them.
**Placement:** Package-root `.okf/` only — never under `src/`.
**Links:** Concept cross-links use paths relative to each file.
**Scope:** This package’s LED shapes, Circuits catalog registration, and profiles. Registry semantics live in `scrapyard-io/gpio-framework`. LED contracts live in `scrapyard-io/waveforms`.
**Dist note:** `.okf/` and root `AGENTS.md` are `export-ignore` in `.gitattributes`.

# Orientation

* [Package (0.7)](orientation/package.md) - Composer identity, namespace, provider, dependencies.

# Core

* [WS281x LEDs](core/ws281x.md) - Abstract shape, SPI transport, Waveforms LED contracts.
* [Circuits integration](core/circuits.md) - Catalog slugs, make-profile, provider wiring.

# Log

* [Directory update log](log.md)
