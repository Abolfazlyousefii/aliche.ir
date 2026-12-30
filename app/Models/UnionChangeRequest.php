<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnionChangeRequest extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['payload'=>'array','files'=>'array','reviewed_at'=>'datetime'];
    }

    public function union(): BelongsTo { return $this->belongsTo(GuildUnion::class, 'union_id'); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }
}
