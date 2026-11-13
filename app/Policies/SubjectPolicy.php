<?php

namespace App\Policies;

class SubjectPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Subject';
    }
}
