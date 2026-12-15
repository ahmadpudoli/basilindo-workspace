<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

class RegionPostalCode extends Model
{
    protected $connection = 'core';
    protected $table = 'region_postal_codes';
    protected $fillable = ['region_code', 'postal_code', 'source_name', 'source_version', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function region() { return $this->belongsTo(Region::class, 'region_code', 'code'); }
}
