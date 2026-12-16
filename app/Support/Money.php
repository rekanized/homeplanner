<?php

namespace App\Support;

final class Money
{
    /** Accept decimal commas and the space-grouped amounts shown in the ledger. */
    public static function normalizeInput(string $value): string
    {
        $value = str_replace(["\u{00a0}", "\u{202f}", ','], [' ', ' ', '.'], trim($value));
        if (preg_match('/^\d{1,3}(?: \d{3})+(?:\.\d{1,2})?$/D', $value)) {
            return str_replace(' ', '', $value);
        }

        return $value;
    }

    /** Keep whole kronor compact and preserve öre on amounts and totals. */
    public static function format(int|float|string|null $amount): string
    {
        $ore = (int) round((float) $amount * 100);

        return number_format($ore / 100, $ore % 100 === 0 ? 0 : 2, ',', ' ');
    }
}
