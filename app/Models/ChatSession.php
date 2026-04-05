<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatSession extends Model
{
    protected $fillable = ['whatsapp', 'etapa_atual', 'nome', 'email', 'latitude', 'longitude'];
}
