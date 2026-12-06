<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentChannelMessage extends Model
{
    protected $fillable = [
        'ministry_document_id',
        'user_id',
        'message',
        'tagged_user_ids',
        'attachment_path',
        'attachment_original_name',
    ];

    protected $casts = [
        'tagged_user_ids' => 'array',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(MinistryDocument::class, 'ministry_document_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
