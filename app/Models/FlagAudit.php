<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlagAudit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['flag_key', 'action', 'actor_id', 'actor_name', 'summary', 'before', 'after'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }
}
