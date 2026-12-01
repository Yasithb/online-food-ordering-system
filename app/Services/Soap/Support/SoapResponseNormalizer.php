<?php

namespace App\Services\Soap\Support;

use stdClass;

/**
 * Converts what SoapClient returns (nested stdClass objects) into plain PHP
 * arrays that controllers and Blade views can use directly.
 *
 *  - objects become associative arrays;
 *  - WSDL list wrappers ({ item: [...] }) become plain lists;
 *  - xsd:decimal values (delivered as strings) become floats.
 */
class SoapResponseNormalizer
{
    private const DECIMAL_FIELDS = [
        'price', 'unitPrice', 'subtotal', 'total', 'totalAmount', 'totalSales', 'todaySales',
        'sales', 'revenue', 'averageOrderValue', 'totalSpent',
    ];

    public static function normalize(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $value = get_object_vars($value);

            // A list wrapper: empty (no items) or only an "item" member.
            if (array_keys($value) === ['item']) {
                $items = is_array($value['item']) ? $value['item'] : [$value['item']];

                return array_map(self::normalize(...), array_values($items));
            }
        }

        if (! is_array($value)) {
            return $value;
        }

        foreach ($value as $key => $item) {
            $value[$key] = in_array($key, self::DECIMAL_FIELDS, true) && is_scalar($item)
                ? (float) $item
                : self::normalize($item);
        }

        return $value;
    }
}
