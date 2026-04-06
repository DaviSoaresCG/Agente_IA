<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    protected $fillable = ['whatsapp', 'nome', 'email', 'latitude', 'longitude', 'cidade'];
}
