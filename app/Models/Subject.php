<?php

namespace App\Models;

use App\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Mata pelajaran. */
class Subject extends Model
{
    use Auditable;

    protected $guarded = ['id'];
}
