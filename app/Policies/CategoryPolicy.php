<?php

namespace App\Policies;

class CategoryPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Category';
    }
}
