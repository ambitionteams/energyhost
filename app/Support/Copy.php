<?php

namespace App\Support;

use App\Services\Pricing\PricingService;
use Illuminate\Support\HtmlString;

/**
 * Renders page copy from config/energyhost.php.
 *
 * Tokens (so no price is ever typed into copy):
 *   {price:SLUG}       per-month price of a plan in the active currency
 *   {price:SLUG:year}  the plan's yearly total
 *   {tld:TLD}          first-year registration price of a TLD
 * The default brand name "EnergyHost" follows the brand set in /admin/settings.
 *
 * Copy::text() returns plain text (titles, meta tags, attributes).
 * Copy::html() escapes the copy and prints prices as live <span class="price" data-amounts> elements,
 * so the currency switcher re-renders them without a reload.
 */
class Copy
{
    private const TOKEN = '/\{(price|tld):([a-z0-9.\-]+)(?::(year))?\}/';

    public static function text(?string $copy): string
    {
        $pricing = app(PricingService::class);

        return self::brand(preg_replace_callback(self::TOKEN, function (array $m) use ($pricing) {
            [$value] = self::resolve($pricing, $m);

            return $pricing->format($value);
        }, (string) $copy));
    }

    public static function html(?string $copy): HtmlString
    {
        $pricing = app(PricingService::class);
        $parts = preg_split(self::TOKEN, (string) $copy, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        // preg_split with 3 capture groups yields: text, kind, key, suffix, text, ...
        for ($i = 0; $i < count($parts); $i += 4) {
            $out .= e(self::brand($parts[$i]));
            if (! isset($parts[$i + 1])) {
                break;
            }
            [$value, $amounts] = self::resolve($pricing, [null, $parts[$i + 1], $parts[$i + 2], $parts[$i + 3] ?? null]);
            $out .= '<span class="price" data-amounts=\''.e(json_encode($amounts)).'\'>'.e($pricing->format($value)).'</span>';
        }

        return new HtmlString($out);
    }

    /** "**10 GB** NVMe storage" -> "<b>10 GB</b> NVMe storage" (escaped first). */
    public static function bold(?string $copy): HtmlString
    {
        return new HtmlString(preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', e(self::brand((string) $copy))));
    }

    /** @return array{0: ?float, 1: array<string, float|null>} value in the active currency + amounts per currency */
    private static function resolve(PricingService $pricing, array $m): array
    {
        [, $kind, $key] = $m;
        if ($kind === 'tld') {
            return [$pricing->tldPrice($key), $pricing->tldAmounts($key)];
        }
        $yearly = ($m[3] ?? null) === 'year';
        $cycle = $yearly ? 'annually' : null;
        $field = $yearly ? 'price' : 'per_unit';

        return [$pricing->quote($key, $cycle)[$field] ?? null, $pricing->amounts($key, $cycle, $field)];
    }

    private static function brand(string $text): string
    {
        $brand = (string) config('ambition.brand');

        return $brand !== '' && $brand !== 'EnergyHost' ? str_replace('EnergyHost', $brand, $text) : $text;
    }
}
