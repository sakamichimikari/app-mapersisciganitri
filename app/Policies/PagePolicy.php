<?php

namespace App\Policies;

class PagePolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Page';
    }
}
