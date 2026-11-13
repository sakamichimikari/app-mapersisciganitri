<?php

namespace App\Policies;

class PostPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Post';
    }
}
