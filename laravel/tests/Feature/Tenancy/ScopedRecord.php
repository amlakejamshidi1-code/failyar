<?php

namespace Tests\Feature\Tenancy;

use App\Concerns\BelongsToAgency;
use Illuminate\Database\Eloquent\Model;

class ScopedRecord extends Model
{
    use BelongsToAgency;

    protected $table = 'agency_scoped_records';

    protected $guarded = [];
}
