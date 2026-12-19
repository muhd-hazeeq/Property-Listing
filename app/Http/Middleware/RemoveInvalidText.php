<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Removes null bytes and broken characters from everything people send.
 * Normal typing never contains them, but bots do, and PostgreSQL refuses
 * such text with an error.
 */
class RemoveInvalidText extends TransformsRequest
{
    protected function transform($key, $value)
    {
        return is_string($value) ? str_replace("\0", '', mb_scrub($value, 'UTF-8')) : $value;
    }
}
