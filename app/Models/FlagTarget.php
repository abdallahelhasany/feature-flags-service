<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlagTarget extends Model
{
    protected $fillable = ['feature_flag_id', 'type', 'target_id', 'value'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'boolean', 'target_id' => 'integer'];
    }
}
