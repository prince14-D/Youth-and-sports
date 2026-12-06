@extends('layouts.app')
@section('title', 'Department Work & Task Board')
@section('page-title', 'Department Work & Task Assignment')
@section('breadcrumb', 'HRMS › Department Work & Tasks')

@section('content')
<div class="animate-in">
    <div class="page-header flex-wrap gap-3">
        <div>
            <h1>Department Work &amp; Task Board</h1>
            <p>Assign tasks to department staff, track work progress, and let employees submit encrypted work documents &amp; updates directly to their boss.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(auth()->user()?->employee)
            <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#directSubmitBossModal">
                <i class="bi bi-send-arrow-up-fill me-1"></i>Submit Work / File to My Boss
            </button>
            @endif
            @if($canAssign)
            <button type="button" class="btn btn-navy fw-semibold" data-bs-toggle="modal" data-bs-target="#assignTaskModal">
                <i class="bi bi-plus-circle-fill me-1"></i>Assign Task to Employee
            </button>
            @endif
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">{{ $errors->first() }}</div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl">
            <a href="{{ route('tasks.index', ['tab' => 'my_tasks']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'my_tasks' ? 'border-start border-4 border-primary' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small">My Assigned Work</div>
                        <div class="fs-2 fw-bold text-primary">{{ $counts['my_tasks'] }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Active / In Progress</div>
                    <div class="fs-2 fw-bold text-info">{{ $counts['active'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl">
            <a href="{{ route('tasks.index', ['tab' => 'submitted']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'submitted' ? 'border-start border-4 border-warning' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small">Submitted to Boss</div>
                        <div class="fs-2 fw-bold text-warning">{{ $counts['submitted'] }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Completed</div>
                    <div class="fs-2 fw-bold text-success">{{ $counts['completed'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="text-muted small">Overdue Tasks</div>
                    <div class="fs-2 fw-bold {{ $counts['overdue'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $counts['overdue'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Task Table -->
    <div class="card border-0 shadow-sm" style="border-radius:14px;">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm">
                <a href="{{ route('tasks.index', ['tab' => 'my_tasks']) }}" class="btn {{ $tab === 'my_tasks' ? 'btn-navy' : 'btn-outline-navy' }}">My Work ({{ $counts['my_tasks'] }})</a>
                @if($canAssign)
                <a href="{{ route('tasks.index', ['tab' => 'team']) }}" class="btn {{ $tab === 'team' ? 'btn-navy' : 'btn-outline-navy' }}">Department Team ({{ $counts['total'] }})</a>
                @endif
                <a href="{{ route('tasks.index', ['tab' => 'submitted']) }}" class="btn {{ $tab === 'submitted' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-warning text-dark' }}">Awaiting Review ({{ $counts['submitted'] }})</a>
            </div>

            <form method="GET" action="{{ route('tasks.index') }}" class="d-flex gap-2 flex-wrap">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search task code, title, staff..." style="min-width:190px;">
                @if($hasMinistryOversight)
                <select name="department_id" class="form-select form-select-sm" style="width:165px;">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->id }}" {{ (string)$deptFilter === (string)$d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                    @endforeach
                </select>
                @endif
                <select name="status" class="form-select form-select-sm" style="width:140px;">
                    <option value="">All Status</option>
                    @foreach(\App\Models\DepartmentTask::STATUSES as $st)
                        <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-navy">Filter</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Task # &amp; Deliverable</th>
                        <th>Assigned Employee</th>
                        <th>Boss / Department</th>
                        <th>Due Date &amp; Progress</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tasks as $task)
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge bg-navy font-monospace">{{ $task->task_code }}</span>
                                    <span class="badge {{ $task->priority_badge_class }}" style="font-size:10px;">{{ $task->priority }}</span>
                                    @if($task->submissions_count > 0)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">
                                            <i class="bi bi-file-earmark-check me-1"></i>{{ $task->submissions_count }} Submission(s)
                                        </span>
                                    @endif
                                </div>
                                <a href="{{ route('tasks.show', $task) }}" class="fw-bold text-navy text-decoration-none d-block mt-1">{{ $task->title }}</a>
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit($task->description, 70) }}</small>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-navy">{{ $task->employee?->full_name ?? '—' }}</div>
                                <div class="text-muted">{{ $task->employee?->designation ?? '' }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold text-primary">{{ $task->department?->name ?? '—' }}</div>
                                <div class="text-muted">Boss: {{ $task->boss?->name ?? $task->assigner?->name ?? '—' }}</div>
                            </td>
                            <td class="small" style="min-width:155px;">
                                @if($task->due_date)
                                    <div class="{{ $task->is_overdue ? 'text-danger fw-bold' : 'text-muted' }} mb-1">
                                        <i class="bi bi-calendar-event me-1"></i>{{ $task->due_date->format('d M Y') }}
                                        @if($task->is_overdue)<span class="badge bg-danger ms-1" style="font-size:9px;">Overdue</span>@endif
                                    </div>
                                @else
                                    <div class="text-muted mb-1">No deadline</div>
                                @endif
                                <div class="progress" style="height:6px;">
                                    <div class="progress-bar {{ $task->status === 'Completed' ? 'bg-success' : 'bg-primary' }}" style="width: {{ $task->progress_percent }}%;"></div>
                                </div>
                                <small class="text-muted">{{ $task->progress_percent }}% complete</small>
                            </td>
                            <td><span class="badge {{ $task->status_badge_class }}">{{ $task->status }}</span></td>
                            <td class="text-end pe-4">
                                <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-outline-navy">
                                    <i class="bi bi-folder2-open me-1"></i>Open
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-clipboard2-check fs-2 d-block mb-2 opacity-50"></i>
                                No tasks found in this view yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tasks->hasPages())
            <div class="card-footer bg-white border-top">{{ $tasks->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>

@if($canAssign)
<!-- Assign Task to Department Employee(s) Modal -->
<div class="modal fade" id="assignTaskModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('tasks.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-navy text-white">
                    <h5 class="modal-title"><i class="bi bi-clipboard2-plus-fill me-2"></i>Assign Work / Task to Department Staff</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Task / Work Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Prepare Monthly Department Activity Report">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Priority <span class="text-danger">*</span></label>
                            <select name="priority" class="form-select" required>
                                <option value="Normal">Normal</option>
                                <option value="High">High</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Due Date</label>
                            <input type="date" name="due_date" class="form-control" min="{{ now()->toDateString() }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Reference File <span class="text-muted">(Optional, AES-256 Encrypted)</span></label>
                            <input type="file" name="reference_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.csv,.txt,.zip">
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                    <label class="form-label small fw-bold text-navy mb-0">Select Employee(s) in Department <span class="text-danger">*</span></label>
                                    <input type="text" id="assignEmpSearch" class="form-control form-control-sm" style="max-width:250px;" placeholder="Filter by name, position, dept...">
                                </div>
                                <div class="bg-white border rounded p-2" style="max-height:190px; overflow-y:auto;">
                                    @foreach($assignableEmployees as $emp)
                                        <label class="d-flex align-items-center gap-2 p-2 border-bottom assign-emp-row small" style="cursor:pointer;"
                                               data-search="{{ strtolower($emp->full_name . ' ' . $emp->designation . ' ' . ($emp->department?->name ?? '')) }}">
                                            <input type="checkbox" name="employee_ids[]" value="{{ $emp->id }}" class="form-check-input mt-0">
                                            <div>
                                                <strong class="text-navy">{{ $emp->full_name }}</strong>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">{{ $emp->designation }}</span>
                                                <span class="text-muted ms-1">· {{ $emp->department?->name ?? 'Ministry HQ' }}</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Work Instructions &amp; Expected Deliverable <span class="text-danger">*</span></label>
                            <textarea name="description" class="form-control" rows="3" required placeholder="Detail the work expected, format required, and deliverables to submit back..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy fw-semibold"><i class="bi bi-send-check-fill me-1"></i>Assign Task</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(auth()->user()?->employee)
<!-- Employee Direct Work & Document Submission to Boss Modal -->
<div class="modal fade" id="directSubmitBossModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('tasks.direct-submit') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-send-arrow-up-fill me-2"></i>Submit Document &amp; Work Directly to My Boss</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 small py-2 mb-3">
                        <i class="bi bi-shield-lock-fill me-1"></i>Your file is encrypted with <strong>AES-256-GCM</strong> and delivered directly to your Department Head / Supervisor for review and approval.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Work / Report Subject <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Weekly Status Report & Supporting Documents">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Priority</label>
                            <select name="priority" class="form-select" required>
                                <option value="Normal">Normal</option>
                                <option value="High">High</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Select Boss / Department Head / Supervisor <span class="text-danger">*</span></label>
                            <select name="boss_user_id" class="form-select" required>
                                <option value="">Choose recipient boss...</option>
                                @foreach($bossCandidates as $bc)
                                    <option value="{{ $bc->id }}" {{ $defaultBoss && $defaultBoss->id === $bc->id ? 'selected' : '' }}>
                                        {{ $bc->name }} — {{ $bc->employee?->designation ?? $bc->primary_role }}{{ $bc->employee?->department ? ' (' . $bc->employee->department->name . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Attach Document / Work File <span class="text-muted">(Encrypted AES-256-GCM, max 20 MB)</span></label>
                            <input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.csv,.txt,.zip">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Work Information / Summary for Boss <span class="text-danger">*</span></label>
                            <textarea name="summary" class="form-control" rows="3" required placeholder="Provide details of the completed work, key findings, or information for your boss..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-lock-fill me-1"></i>Encrypt &amp; Submit to Boss</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inp = document.getElementById('assignEmpSearch');
    if (inp) {
        inp.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.assign-emp-row').forEach(r => {
                r.classList.toggle('d-none', q !== '' && !(r.getAttribute('data-search') || '').includes(q));
            });
        });
    }
});
</script>
@endsection
