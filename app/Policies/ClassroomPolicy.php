<?php

namespace App\Policies;

class ClassroomPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Classroom';
    }
}
