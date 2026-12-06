<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DepartmentTask extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'Pending',
        'In Progress',
        'Submitted',
        'Revision Requested',
        'Completed',
    ];

    protected $fillable = [
        'task_code',
        'department_id',
        'assigned_by',
        'assigned_to_employee_id',
        'assigned_to_user_id',
        'supervisor_user_id',
        'title',
        'description',
        'priority',
        'due_date',
        'status',
        'progress_percent',
        'reference_file_path',
        'reference_file_name',
        'boss_feedback',
        'submitted_at',
        'completed_at',
    ];

    protected $casts = [
        'due_date'         => 'date',
        'progress_percent' => 'integer',
        'submitted_at'     => 'datetime',
        'completed_at'     => 'datetime',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_to_employee_id');
    }

    public function assigneeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function boss(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(DepartmentTaskSubmission::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    // ─── Access Control ──────────────────────────────────────────────────────

    public static function hasMinistryOversight(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        return $user->hasAnyRole(['System Administrator', 'Minister', 'Deputy Minister for Administration', 'Human Resource Director', 'Assistant HR Director']);
    }

    public function canUserView(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if (self::hasMinistryOversight($user)) {
            return true;
        }
        if ((int) $this->assigned_by === (int) $user->id
            || ($this->assigned_to_user_id && (int) $this->assigned_to_user_id === (int) $user->id)
            || ($user->employee_id && (int) $this->assigned_to_employee_id === (int) $user->employee_id)
            || ($this->supervisor_user_id && (int) $this->supervisor_user_id === (int) $user->id)
        ) {
            return true;
        }

        // Department Head / manager with assign permission inside the same department
        if ($user->can('assign department tasks') && $user->employee?->department_id && (int) $user->employee->department_id === (int) $this->department_id) {
            return true;
        }

        // Department official head_employee_id
        if ($user->employee_id && $this->department && (int) $this->department->head_employee_id === (int) $user->employee_id) {
            return true;
        }

        return false;
    }

    public function canEmployeeSubmit(?User $user): bool
    {
        if (!$user || $this->status === 'Completed') {
            return false;
        }
        return ($this->assigned_to_user_id && (int) $this->assigned_to_user_id === (int) $user->id)
            || ($user->employee_id && (int) $this->assigned_to_employee_id === (int) $user->employee_id);
    }

    public function canBossReview(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->hasRole('System Administrator')) {
            return true;
        }
        if ((int) $this->assigned_by === (int) $user->id
            || ($this->supervisor_user_id && (int) $this->supervisor_user_id === (int) $user->id)
        ) {
            return true;
        }
        if ($user->employee_id && $this->department && (int) $this->department->head_employee_id === (int) $user->employee_id) {
            return true;
        }
        if ($user->can('assign department tasks') && $user->employee?->department_id && (int) $user->employee->department_id === (int) $this->department_id) {
            return true;
        }
        return false;
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (self::hasMinistryOversight($user)) {
            return $query;
        }

        $deptId = $user->employee?->department_id;
        $empId = $user->employee_id;
        $canAssign = $user->can('assign department tasks');

        return $query->where(function (Builder $q) use ($user, $deptId, $empId, $canAssign) {
            $q->where('assigned_by', $user->id)
              ->orWhere('assigned_to_user_id', $user->id)
              ->orWhere('supervisor_user_id', $user->id);

            if ($empId) {
                $q->orWhere('assigned_to_employee_id', $empId)
                  ->orWhereHas('department', fn ($dq) => $dq->where('head_employee_id', $empId));
            }

            if ($canAssign && $deptId) {
                $q->orWhere('department_id', $deptId);
            }
        });
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public static function generateTaskCode(): string
    {
        $year = now()->format('Y');
        $prefix = "MYS-TSK-{$year}-";
        $last = self::withTrashed()
            ->where('task_code', 'like', "{$prefix}%")
            ->orderByDesc('task_code')
            ->value('task_code');

        $next = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date
            && $this->due_date->isPast()
            && !$this->due_date->isToday()
            && $this->status !== 'Completed';
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'Completed'          => 'bg-success',
            'Submitted'          => 'bg-primary',
            'Revision Requested' => 'bg-warning text-dark',
            'In Progress'        => 'bg-info text-dark',
            default              => 'bg-secondary',
        };
    }

    public function getPriorityBadgeClassAttribute(): string
    {
        return match ($this->priority) {
            'Urgent' => 'bg-danger',
            'High'   => 'bg-warning text-dark',
            default  => 'bg-light text-dark border',
        };
    }
}
