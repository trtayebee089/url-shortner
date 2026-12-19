<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbuseReport extends Model
{
    protected $fillable = ['bio_page_id', 'report_fingerprint', 'link_id', 'short_code', 'reporter_email', 'reason', 'details', 'status'];
}
