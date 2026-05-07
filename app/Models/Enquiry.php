<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'organisation_name',
        'contact_name',
        'contact_email',
        'phone',
        'message',
        'status',
    ];
}
