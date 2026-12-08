<?php
/** Minimal isolated helper used by GPL transports. */
namespace Anar\Login\Vendor\Wsms;
defined('ABSPATH') || exit;
final class Helper {
    public static function removeNumbersPrefix($prefixes, $numbers) {
        return array_map(static function ($number) use ($prefixes) {
            foreach ((array) $prefixes as $prefix) {
                if (0 === strpos($number, (string) $prefix)) return substr($number, strlen((string) $prefix));
            }
            return $number;
        }, (array) $numbers);
    }
}
