<?php

namespace App\Support;

use Normalizer;

/**
 * Canonical form of a supplier model number or SKU, shared by every catalog
 * pipeline so that they agree on which product a code refers to.
 */
class ModelCode
{
    /**
     * Folds compatibility characters (e.g. full-width letters), removes all whitespace and
     * the bidirectional marks Arabic spreadsheets insert, and ignores letter case.
     */
    public static function normalize(string $code): string
    {
        $code = Normalizer::normalize($code, Normalizer::FORM_KC) ?: $code;

        return mb_strtoupper(preg_replace('/[\s\x{200e}\x{200f}\x{202a}-\x{202e}]+/u', '', $code) ?? $code);
    }
}
