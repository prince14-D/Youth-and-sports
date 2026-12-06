@extends('layouts.app')
@section('title', $task->task_code . ' — Department Work Task')
@section('page-title', 'Task: ' . $task->task_code)
@section('breadcrumb', 'HRMS › Department Work › ' . $task->task_code)

@section('content')
<div class="animate-in">
    <div class="page-header flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <span class="badge bg-navy font-monospace fs-6">{{ $task->task_code }}</span>
                <span class="badge {{ $task->status_badge_class }} fs-6">{{ $task->status }}</span>
                <span class="badge {{ $task->priority_badge_class }}">{{ $task->priority }}</span>
                @if($task->is_overdue)<span class="badge bg-danger">Overdue</span>@endif
            </div>
            <h1 class="mb-0">{{ $task->title }}</h1>
            <p class="mb-0 small text-muted">
                Department: <strong>{{ $task->department?->name }}</strong>
                &bull; Assigned to: <strong>{{ $task->employee?->full_name }}</strong> ({{ $task->employee?->designation }})
                &bull; Boss: <strong>{{ $task->boss?->name ?? $task->assigner?->name }}</strong>
            </p>
        </div>
        <a href="{{ route('tasks.index') }}" class="btn btn-outline-navy fw-semibold">
            <i class="bi bi-arrow-left me-1"></i>Back to Work Board
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">{{ $errors->first() }}</div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <!-- Work Instructions & Progress -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-clipboard2-data-fill text-primary me-2"></i>Work Instructions &amp; Details</h5>
                    @if($task->due_date)
                        <span class="small {{ $task->is_overdue ? 'text-danger fw-bold' : 'text-muted' }}">
                            <i class="bi bi-calendar-event me-1"></i>Due {{ $task->due_date->format('d M Y') }}
                        </span>
                    @endif
                </div>
                <div class="card-body">
                    <div class="p-3 rounded bg-light border mb-3" style="white-space:pre-line;">{{ $task->description }}</div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold text-navy">Completion Progress</span>
                            <strong>{{ $task->progress_percent }}%</strong>
                        </div>
                        <div class="progress" style="height:10px;">
                            <div class="progress-bar {{ $task->status === 'Completed' ? 'bg-success' : 'bg-primary' }}" style="width: {{ $task->progress_percent }}%;"></div>
                        </div>
                    </div>

                    @if($task->reference_file_path)
                        <div class="p-3 rounded-3 border bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div class="small">
                                <div class="fw-bold text-navy"><i class="bi bi-file-earmark-lock2-fill text-success me-1"></i>{{ $task->reference_file_name }}</div>
                                <div class="text-muted">Boss reference attachment (AES-256-GCM Encrypted)</div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('tasks.reference.download', [$task, 'preview' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i>Preview</a>
                                <a href="{{ route('tasks.reference.download', $task) }}" class="btn btn-sm btn-navy"><i class="bi bi-download me-1"></i>Download</a>
                            </div>
                        </div>
                    @endif

                    @if($task->boss_feedback)
                        <div class="p-3 rounded border-start border-4 {{ $task->status === 'Completed' ? 'border-success bg-success-subtle' : 'border-warning bg-warning-subtle' }}">
                            <div class="small fw-bold text-navy mb-1"><i class="bi bi-chat-square-quote-fill me-1"></i>Latest Boss Review / Feedback</div>
                            <div class="small text-dark">{{ $task->boss_feedback }}</div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Submissions & Boss Review Timeline -->
            <div class="card border-0 shadow-sm" style="border-radius:14px;">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history text-primary me-2"></i>Work Submissions &amp; Boss Review Timeline</h5>
                    <span class="badge bg-light text-dark border">{{ $task->submissions->count() }} Entry(ies)</span>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse($task->submissions as $sub)
                            <div class="list-group-item px-4 py-3">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                                    <div>
                                        @if($sub->submission_type === 'work_submission')
                                            <span class="badge bg-primary me-1">Employee Submission</span>
                                        @elseif($sub->submission_type === 'boss_review')
                                            <span class="badge {{ $sub->decision === 'approved' ? 'bg-success' : 'bg-warning text-dark' }} me-1">
                                                {{ $sub->decision === 'approved' ? 'Boss Approved' : 'Revision Requested' }}
                                            </span>
                                        @else
                                            <span class="badge bg-info text-dark me-1">Progress Update</span>
                                        @endif
                                        <strong class="text-navy small">{{ $sub->submitter?->name }}</strong>
                                        <span class="text-muted small">({{ $sub->submitter?->employee?->designation ?? $sub->submitter?->primary_role }})</span>
                                    </div>
                                    <small class="text-muted">{{ $sub->created_at?->format('d M Y, h:i A') }}</small>
                                </div>
                                <div class="p-2 px-3 rounded bg-light small text-dark mt-2" style="white-space:pre-line;">{{ $sub->summary }}</div>
                                @if($sub->attachment_path)
                                    <div class="mt-2 d-flex align-items-center gap-2 flex-wrap">
                                        <a href="{{ route('tasks.submissions.download', [$task, $sub, 'preview' => 1]) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2 small">
                                            <i class="bi bi-eye me-1"></i>Preview {{ $sub->attachment_original_name }}
                                        </a>
                                        <a href="{{ route('tasks.submissions.download', [$task, $sub]) }}" class="btn btn-xs btn-navy py-0 px-2 small">
                                            <i class="bi bi-download me-1"></i>Download ({{ $sub->attachment_size ?: 'Encrypted' }})
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-4 text-muted small">
                                No work has been submitted yet. The assigned employee can update progress or submit deliverables directly to their boss on the right.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Employee Submit to Boss & Boss Review Controls -->
        <div class="col-12 col-xl-4">
            @if($canSubmit)
            <!-- Employee: Submit Completed Work & Document Directly to Boss -->
            <div class="card border-0 shadow-sm border-top border-4 border-primary mb-4" style="border-radius:14px;">
                <div class="card-header bg-primary text-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-send-arrow-up-fill me-2"></i>Submit Work &amp; Document to Boss</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('tasks.submit', $task) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Work Report / Information <span class="text-danger">*</span></label>
                            <textarea name="summary" class="form-control form-control-sm" rows="4" required placeholder="Explain the completed work, findings, or updates for {{ $task->boss?->name ?? 'your boss' }}..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Upload Completed Document <span class="text-muted">(Encrypted AES-256)</span></label>
                            <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-lock-fill me-1"></i>Encrypt &amp; Submit Directly to Boss
                        </button>
                    </form>

                    <hr class="my-3">

                    <form method="POST" action="{{ route('tasks.progress', $task) }}">
                        @csrf
                        <label class="form-label small fw-bold text-navy">Quick Progress Update ({{ $task->progress_percent }}%)</label>
                        <input type="range" name="progress_percent" min="0" max="100" step="5" value="{{ $task->progress_percent }}" class="form-range mb-2" oninput="document.getElementById('progVal').textContent = this.value + '%'">
                        <div class="d-flex justify-content-between small text-muted mb-2">
                            <span>0%</span><strong id="progVal" class="text-primary">{{ $task->progress_percent }}%</strong><span>100%</span>
                        </div>
                        <input type="text" name="note" class="form-control form-control-sm mb-2" placeholder="Optional progress note...">
                        <button type="submit" class="btn btn-outline-navy btn-sm w-100 fw-semibold">Update Progress</button>
                    </form>
                </div>
            </div>
            @endif

            @if($canReview)
            <!-- Boss: Review & Approve or Request Revision -->
            <div class="card border-0 shadow-sm border-top border-4 border-success" style="border-radius:14px;">
                <div class="card-header bg-navy text-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-check2-square me-2"></i>Boss Review &amp; Approval</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('tasks.review', $task) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Boss Remarks / Revision Instructions</label>
                            <textarea name="feedback" class="form-control form-control-sm" rows="3" placeholder="Enter approval comments or what needs to be revised..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Attach Marked-Up / Approved File <span class="text-muted">(optional)</span></label>
                            <input type="file" name="review_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.csv,.txt,.zip">
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-check-circle-fill me-1"></i>Approve &amp; Mark Completed
                            </button>
                            <button type="submit" name="decision" value="revision_requested" class="btn btn-warning text-dark btn-sm fw-semibold">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Request Revision from Employee
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
