@extends('layouts.app')
@section('title', 'Document Management & Employee Channels')
@section('page-title', 'Document Management & Employee Communication Hub')
@section('breadcrumb', 'HRMS › Documents & Channels')

@section('content')
<div class="animate-in">
    <div class="page-header flex-wrap gap-3">
        <div>
            <h1>Document Management &amp; Employee Communication Channels</h1>
            <p>Upload AES-256 encrypted files, organize by department/type/year, tag designated employees in private channels, track revisions, and sign electronically.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('documents.track') }}" class="btn btn-outline-navy fw-semibold">
                <i class="bi bi-geo-alt me-1"></i>Track Document
            </a>
            @can('create document workflow')
            <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#dispatchDocModal" onclick="setUploadMode('direct_channel')">
                <i class="bi bi-chat-square-text-fill me-1"></i>New Private Employee Channel
            </button>
            <button type="button" class="btn btn-navy fw-semibold" data-bs-toggle="modal" data-bs-target="#dispatchDocModal" onclick="setUploadMode('department_workflow')">
                <i class="bi bi-cloud-arrow-up-fill me-1"></i>Upload &amp; Dispatch File
            </button>
            @endcan
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">{{ $errors->first() }}</div>
    @endif

    <!-- Search Engine & Category Filter Bar (Department, Type, Year, Date, Status, Reference #) -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius:14px; background: linear-gradient(135deg, #0b1f4b 0%, #123f7a 100%);">
        <div class="card-body p-3 px-4 text-white">
            <form method="GET" action="{{ route('documents.index') }}" class="row g-2 align-items-end">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="col-12 col-lg-3">
                    <label class="form-label mb-1 small fw-semibold text-warning"><i class="bi bi-search me-1"></i>Search Engine (Title / Ref # / File)</label>
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="MYS-DOC-2026-..., title, sender, file...">
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label mb-1 small" style="opacity:.9;">Department</label>
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ (string)$departmentFilter === (string)$dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <label class="form-label mb-1 small" style="opacity:.9;">Document Type</label>
                    <select name="document_type" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($documentTypes as $dt)
                            <option value="{{ $dt }}" {{ $typeFilter === $dt ? 'selected' : '' }}>{{ \Illuminate\Support\Str::limit($dt, 28) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-4 col-md-4 col-lg-1">
                    <label class="form-label mb-1 small" style="opacity:.9;">Year</label>
                    <select name="year" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ (string)$yearFilter === (string)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-4 col-md-4 col-lg-1">
                    <label class="form-label mb-1 small" style="opacity:.9;">From</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-control form-control-sm">
                </div>
                <div class="col-4 col-md-4 col-lg-1">
                    <label class="form-label mb-1 small" style="opacity:.9;">To</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-4 col-lg-1">
                    <label class="form-label mb-1 small" style="opacity:.9;">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['In Transit' => 'In Transit', 'Received' => 'Received', 'Under Review' => 'Review', 'Approved' => 'Approved', 'Returned' => 'Reverted', 'Rejected' => 'Rejected', 'Completed' => 'Completed'] as $val => $lbl)
                            <option value="{{ $val }}" {{ $statusFilter === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-1 d-flex gap-1">
                    <button type="submit" class="btn btn-warning btn-sm text-dark fw-bold flex-fill">Go</button>
                    @if($search || $departmentFilter || $typeFilter || $yearFilter || $dateFrom || $dateTo || $statusFilter || $channelFilter)
                        <a href="{{ route('documents.index', ['tab' => $tab]) }}" class="btn btn-outline-light btn-sm" title="Reset filters"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl">
            <a href="{{ route('documents.index', ['tab' => 'inbox']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'inbox' ? 'border-start border-4 border-primary' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small">Inbox / Assigned to Me</div>
                        <div class="fs-2 fw-bold text-primary mt-1">{{ $counts['inbox'] }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl">
            <a href="{{ route('documents.index', ['tab' => 'channels']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'channels' ? 'border-start border-4 border-info' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small"><i class="bi bi-lock-fill text-info me-1"></i>Private Employee Channels</div>
                        <div class="fs-2 fw-bold text-info mt-1">{{ $counts['channels'] }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl">
            <a href="{{ route('documents.index', ['tab' => 'reverted']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'reverted' ? 'border-start border-4 border-warning' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small">Reverted (Needs Revision)</div>
                        <div class="fs-2 fw-bold text-warning mt-1">{{ $counts['reverted'] }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-xl">
            <a href="{{ route('documents.index', ['tab' => 'outbox']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'outbox' ? 'border-start border-4 border-success' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small">Sent / Dispatched</div>
                        <div class="fs-2 fw-bold text-success mt-1">{{ $counts['outbox'] }}</div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-xl">
            <a href="{{ route('documents.index', ['tab' => 'all']) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 {{ $tab === 'all' ? 'border-start border-4 border-navy' : '' }}">
                    <div class="card-body py-3">
                        <div class="text-muted small">{{ $isExecutive ? 'All Accessible Files' : 'My Authorized Files' }}</div>
                        <div class="fs-2 fw-bold text-navy mt-1">{{ $counts['all'] }}</div>
                        <div class="small text-danger fw-semibold">{{ $counts['urgent'] }} Urgent Active</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Tabs & Documents Table -->
    <div class="card border-0 shadow-sm" style="border-radius:14px;">
        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="btn-group btn-group-sm flex-wrap">
                <a href="{{ route('documents.index', ['tab' => 'inbox']) }}" class="btn {{ $tab === 'inbox' ? 'btn-navy' : 'btn-outline-navy' }}">Inbox ({{ $counts['inbox'] }})</a>
                <a href="{{ route('documents.index', ['tab' => 'channels']) }}" class="btn {{ $tab === 'channels' ? 'btn-info text-dark fw-semibold' : 'btn-outline-info text-dark' }}"><i class="bi bi-lock-fill me-1"></i>Private Channels ({{ $counts['channels'] }})</a>
                <a href="{{ route('documents.index', ['tab' => 'reverted']) }}" class="btn {{ $tab === 'reverted' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-warning text-dark' }}">Reverted ({{ $counts['reverted'] }})</a>
                <a href="{{ route('documents.index', ['tab' => 'outbox']) }}" class="btn {{ $tab === 'outbox' ? 'btn-navy' : 'btn-outline-navy' }}">Sent ({{ $counts['outbox'] }})</a>
                <a href="{{ route('documents.index', ['tab' => 'all']) }}" class="btn {{ $tab === 'all' ? 'btn-navy' : 'btn-outline-navy' }}">All Visible ({{ $counts['all'] }})</a>
            </div>
            <div class="small text-muted">
                <i class="bi bi-shield-lock-fill text-success me-1"></i>AES-256-GCM Encrypted Vault &bull; Strictly Channel-Scoped Access
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Ref #, Category &amp; Encrypted File</th>
                        <th>Channel / Recipients</th>
                        <th>Location &amp; Activity</th>
                        <th>Versions / Signatures</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        <tr>
                            <td class="ps-4 py-3">
                                <div class="d-flex align-items-center flex-wrap gap-1">
                                    <span class="badge bg-navy font-monospace">{{ $doc->tracking_number }}</span>
                                    @if($doc->isDirectChannel())
                                        <span class="badge bg-info text-dark" style="font-size:10px;"><i class="bi bi-lock-fill me-1"></i>Private Channel</span>
                                    @endif
                                    <span class="badge bg-light text-dark border" style="font-size:10px;">{{ $doc->document_year ?? $doc->created_at?->format('Y') }}</span>
                                    <span class="badge bg-light text-dark border" style="font-size:10px;">{{ \Illuminate\Support\Str::limit($doc->document_type, 26) }}</span>
                                </div>
                                <a href="{{ route('documents.show', $doc) }}" class="fw-bold text-navy text-decoration-none d-block mt-1">{{ $doc->subject }}</a>
                                @if($doc->attachment_path)
                                    <a href="{{ route('documents.attachment', [$doc, 'preview' => 1]) }}" target="_blank" class="small text-primary text-decoration-none d-inline-block mt-1">
                                        <i class="bi bi-file-earmark-lock2-fill text-success me-1"></i>{{ \Illuminate\Support\Str::limit($doc->attachment_filename, 36) }}
                                    </a>
                                @endif
                            </td>
                            <td class="small">
                                <div><span class="text-muted">Sender:</span> <strong>{{ $doc->sender?->name ?? '—' }}</strong></div>
                                @if($doc->isDirectChannel())
                                    <div class="mt-1">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="bi bi-people-fill me-1"></i>{{ count($doc->effectiveChannelMemberIds()) }} Tagged Member(s) Only
                                        </span>
                                    </div>
                                @else
                                    <div><span class="text-muted">Office:</span> <strong class="text-primary">{{ $doc->destinationDepartment?->name ?? '—' }}</strong></div>
                                    @if($doc->destinationUser)
                                        <div class="mt-1">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="bi bi-person-check-fill me-1"></i>Attn: {{ $doc->destinationUser->name }}
                                            </span>
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="small">
                                <div class="fw-bold text-navy">
                                    <i class="bi {{ $doc->isDirectChannel() ? 'bi-chat-dots-fill text-info' : 'bi-building-fill text-primary' }} me-1"></i>
                                    {{ $doc->isDirectChannel() ? 'Private Employee Channel' : ($doc->currentDepartment?->name ?? '—') }}
                                </div>
                                <small class="text-muted">
                                    <i class="bi bi-clock me-1"></i>{{ ($doc->received_at_current_office_at ?? $doc->updated_at)?->diffForHumans() }}
                                </small>
                                @if($doc->latest_feedback)
                                    <div class="text-muted fst-italic mt-1" style="font-size:11.5px; max-width:240px;">
                                        "{{ \Illuminate\Support\Str::limit($doc->latest_feedback, 55) }}"
                                    </div>
                                @endif
                            </td>
                            <td class="small">
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge bg-light text-navy border" title="Current Version">
                                        <i class="bi bi-layers me-1"></i>{{ $doc->current_version ?? 'v1.0' }}
                                    </span>
                                    <span class="badge {{ $doc->signatures_count > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border' }}" title="Electronic Signatures">
                                        <i class="bi bi-pen-fill me-1"></i>{{ $doc->signatures_count }}
                                    </span>
                                    <span class="badge {{ $doc->channel_messages_count > 0 ? 'bg-info-subtle text-info border border-info-subtle' : 'bg-light text-muted border' }}" title="Channel Messages">
                                        <i class="bi bi-chat-left-text me-1"></i>{{ $doc->channel_messages_count }}
                                    </span>
                                </div>
                                <div class="mt-1">
                                    <span class="badge {{ $doc->priority_badge_class }}" style="font-size:10px;">{{ $doc->priority }}</span>
                                </div>
                            </td>
                            <td><span class="badge {{ $doc->status_badge_class }}">{{ $doc->display_status }}</span></td>
                            <td class="text-end pe-4">
                                <a href="{{ route('documents.show', $doc) }}" class="btn btn-sm btn-outline-navy">
                                    <i class="bi bi-folder2-open me-1"></i>Open
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-file-earmark-lock2 fs-2 d-block mb-2 opacity-50"></i>
                                No documents or private channels match your current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="card-footer bg-white border-top">{{ $documents->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>

<!-- Upload & Send Document / Start Private Employee Channel Modal -->
<div class="modal fade" id="dispatchDocModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="channel_type" id="channelTypeInput" value="direct_channel">

                <div class="modal-header bg-navy text-white">
                    <h5 class="modal-title"><i class="bi bi-shield-lock-fill me-2"></i>Upload Encrypted Document &amp; Send</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- Mode Switcher: Private Employee Channel vs Department Workflow -->
                    <div class="btn-group w-100 mb-3" role="group">
                        <button type="button" id="btnModeDirect" class="btn btn-primary fw-semibold" onclick="setUploadMode('direct_channel')">
                            <i class="bi bi-person-badge-fill me-1"></i>Private Employee Channel (Tag by Designation)
                        </button>
                        <button type="button" id="btnModeDept" class="btn btn-outline-navy fw-semibold" onclick="setUploadMode('department_workflow')">
                            <i class="bi bi-building-fill me-1"></i>Ministry Department Workflow
                        </button>
                    </div>

                    <div id="directChannelNotice" class="alert alert-primary border-0 small py-2 mb-3">
                        <i class="bi bi-lock-fill me-1"></i><strong>Strict Channel-Only Privacy:</strong> Tag one or more designated employees below. <strong>ONLY you and the tagged employees</strong> can view, track, chat, sign, or download this encrypted document.
                    </div>
                    <div id="deptWorkflowNotice" class="alert alert-info border-0 small py-2 mb-3 d-none">
                        <i class="bi bi-diagram-3-fill me-1"></i><strong>Department Routing:</strong> Dispatch an official file to a Ministry office for approval, minutes, versioning, and executive tracking.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label fw-semibold small">Document Title / Subject <span class="text-danger">*</span></label>
                            <input type="text" name="subject" class="form-control" placeholder="e.g. Q4 Budget Review Memo / Staff Proposal" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold small">Priority <span class="text-danger">*</span></label>
                            <select name="priority" class="form-select" required>
                                <option value="Normal">Normal</option>
                                <option value="High">High</option>
                                <option value="Urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold small">Year <span class="text-danger">*</span></label>
                            <select name="document_year" class="form-select" required>
                                @for($y = (int)date('Y') + 1; $y >= 2022; $y--)
                                    <option value="{{ $y }}" {{ $y === (int)date('Y') ? 'selected' : '' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Document Category / Type <span class="text-danger">*</span></label>
                            <select name="document_type" class="form-select" required>
                                @foreach($documentTypes as $dt)
                                    <option value="{{ $dt }}">{{ $dt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Confidentiality Level <span class="text-danger">*</span></label>
                            <select name="confidentiality" class="form-select" required>
                                <option value="Restricted">Restricted (Channel / Marked Only)</option>
                                <option value="Confidential">Confidential</option>
                                <option value="Internal">Internal Ministry Official</option>
                            </select>
                        </div>

                        <!-- Private Employee Channel Tagger (Search by Name, Designation, or Department) -->
                        <div class="col-12" id="employeeTaggerSection">
                            <div class="p-3 rounded-3 border border-2 border-primary-subtle bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                    <label class="form-label fw-bold text-navy small mb-0">
                                        <i class="bi bi-at text-primary me-1"></i>Tag Designated Employee(s) for This Channel <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" id="employeeTagSearch" class="form-control form-control-sm" style="max-width:270px;" placeholder="Filter by name, designation, or dept...">
                                </div>
                                <div id="employeeTagList" class="bg-white border rounded p-2" style="max-height:190px; overflow-y:auto;">
                                    @foreach($recipientUsers as $ru)
                                        @if($ru->id !== auth()->id())
                                            @php
                                                $desig = $ru->employee?->designation ?? $ru->primary_role;
                                                $deptName = $ru->employee?->department?->name ?? 'Ministry HQ';
                                            @endphp
                                            <label class="d-flex align-items-center gap-2 p-2 rounded hover-bg employee-tag-item border-bottom"
                                                   style="cursor:pointer; font-size:12.5px;"
                                                   data-search="{{ strtolower($ru->name . ' ' . $desig . ' ' . $deptName . ' ' . $ru->primary_role) }}">
                                                <input type="checkbox" name="tagged_user_ids[]" value="{{ $ru->id }}" class="form-check-input mt-0 tagged-emp-checkbox">
                                                <div class="flex-grow-1">
                                                    <strong class="text-navy">{{ $ru->name }}</strong>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1">{{ $desig }}</span>
                                                    <span class="text-muted ms-1">· {{ $deptName }}</span>
                                                </div>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                                <div class="form-text text-primary fw-semibold mt-1">
                                    <i class="bi bi-shield-check me-1"></i>Only checked employees (plus you) will have access to view, download, sign, or chat on this document.
                                </div>
                            </div>
                        </div>

                        <!-- Department Workflow Routing Fields -->
                        <div class="col-md-4 dept-only-field d-none">
                            <label class="form-label fw-semibold small">Originating Department</label>
                            <select name="origin_department_id" class="form-select">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ $userDeptId == $dept->id ? 'selected' : '' }}>{{ $dept->name }} ({{ $dept->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 dept-only-field d-none">
                            <label class="form-label fw-semibold small">Destination Office <span class="text-danger">*</span></label>
                            <select name="destination_department_id" id="destDeptSelect" class="form-select">
                                <option value="">Select Destination Office</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ ($dmaDept && $dmaDept->id === $dept->id) ? 'selected' : '' }}>{{ $dept->name }} ({{ $dept->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 dept-only-field d-none">
                            <label class="form-label fw-semibold small">Destined Approver / Officer</label>
                            <select name="destination_user_id" class="form-select">
                                <option value="">Any Authorized Officer in Office</option>
                                @foreach($recipientUsers as $ru)
                                    <option value="{{ $ru->id }}">{{ $ru->name }} — {{ $ru->employee?->designation ?? $ru->primary_role }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 dept-only-field d-none">
                            <label class="form-label fw-semibold small">Additional Marked Offices <span class="text-muted">(Hold Ctrl/Cmd to mark multiple)</span></label>
                            <select name="marked_department_ids[]" class="form-select" multiple size="3">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Encrypted File Upload -->
                        <div class="col-12">
                            <div class="p-3 rounded-3 border border-2 border-success-subtle bg-light">
                                <label class="form-label fw-bold text-navy small mb-1">
                                    <i class="bi bi-file-earmark-lock2-fill text-success me-1"></i>Upload File (Auto-Encrypted with AES-256-GCM · Version v1.0)
                                </label>
                                <input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                                <div class="form-text">Supports PDF, Word, Excel, PowerPoint, Images, CSV, TXT, ODT/ODS, ZIP (max 20 MB). Encrypted immediately at rest in private storage.</div>
                            </div>
                        </div>

                        <div class="col-md-6 dept-only-field d-none">
                            <label class="form-label fw-semibold small">Request Value (LRD) <span class="text-muted">(optional)</span></label>
                            <input type="number" step="0.01" min="0" name="amount_lrd" class="form-control" placeholder="0.00">
                        </div>
                        <div class="col-md-6 dept-only-field d-none">
                            <label class="form-label fw-semibold small">Request Value (USD) <span class="text-muted">(optional)</span></label>
                            <input type="number" step="0.01" min="0" name="amount_usd" class="form-control" placeholder="0.00">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold small">Message / Cover Summary <span class="text-danger">*</span></label>
                            <textarea name="summary" class="form-control" rows="3" required placeholder="Write instructions, context, or communication notes for the tagged employee(s) or office..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-navy fw-semibold">
                        <i class="bi bi-send-check-fill me-1"></i>Encrypt, Upload &amp; Send
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function setUploadMode(mode) {
    const isDirect = mode === 'direct_channel';
    document.getElementById('channelTypeInput').value = mode;
    document.getElementById('btnModeDirect').className = isDirect ? 'btn btn-primary fw-semibold' : 'btn btn-outline-primary fw-semibold';
    document.getElementById('btnModeDept').className = !isDirect ? 'btn btn-navy fw-semibold' : 'btn btn-outline-navy fw-semibold';
    document.getElementById('directChannelNotice').classList.toggle('d-none', !isDirect);
    document.getElementById('deptWorkflowNotice').classList.toggle('d-none', isDirect);
    document.getElementById('employeeTaggerSection').classList.toggle('d-none', !isDirect);

    document.querySelectorAll('.dept-only-field').forEach(el => {
        el.classList.toggle('d-none', isDirect);
    });

    const destSelect = document.getElementById('destDeptSelect');
    if (destSelect) destSelect.required = !isDirect;
}

document.addEventListener('DOMContentLoaded', function () {
    setUploadMode('direct_channel');

    const searchInput = document.getElementById('employeeTagSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.employee-tag-item').forEach(item => {
                const hay = item.getAttribute('data-search') || '';
                item.classList.toggle('d-none', q !== '' && !hay.includes(q));
            });
        });
    }
});
</script>
@endsection
