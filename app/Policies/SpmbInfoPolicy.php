<?php

namespace App\Policies;

class SpmbInfoPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'SpmbInfo';
    }
}
