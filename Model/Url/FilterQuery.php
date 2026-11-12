<?php
/**
 * SMCstylus_ShopFilters – Parses, normalises and formats the filter values of the URL (?color=83,85).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Url;

class FilterQuery
{
    /**
     * @return int[] non-negative ids, unique, ascending
     */
    public function parse(string $raw): array
    {
        $ids = $this->ids($raw);
        sort($ids);
        return $ids;
    }

    /**
     * @param int[] $ids
     */
    public function format(array $ids): string
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);
        return implode(',', $ids);
    }

    /**
     * @param int[] $selected
     * @return int[]
     */
    public function toggle(array $selected, int $id): array
    {
        $selected = array_map('intval', $selected);
        $selected = in_array($id, $selected, true)
            ? array_diff($selected, [$id])
            : array_merge($selected, [$id]);
        $selected = array_values(array_unique($selected));
        sort($selected);
        return $selected;
    }

    /**
     * Only pass filter candidates in $query: any code missing from $allowed is dropped (and flagged as changed).
     *
     * @param array<string,mixed> $query
     * @param array<string,int[]> $allowed code => valid ids; a 'price' key enables price (its value is ignored)
     * @param string[] $singleValue codes that keep only the first valid value
     * @return array{filters: array<string,int[]|string>, changed: bool}
     */
    public function normalize(array $query, array $allowed, int $maxValues, int $maxFilters, array $singleValue): array
    {
        $filters = [];
        $changed = false;
        foreach ($query as $code => $raw) {
            $code = (string)$code;
            if (!array_key_exists($code, $allowed) || !is_string($raw) || count($filters) >= $maxFilters) {
                $changed = true;
                continue;
            }
            if ($code === 'price') {
                $price = $this->price($raw);
                $price === null ? $changed = true : $filters[$code] = $price;
                $changed = $changed || $price !== $raw;
                continue;
            }
            $ids = array_values(array_intersect($this->ids($raw), array_map('intval', $allowed[$code])));
            if (in_array($code, $singleValue, true)) {
                $ids = array_slice($ids, 0, 1);
            } else {
                sort($ids);
                $ids = array_slice($ids, 0, max(0, $maxValues));
            }
            if (!$ids) {
                $changed = true;
                continue;
            }
            $filters[$code] = $ids;
            $changed = $changed || $this->format($ids) !== $raw;
        }
        return ['filters' => $filters, 'changed' => $changed];
    }

    /**
     * @return int[] non-negative ids, unique, in the order given
     */
    private function ids(string $raw): array
    {
        $ids = [];
        foreach (explode(',', $raw) as $part) {
            $part = trim($part);
            if (ctype_digit($part)) {
                $ids[(int)$part] = (int)$part;
            }
        }
        return array_values($ids);
    }

    /**
     * "<from>-<to>"; an empty side is an open range as Magento writes it. Null when invalid.
     */
    private function price(string $raw): ?string
    {
        if (!preg_match('/^(\d*(?:\.\d+)?)-(\d*(?:\.\d+)?)$/', $raw, $m) || ($m[1] === '' && $m[2] === '')) {
            return null;
        }
        if ($m[1] !== '' && $m[2] !== '' && (float)$m[1] > (float)$m[2]) {
            return null;
        }
        $side = static fn(string $v): string => $v === ''
            ? ''
            : rtrim(rtrim(number_format(round((float)$v, 2), 2, '.', ''), '0'), '.');
        return $side($m[1]) . '-' . $side($m[2]);
    }
}
