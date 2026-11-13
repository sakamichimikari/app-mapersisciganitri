<?php

namespace App\Policies;

class AlbumPolicy extends ContentPolicy
{
    protected function subject(): string
    {
        return 'Album';
    }
}
