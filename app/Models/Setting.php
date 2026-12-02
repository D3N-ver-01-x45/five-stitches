<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One shop setting, e.g. key "gcash_number". Read them through App\Support\ShopSettings. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];
}
