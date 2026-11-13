<?php

namespace App\Policies;

class AchievementPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Achievement';
    }
}
