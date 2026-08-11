# Agent guidelines — dept-of-scrapyard-robotics/ws281x

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from Composer dist via `.gitattributes` `export-ignore`).

Before changing this package or advising on WS281x architecture:

1. Read [`.okf/index.md`](.okf/index.md) first (progressive disclosure).
2. Open only the linked concepts needed for the task.
3. Prefer `status: stable`. Treat `deprecated` as historical only. New agent-written concepts stay `status: draft` until a human verifies them.
4. When you learn something durable about **this package**, update the affected `.okf` concept(s) and append `.okf/log.md`.
5. Keep the `.okf` bundle at the **package root** only — do not nest extra `.okf` folders under `src/`.
6. Circuits registry semantics belong in `scrapyard-io/gpio-framework`’s `.okf`. LED contracts belong in `scrapyard-io/waveforms`.

## Package rules (quick) — 0.7.x

- Composer: `dept-of-scrapyard-robotics/ws281x` **0.7.0**. Namespace `DeptOfScrapyardRobotics\Actuators\WS281x\`.
- Requires leaf components (not kitchen-sink frameworks): `fabricate/nuts-and-bolts`, `gpio/circuits`, `gpio/contracts`, `gpio/spi`, `waveforms/contracts`.
- Provider: `WS281xServiceProvider` at package root. Catalog slugs `ws281x-strip|jewel|ring|grid` (not the old `w281x-*` typo). Command `ws281x:make-profile`.
- Abstract `WS281x` implements Waveforms `LEDShape`; shapes implement `LEDStrip` / `LEDRing` / `LEDJewel` / `LEDGrid`. No tubes `LEDMatrixDisplay` on `LedGrid` (RGBMatrix deferred).
- GeneralPurposeIO Circuit attributes + MagicAlias only. Exception extends Waveforms `ActuatorException`. Enums string/int-backed, FULLY UPPERCASE cases; no class constants; prefer `is_null`.
