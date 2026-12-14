<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PolicyDocument extends Model
{
    protected $fillable = [
        'policy_id', 'uploaded_by', 'original_name', 'path', 'mime_type', 'size',
    ];

    // The real file path stays on the server, it is never sent in JSON.
    protected $hidden = ['path'];

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
