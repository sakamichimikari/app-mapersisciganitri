<?php

namespace App\Policies;

class SchoolProfilePolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'SchoolProfile';
    }
}
