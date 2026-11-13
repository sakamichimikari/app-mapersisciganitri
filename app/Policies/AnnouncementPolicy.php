<?php

namespace App\Policies;

class AnnouncementPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Announcement';
    }
}
