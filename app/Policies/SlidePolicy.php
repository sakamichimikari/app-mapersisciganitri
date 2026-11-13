<?php

namespace App\Policies;

class SlidePolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Slide';
    }
}
