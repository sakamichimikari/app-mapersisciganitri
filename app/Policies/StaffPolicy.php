<?php

namespace App\Policies;

class StaffPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Staff';
    }
}
