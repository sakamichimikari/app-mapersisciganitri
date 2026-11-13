<?php

namespace App\Policies;

class ExtracurricularPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Extracurricular';
    }
}
