<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerTrackingSetting extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $hidden = ['payload'];

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array', 'version' => 'integer'];
    }
}
