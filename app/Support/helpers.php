<?php

/*
| Small view helpers. Loaded through the "files" autoload entry in composer.json.
*/

if (! function_exists('money')) {
    /** Format an amount in Sri Lankan Rupees, e.g. "LKR 1,250.00". */
    function money(mixed $amount): string
    {
        return 'LKR '.number_format((float) $amount, 2);
    }
}

if (! function_exists('food_image')) {
    /**
     * Public URL of a food image, or null when the item has no image.
     * Paths are stored relative to the public folder, e.g.
     * "images/foods/chicken-kottu.jpg" or "storage/foods/abc123.jpg".
     */
    function food_image(?string $path): ?string
    {
        return $path ? asset($path) : null;
    }
}

if (! function_exists('food_emoji')) {
    /** A fitting emoji for a category or food name (used for placeholders). */
    function food_emoji(?string $name): string
    {
        $name = strtolower((string) $name);

        $map = [
            'biryani' => '🍛', 'rice' => '🍚', 'kottu' => '🥘', 'burger' => '🍔', 'pizza' => '🍕',
            'juice' => '🍊', 'beverage' => '🥤', 'drink' => '🥤', 'coffee' => '☕', 'tea' => '🍵',
            'dessert' => '🍰', 'cake' => '🍰', 'ice' => '🍨', 'noodle' => '🍜', 'pasta' => '🍝',
            'salad' => '🥗', 'soup' => '🍲', 'chicken' => '🍗', 'sea' => '🍤', 'fish' => '🐟',
            'sandwich' => '🥪', 'bread' => '🥖', 'roti' => '🫓', 'snack' => '🍟', 'short' => '🥟',
        ];

        foreach ($map as $keyword => $emoji) {
            if (str_contains($name, $keyword)) {
                return $emoji;
            }
        }

        return '🍽️';
    }
}

if (! function_exists('food_icon')) {
    /** Material Icons ligature name for a category or food name. */
    function food_icon(?string $name): string
    {
        $name = strtolower((string) $name);

        $map = [
            'biryani' => 'rice_bowl', 'rice' => 'rice_bowl', 'kottu' => 'ramen_dining', 'noodle' => 'ramen_dining',
            'burger' => 'lunch_dining', 'pizza' => 'local_pizza', 'beverage' => 'local_cafe', 'juice' => 'local_bar',
            'drink' => 'local_cafe', 'coffee' => 'coffee', 'tea' => 'emoji_food_beverage', 'dessert' => 'cake',
            'cake' => 'cake', 'ice' => 'icecream', 'salad' => 'eco', 'soup' => 'soup_kitchen', 'chicken' => 'kebab_dining',
            'sea' => 'set_meal', 'fish' => 'set_meal', 'sandwich' => 'bakery_dining', 'bread' => 'bakery_dining',
            'snack' => 'tapas', 'short' => 'tapas',
        ];

        foreach ($map as $keyword => $icon) {
            if (str_contains($name, $keyword)) {
                return $icon;
            }
        }

        return 'restaurant';
    }
}

if (! function_exists('status_color')) {
    /** Bootstrap contextual colour for an order or payment status. */
    function status_color(?string $status): string
    {
        return match ($status) {
            'Pending' => 'warning',
            'Confirmed' => 'info',
            'Preparing' => 'primary',
            'Ready' => 'purple',
            'Completed', 'Paid' => 'success',
            'Cancelled' => 'danger',
            default => 'secondary',
        };
    }
}

if (! function_exists('status_icon')) {
    function status_icon(?string $status): string
    {
        return match ($status) {
            'Pending' => 'bi-hourglass-split',
            'Confirmed' => 'bi-check2-circle',
            'Preparing' => 'bi-fire',
            'Ready' => 'bi-bag-check',
            'Completed' => 'bi-emoji-smile',
            'Cancelled' => 'bi-x-circle',
            default => 'bi-circle',
        };
    }
}

if (! function_exists('pretty_xml')) {
    /** Indent an XML document for display (used by the SOAP inspector). */
    function pretty_xml(?string $xml): string
    {
        $xml = trim((string) $xml);
        if ($xml === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->preserveWhiteSpace = false;
        $document->formatOutput = true;

        return @$document->loadXML($xml) ? trim($document->saveXML()) : $xml;
    }
}
