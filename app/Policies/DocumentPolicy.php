<?php

namespace App\Policies;

class DocumentPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Document';
    }
}
