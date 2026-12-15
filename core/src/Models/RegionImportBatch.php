<?php

namespace Core\Models;

use Illuminate\Database\Eloquent\Model;

class RegionImportBatch extends Model
{
    protected $connection = 'core';
    protected $table = 'region_import_batches';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['id', 'source_name', 'source_version', 'status', 'summary', 'created_by', 'completed_at'];
    protected function casts(): array { return ['summary' => 'array', 'completed_at' => 'datetime']; }
}
