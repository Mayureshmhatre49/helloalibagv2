<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One Claude API call: tokens and estimated cost. No prompt or reply text. */
class AiUsage extends Model
{
    protected $table = 'ai_usage';

    public const UPDATED_AT = null;

    protected $fillable = ['feature', 'user_id', 'model', 'input_tokens', 'cache_write_tokens', 'cache_read_tokens', 'output_tokens', 'cost_usd', 'outcome'];

    protected $casts = [
        'cost_usd' => 'float',
        'created_at' => 'datetime',
    ];
}
