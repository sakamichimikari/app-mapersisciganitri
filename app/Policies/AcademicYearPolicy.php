<?php

namespace App\Policies;

class AcademicYearPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'AcademicYear';
    }
}
