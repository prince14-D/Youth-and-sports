<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DepartmentTask;
use App\Models\DepartmentTaskSubmission;
use App\Models\Employee;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EncryptedFileService;
use App\Services\UserNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentTaskController extends Controller
{
    private const ALLOWED_MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,webp,csv,txt,rtf,odt,ods,zip';
    private const MAX_FILE_KB = 20480;

    public function index(Request $request): View
    {
        $user = $request->user();
        $canAssign = $user->can('assign department tasks');
        $hasMinistryOversight = DepartmentTask::hasMinistryOversight($user);
        $userDeptId = $user->employee?->department_id;

        $defaultTab = $canAssign ? 'team' : 'my_tasks';
        $tab = $request->query('tab', $defaultTab);
        $statusFilter = $request->query('status');
        $priorityFilter = $request->query('priority');
        $deptFilter = $request->query('department_id');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = DepartmentTask::with([
            'department',
            'assigner.employee',
            'employee.department',
            'assigneeUser',
            'boss.employee',
        ])->withCount('submissions')->visibleTo($user);

        if ($statusFilter) {
            $baseQuery->where('status', $statusFilter);
        }
        if ($priorityFilter) {
            $baseQuery->where('priority', $priorityFilter);
        }
        if ($deptFilter && $hasMinistryOversight) {
            $baseQuery->where('department_id', (int) $deptFilter);
        }
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('task_code', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('employee', function ($eq) use ($search) {
                      $eq->where('first_name', 'like', "%{$search}%")
                         ->orWhere('last_name', 'like', "%{$search}%")
                         ->orWhere('employee_no', 'like', "%{$search}%");
                  });
            });
        }

        if ($tab === 'my_tasks') {
            $query = (clone $baseQuery)->where(function ($q) use ($user) {
                $q->where('assigned_to_user_id', $user->id);
                if ($user->employee_id) {
                    $q->orWhere('assigned_to_employee_id', $user->employee_id);
                }
            });
        } elseif ($tab === 'submitted') {
            $query = (clone $baseQuery)->where('status', 'Submitted');
        } elseif ($tab === 'team') {
            $query = (clone $baseQuery);
        } else {
            $query = (clone $baseQuery);
        }

        $tasks = $query->orderByRaw("CASE status WHEN 'Submitted' THEN 1 WHEN 'Revision Requested' THEN 2 WHEN 'In Progress' THEN 3 WHEN 'Pending' THEN 4 ELSE 5 END")
            ->orderBy('due_date')
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $allVisible = DepartmentTask::visibleTo($user);
        $counts = [
            'my_tasks' => (clone $allVisible)->where(function ($q) use ($user) {
                $q->where('assigned_to_user_id', $user->id);
                if ($user->employee_id) {
                    $q->orWhere('assigned_to_employee_id', $user->employee_id);
                }
            })->count(),
            'active'    => (clone $allVisible)->whereIn('status', ['Pending', 'In Progress', 'Revision Requested'])->count(),
            'submitted' => (clone $allVisible)->where('status', 'Submitted')->count(),
            'completed' => (clone $allVisible)->where('status', 'Completed')->count(),
            'overdue'   => (clone $allVisible)->where('status', '!=', 'Completed')->whereDate('due_date', '<', today())->count(),
            'total'     => (clone $allVisible)->count(),
        ];

        $departments = $hasMinistryOversight
            ? Department::active()->orderBy('name')->get()
            : Department::active()->when($userDeptId, fn ($q) => $q->where('id', $userDeptId))->orderBy('name')->get();

        // Employees available to assign tasks to (scoped to boss's department unless Ministry-wide oversight)
        $assignableEmployees = Employee::active()
            ->with(['department', 'user'])
            ->when(!$hasMinistryOversight && $userDeptId, fn ($q) => $q->where('department_id', $userDeptId))
            ->orderBy('first_name')
            ->get();

        // Resolve the employee's direct boss (Supervisor or Department Head) for direct report/work submission
        $defaultBoss = $this->resolveDefaultBoss($user);
        $bossCandidates = User::with(['employee.department', 'roles'])
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->where(function ($q) use ($userDeptId) {
                $q->whereHas('roles', fn ($rq) => $rq->whereIn('name', [
                    'Department Head', 'Director/Manager', 'Supervisor',
                    'Human Resource Director', 'Assistant HR Director',
                    'Finance Officer', 'Asset Manager', 'Procurement Officer', 'Stadium Manager',
                    'Deputy Minister for Administration', 'Minister', 'System Administrator',
                ]));
                if ($userDeptId) {
                    $q->orWhereHas('employee', fn ($eq) => $eq->where('department_id', $userDeptId));
                }
            })
            ->orderBy('name')
            ->get();

        return view('tasks.index', compact(
            'tasks',
            'counts',
            'departments',
            'assignableEmployees',
            'defaultBoss',
            'bossCandidates',
            'canAssign',
            'hasMinistryOversight',
            'userDeptId',
            'tab',
            'statusFilter',
            'priorityFilter',
            'deptFilter',
            'search'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->can('assign department tasks'), 403, 'You do not have permission to assign department tasks.');

        $hasMinistryOversight = DepartmentTask::hasMinistryOversight($user);
        $userDeptId = $user->employee?->department_id;

        $data = $request->validate([
            'department_id'       => 'nullable|exists:departments,id',
            'employee_ids'        => 'required|array|min:1',
            'employee_ids.*'      => 'exists:employees,id',
            'title'               => 'required|string|max:200',
            'description'         => 'required|string|max:5000',
            'priority'            => 'required|in:Normal,High,Urgent',
            'due_date'            => 'nullable|date|after_or_equal:today',
            'reference_file'      => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_MIMES,
        ], [
            'employee_ids.required' => 'Please select at least one employee in the department to assign this work to.',
        ]);

        $employees = Employee::with(['user', 'department'])->whereIn('id', $data['employee_ids'])->get();
        if (!$hasMinistryOversight && $userDeptId) {
            $employees = $employees->filter(fn ($e) => (int) $e->department_id === (int) $userDeptId);
            abort_if($employees->isEmpty(), 403, 'You can only assign tasks to employees within your department.');
        }

        $refPath = null;
        $refName = null;
        if ($request->hasFile('reference_file')) {
            $file = $request->file('reference_file');
            $refPath = EncryptedFileService::storeUploadedFile($file, 'department-tasks/references');
            $refName = $file->getClientOriginalName();
        }

        $createdCount = 0;
        $lastTask = null;

        foreach ($employees as $emp) {
            $deptId = (int) ($emp->department_id ?: ($data['department_id'] ?? $userDeptId ?: Department::value('id')));
            $taskCode = DepartmentTask::generateTaskCode();

            $task = DepartmentTask::create([
                'task_code'               => $taskCode,
                'department_id'           => $deptId,
                'assigned_by'             => $user->id,
                'assigned_to_employee_id' => $emp->id,
                'assigned_to_user_id'     => $emp->user?->id,
                'supervisor_user_id'      => $user->id,
                'title'                   => trim($data['title']),
                'description'             => trim($data['description']),
                'priority'                => $data['priority'],
                'due_date'                => $data['due_date'] ?? null,
                'status'                  => 'Pending',
                'progress_percent'        => 0,
                'reference_file_path'     => $refPath,
                'reference_file_name'     => $refName,
            ]);

            if ($emp->user && $emp->user->is_active) {
                UserNotificationService::send(
                    $emp->user,
                    'task_assigned',
                    "New Work Assigned ({$taskCode})",
                    "{$user->name} assigned you a {$task->priority} task: '{$task->title}'" . ($task->due_date ? ' (Due: ' . $task->due_date->format('d M Y') . ')' : '') . '.',
                    ['url' => route('tasks.show', $task)]
                );
            }

            AuditService::log(
                'task_assigned',
                DepartmentTask::class,
                $task->id,
                [],
                ['task_code' => $taskCode, 'employee' => $emp->full_name, 'priority' => $task->priority, 'due_date' => $task->due_date?->toDateString()],
                "Assigned task {$taskCode} ('{$task->title}') to {$emp->full_name}"
            );

            $createdCount++;
            $lastTask = $task;
        }

        if ($createdCount === 1 && $lastTask) {
            return redirect()->route('tasks.show', $lastTask)
                ->with('success', "Task {$lastTask->task_code} assigned to {$lastTask->employee->full_name} and notification sent.");
        }

        return redirect()->route('tasks.index', ['tab' => 'team'])
            ->with('success', "Assigned '{$data['title']}' to {$createdCount} employee(s) in the department.");
    }

    /**
     * Allow any employee to proactively submit a work report / encrypted document directly to their Boss.
     */
    public function directSubmitToBoss(Request $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee;
        abort_unless($employee, 403, 'Your account must be linked to an employee profile to submit departmental work.');

        $data = $request->validate([
            'boss_user_id' => 'required|exists:users,id',
            'title'        => 'required|string|max:200',
            'summary'      => 'required|string|max:5000',
            'priority'     => 'required|in:Normal,High,Urgent',
            'attachment'   => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_MIMES,
        ]);

        $boss = User::findOrFail((int) $data['boss_user_id']);
        $deptId = (int) ($employee->department_id ?: Department::value('id'));
        $taskCode = DepartmentTask::generateTaskCode();

        $attPath = null;
        $attName = null;
        $attSize = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attPath = EncryptedFileService::storeUploadedFile($file, 'department-tasks/submissions');
            $attName = $file->getClientOriginalName();
            $attSize = $this->formatBytes((int) $file->getSize());
        }

        $task = DepartmentTask::create([
            'task_code'               => $taskCode,
            'department_id'           => $deptId,
            'assigned_by'             => $boss->id,
            'assigned_to_employee_id' => $employee->id,
            'assigned_to_user_id'     => $user->id,
            'supervisor_user_id'      => $boss->id,
            'title'                   => trim($data['title']),
            'description'             => 'Direct employee work & document submission to ' . $boss->name . '.',
            'priority'                => $data['priority'],
            'status'                  => 'Submitted',
            'progress_percent'        => 100,
            'submitted_at'            => now(),
        ]);

        DepartmentTaskSubmission::create([
            'department_task_id'       => $task->id,
            'submitted_by'             => $user->id,
            'submission_type'          => 'work_submission',
            'summary'                  => trim($data['summary']),
            'attachment_path'          => $attPath,
            'attachment_original_name' => $attName,
            'attachment_size'          => $attSize,
        ]);

        UserNotificationService::send(
            $boss,
            'task_submitted',
            "Work Submitted by {$employee->full_name} ({$taskCode})",
            "{$employee->full_name} submitted '{$task->title}' directly for your review" . ($attName ? " with encrypted file: {$attName}" : '') . '.',
            ['url' => route('tasks.show', $task)]
        );

        AuditService::log(
            'task_work_submitted',
            DepartmentTask::class,
            $task->id,
            [],
            ['task_code' => $taskCode, 'boss' => $boss->name, 'has_file' => (bool) $attPath],
            "{$employee->full_name} submitted work & document ({$taskCode}) directly to {$boss->name}"
        );

        return redirect()->route('tasks.show', $task)
            ->with('success', "Submitted ({$taskCode}) directly to {$boss->name}. Your document is encrypted (AES-256-GCM) and awaiting review.");
    }

    public function show(Request $request, DepartmentTask $task): View
    {
        abort_unless($task->canUserView($request->user()), 403, 'Access Restricted: Only the assigned employee and their supervising office can view this task.');

        $task->load([
            'department.head.user',
            'assigner.employee',
            'employee.department',
            'assigneeUser',
            'boss.employee',
            'submissions.submitter.employee',
        ]);

        $canSubmit = $task->canEmployeeSubmit($request->user());
        $canReview = $task->canBossReview($request->user());

        return view('tasks.show', compact('task', 'canSubmit', 'canReview'));
    }

    public function updateProgress(Request $request, DepartmentTask $task): RedirectResponse
    {
        abort_unless($task->canEmployeeSubmit($request->user()), 403, 'Only the assigned employee can update task progress.');

        $data = $request->validate([
            'progress_percent' => 'required|integer|min:0|max:100',
            'note'             => 'nullable|string|max:1500',
        ]);

        $newStatus = $task->status === 'Pending' || $task->status === 'Revision Requested' ? 'In Progress' : $task->status;
        $task->update([
            'progress_percent' => (int) $data['progress_percent'],
            'status'           => $newStatus,
        ]);

        if (!empty(trim((string) ($data['note'] ?? '')))) {
            DepartmentTaskSubmission::create([
                'department_task_id' => $task->id,
                'submitted_by'       => $request->user()->id,
                'submission_type'    => 'progress_update',
                'summary'            => "Progress updated to {$data['progress_percent']}%: " . trim($data['note']),
            ]);
        }

        return back()->with('success', "Progress updated to {$data['progress_percent']}%.");
    }

    public function submitWork(Request $request, DepartmentTask $task): RedirectResponse
    {
        abort_unless($task->canEmployeeSubmit($request->user()), 403, 'Only the assigned employee can submit work on this task.');

        $data = $request->validate([
            'summary'    => 'required|string|max:5000',
            'attachment' => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_MIMES,
        ]);

        $attPath = null;
        $attName = null;
        $attSize = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attPath = EncryptedFileService::storeUploadedFile($file, 'department-tasks/submissions');
            $attName = $file->getClientOriginalName();
            $attSize = $this->formatBytes((int) $file->getSize());
        }

        DepartmentTaskSubmission::create([
            'department_task_id'       => $task->id,
            'submitted_by'             => $request->user()->id,
            'submission_type'          => 'work_submission',
            'summary'                  => trim($data['summary']),
            'attachment_path'          => $attPath,
            'attachment_original_name' => $attName,
            'attachment_size'          => $attSize,
        ]);

        $task->update([
            'status'           => 'Submitted',
            'progress_percent' => 100,
            'submitted_at'     => now(),
        ]);

        // Notify the boss (assigner + supervisor + dept head)
        $bossUsers = collect([$task->assigner, $task->boss, $task->department?->head?->user])
            ->filter(fn ($u) => $u && $u->is_active && (int) $u->id !== (int) $request->user()->id)
            ->unique('id');

        foreach ($bossUsers as $boss) {
            UserNotificationService::send(
                $boss,
                'task_submitted',
                "Task Work Submitted ({$task->task_code})",
                "{$request->user()->name} submitted completed work for '{$task->title}'" . ($attName ? " (File: {$attName})" : '') . '.',
                ['url' => route('tasks.show', $task)]
            );
        }

        AuditService::log(
            'task_work_submitted',
            DepartmentTask::class,
            $task->id,
            [],
            ['task_code' => $task->task_code, 'has_file' => (bool) $attPath, 'filename' => $attName],
            "Submitted work & document for {$task->task_code} ('{$task->title}') directly to boss"
        );

        return back()->with('success', 'Your completed work and encrypted document have been submitted directly to your boss for review.');
    }

    public function review(Request $request, DepartmentTask $task): RedirectResponse
    {
        abort_unless($task->canBossReview($request->user()), 403, 'Only the assigning boss or Department Head can review this task.');

        $data = $request->validate([
            'decision'       => 'required|in:approve,revision_requested',
            'feedback'       => 'required_if:decision,revision_requested|nullable|string|max:3000',
            'review_file'    => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_MIMES,
        ]);

        $attPath = null;
        $attName = null;
        $attSize = null;
        if ($request->hasFile('review_file')) {
            $file = $request->file('review_file');
            $attPath = EncryptedFileService::storeUploadedFile($file, 'department-tasks/reviews');
            $attName = $file->getClientOriginalName();
            $attSize = $this->formatBytes((int) $file->getSize());
        }

        $isApproved = $data['decision'] === 'approve';
        $feedback = trim((string) ($data['feedback'] ?? '')) ?: ($isApproved ? 'Work reviewed and approved.' : 'Please revise and resubmit.');

        DepartmentTaskSubmission::create([
            'department_task_id'       => $task->id,
            'submitted_by'             => $request->user()->id,
            'submission_type'          => 'boss_review',
            'summary'                  => $feedback,
            'attachment_path'          => $attPath,
            'attachment_original_name' => $attName,
            'attachment_size'          => $attSize,
            'decision'                 => $isApproved ? 'approved' : 'revision_requested',
        ]);

        $task->update([
            'status'           => $isApproved ? 'Completed' : 'Revision Requested',
            'progress_percent' => $isApproved ? 100 : min(85, max(25, (int) $task->progress_percent)),
            'boss_feedback'    => $feedback,
            'completed_at'     => $isApproved ? now() : null,
        ]);

        $empUser = $task->assigneeUser ?? $task->employee?->user;
        if ($empUser && $empUser->is_active && (int) $empUser->id !== (int) $request->user()->id) {
            UserNotificationService::send(
                $empUser,
                $isApproved ? 'task_approved' : 'task_revision_requested',
                $isApproved ? "Work Approved ({$task->task_code})" : "Revision Requested ({$task->task_code})",
                $isApproved
                    ? "{$request->user()->name} approved your work on '{$task->title}': {$feedback}"
                    : "{$request->user()->name} requested revisions on '{$task->title}': {$feedback}",
                ['url' => route('tasks.show', $task)]
            );
        }

        AuditService::log(
            $isApproved ? 'task_approved' : 'task_revision_requested',
            DepartmentTask::class,
            $task->id,
            [],
            ['task_code' => $task->task_code, 'decision' => $data['decision'], 'feedback' => $feedback],
            ($isApproved ? 'Approved' : 'Requested revision on') . " task {$task->task_code} ('{$task->title}')"
        );

        return back()->with('success', $isApproved
            ? "Task {$task->task_code} approved and marked Completed."
            : "Revision feedback sent back to {$task->employee?->full_name}."
        );
    }

    public function downloadReference(Request $request, DepartmentTask $task)
    {
        abort_unless($task->canUserView($request->user()), 403, 'Access Restricted.');
        abort_unless($task->reference_file_path && EncryptedFileService::exists($task->reference_file_path), 404, 'Reference file not found.');

        AuditService::log(
            'task_file_downloaded',
            DepartmentTask::class,
            $task->id,
            [],
            ['task_code' => $task->task_code, 'file' => $task->reference_file_name],
            "Downloaded reference file on {$task->task_code}"
        );

        return EncryptedFileService::response($task->reference_file_path, $task->reference_file_name ?: 'reference_file', $request->boolean('preview'));
    }

    public function downloadSubmission(Request $request, DepartmentTask $task, DepartmentTaskSubmission $submission)
    {
        abort_unless((int) $submission->department_task_id === (int) $task->id, 404);
        abort_unless($task->canUserView($request->user()), 403, 'Access Restricted.');
        abort_unless($submission->attachment_path && EncryptedFileService::exists($submission->attachment_path), 404, 'Submission file not found.');

        AuditService::log(
            'task_file_downloaded',
            DepartmentTask::class,
            $task->id,
            [],
            ['task_code' => $task->task_code, 'submission_id' => $submission->id, 'file' => $submission->attachment_original_name],
            "Downloaded submitted work file ({$submission->attachment_original_name}) on {$task->task_code}"
        );

        return EncryptedFileService::response($submission->attachment_path, $submission->attachment_original_name ?: 'submission_file', $request->boolean('preview'));
    }

    private function resolveDefaultBoss(User $user): ?User
    {
        $emp = $user->employee;
        if (!$emp) {
            return null;
        }
        if ($emp->supervisor?->user && $emp->supervisor->user->is_active && (int) $emp->supervisor->user->id !== (int) $user->id) {
            return $emp->supervisor->user;
        }
        if ($emp->department?->head?->user && $emp->department->head->user->is_active && (int) $emp->department->head->user->id !== (int) $user->id) {
            return $emp->department->head->user;
        }
        return null;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }
}
