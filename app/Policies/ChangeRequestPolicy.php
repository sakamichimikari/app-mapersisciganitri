<?php

namespace App\Policies;

class ChangeRequestPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'ChangeRequest';
    }
}
