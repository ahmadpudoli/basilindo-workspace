<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

class RegionAlias extends Model
{
    protected $connection = 'core';
    protected $table = 'region_aliases';
    protected $fillable = ['region_code', 'alias_type', 'alias_value', 'source_name', 'source_version'];
    public function region() { return $this->belongsTo(Region::class, 'region_code', 'code'); }
}
