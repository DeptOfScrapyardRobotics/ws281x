<?php

namespace DeptOfScrapyardRobotics\Displays\WS281x\Enums;

/**
 * How one bit of a light is drawn on the bus's data line: a light reads a bit by how long the line stays high, so
 * each of its bits goes out as several bus bits, high first. The value is that number of bus bits.
 */
enum WS281xEncoding: int
{
    /** 100 for a zero and 110 for a one: at 800 kHz a 417 ns and an 833 ns high in a 1.25 µs bit. */
    case THREE_BITS = 3;

    /** 1000 for a zero and 1110 for a one: at 800 kHz a 312 ns and a 937 ns high in a 1.25 µs bit. */
    case FOUR_BITS = 4;

    /** The bus clock that carries lights read at $data_rate bits a second. */
    public function clock(int $data_rate): int
    {
        return $data_rate * $this->value;
    }

    /** One byte of a light as the bus bytes that draw it, its high bit first. */
    public function codeOf(int $byte): string
    {
        [$zero, $one] = match ($this) {
            self::THREE_BITS => [0b100, 0b110],
            self::FOUR_BITS => [0b1000, 0b1110],
        };

        $code = '';
        $pending = 0;
        $held = 0;

        // Whole bytes leave as soon as they fill, so no more than eleven bits are ever held: an int of any size takes it.
        for ($bit = 7; $bit >= 0; $bit--) {
            $pending = $pending << $this->value | (($byte >> $bit & 1) === 1 ? $one : $zero);
            $held += $this->value;

            while ($held >= 8) {
                $held -= 8;
                $code .= chr($pending >> $held & 0xFF);
                $pending &= (1 << $held) - 1;
            }
        }

        return $code;
    }
}
