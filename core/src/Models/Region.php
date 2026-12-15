<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $connection = 'core';
    protected $table = 'regions';
    protected $primaryKey = 'code';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['code', 'parent_code', 'level', 'name', 'is_active', 'source_name', 'source_version'];
    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function parent() { return $this->belongsTo(self::class, 'parent_code', 'code'); }
    public function children() { return $this->hasMany(self::class, 'parent_code', 'code'); }
    public function aliases() { return $this->hasMany(RegionAlias::class, 'region_code', 'code'); }
    public function postalCodes() { return $this->hasMany(RegionPostalCode::class, 'region_code', 'code'); }
}
