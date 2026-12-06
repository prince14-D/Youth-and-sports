<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentTaskSubmission extends Model
{
    protected $fillable = [
        'department_task_id',
        'submitted_by',
        'submission_type',
        'summary',
        'attachment_path',
        'attachment_original_name',
        'attachment_size',
        'decision',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(DepartmentTask::class, 'department_task_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
