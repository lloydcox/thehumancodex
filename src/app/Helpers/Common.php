<?php

namespace App\Helpers;


/**
 * Provides common helper functions for the application.
 */
class Common
{
    /**
     * Generate a URL-friendly "slug" from a given string.
     *
     * This method converts a string by replacing non-letter and non-digit
     * characters with hyphens, removing unwanted characters, trimming,
     * removing duplicate hyphens, and converting to lowercase.
     *
     * @param string $text The input string to slugify.
     * @return string The resulting slug. Returns 'n-a' if the result is empty.
     */
    public function slugify(string $text): string
    {
        // replace non letter or digits by -
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);

        // transliterate
        // $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);

        // remove unwanted characters
        $text = preg_replace('~[^-\w]+~', '', $text);

        // trim
        $text = trim($text, '-');

        // remove duplicate -
        $text = preg_replace('~-+~', '-', $text);

        // lowercase
        $text = strtolower($text);

        if (empty($text)) {
            return 'n-a';
        }

        return $text;
    }
}