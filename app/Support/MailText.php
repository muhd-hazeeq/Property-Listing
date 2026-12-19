<?php

namespace App\Support;

/**
 * Laravel's email template escapes HTML but still reads Markdown, so text
 * typed by users could add links or images to our emails, e.g. a listing
 * titled "[Claim your refund](https://...)". This makes it plain text.
 */
class MailText
{
    public static function plain(string $text): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text));

        // A backslash makes Markdown show the next character as it is. These
        // mean something anywhere: links, images, bold, code. Only what is
        // needed, as the plain-text version of the email shows the backslashes.
        $text = preg_replace('/([\\\\`*_\[\]])/', '\\\\$1', $text);

        // These only mean something at the start: headings, lists, lines.
        return preg_replace('/^(\d*)([#+\-=~.)])/', '$1\\\\$2', $text);
    }
}
