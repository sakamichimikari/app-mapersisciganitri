<?php

namespace App\Policies;

class ContactMessagePolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'ContactMessage';
    }
}
