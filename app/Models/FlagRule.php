<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlagRule extends Model
{
    protected $fillable = ['feature_flag_id', 'position', 'attribute', 'operator', 'value', 'serve'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['serve' => 'boolean', 'position' => 'integer'];
    }
}
