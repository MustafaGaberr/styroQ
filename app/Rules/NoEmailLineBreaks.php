<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Http\Request;

final class NoEmailLineBreaks implements Rule
{
    private bool $originalHadLineBreak;

    public function __construct(Request $request)
    {
        $this->originalHadLineBreak = $request->attributes->getBoolean('email_contains_line_break');
    }

    public function passes($attribute, $value): bool
    {
        return !$this->originalHadLineBreak
            && (!is_string($value) || strpbrk($value, "\r\n") === false);
    }

    public function message(): string
    {
        return __('validation.email');
    }
}
