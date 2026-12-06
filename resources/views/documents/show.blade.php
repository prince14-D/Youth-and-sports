@extends('layouts.app')
@section('title', $document->tracking_number . ' — Document & Channel')
@section('page-title', ($document->isDirectChannel() ? 'Private Employee Channel: ' : 'Document File: ') . $document->tracking_number)
@section('breadcrumb', 'HRMS › Documents & Channels › ' . $document->tracking_number)

@section('content')
<div class="animate-in">
    <div class="page-header flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <span class="badge bg-navy font-monospace fs-6">{{ $document->tracking_number }}</span>
                @if($document->isDirectChannel())
                    <span class="badge bg-info text-dark fs-6"><i class="bi bi-lock-fill me-1"></i>Private Employee Channel</span>
                @endif
                <span class="badge {{ $document->status_badge_class }} fs-6">{{ $document->display_status }}</span>
                <span class="badge bg-light text-navy border"><i class="bi bi-layers me-1"></i>{{ $document->current_version ?? 'v1.0' }}</span>
                <span class="badge bg-light text-dark border">{{ $document->document_year ?? $document->created_at?->format('Y') }}</span>
                <span class="badge {{ $document->priority_badge_class }}">{{ $document->priority }}</span>
            </div>
            <h1 class="mb-0">{{ $document->subject }}</h1>
            <p class="mb-0 small text-muted">
                {{ $document->document_type }} &bull; Uploaded {{ $document->created_at?->format('d M Y, h:i A') }} by <strong>{{ $document->sender?->name }}</strong>
                @if($document->sender?->employee?->designation) ({{ $document->sender->employee->designation }}) @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('documents.slip-pdf', $document) }}" class="btn btn-outline-danger fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Docket &amp; Signatures PDF
            </a>
            <a href="{{ route('documents.index') }}" class="btn btn-outline-navy fw-semibold">
                <i class="bi bi-arrow-left me-1"></i>Back to Hub
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">{{ $errors->first() }}</div>
    @endif

    <!-- Channel / Location Security Banner -->
    <div class="alert {{ $document->isDirectChannel() ? 'alert-info' : ($document->status === 'Returned' ? 'alert-warning' : ($document->status === 'Approved' ? 'alert-success' : 'alert-primary')) }} border-0 shadow-sm d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4" style="border-radius:12px;">
        <div>
            @if($document->isDirectChannel())
                <div class="small text-uppercase fw-bold"><i class="bi bi-shield-lock-fill me-1"></i>Strict Channel-Only Privacy Enforced (AES-256-GCM Encrypted)</div>
                <div class="fs-5 fw-bold text-navy">{{ $channelMembers->count() }} Authorized Channel Member(s)</div>
                <div class="small">Only the sender and explicitly tagged employees below can view, chat, sign, or download files in this channel.</div>
            @else
                <div class="small text-uppercase fw-bold"><i class="bi bi-geo-alt-fill me-1"></i>Current Office Holding File:</div>
                <div class="fs-5 fw-bold text-navy">{{ $document->currentDepartment?->name ?? '—' }}</div>
                <div class="small">
                    Arrived {{ ($document->received_at_current_office_at ?? $document->updated_at)?->diffForHumans() }}
                    @if($document->currentHandler) &bull; Last acted by <strong>{{ $document->currentHandler->name }}</strong>@endif
                </div>
            @endif
        </div>
        <div class="small text-md-end">
            <div><strong>Versions:</strong> {{ max(1, $document->versions->count()) }} ({{ $document->current_version ?? 'v1.0' }})</div>
            <div><strong>Electronic Signatures:</strong> {{ $document->signatures->count() }}</div>
            <div><strong>Audit Events:</strong> {{ $auditLogs->count() }}</div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Main Workspace (Tabbed: Overview & Channel Chat | Versions | Digital Signatures | Audit & Routing Logs) -->
        <div class="col-12 col-xl-8">
            <ul class="nav nav-pills mb-3 gap-2" id="docWorkspaceTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold" id="tab-overview-btn" data-bs-toggle="pill" data-bs-target="#tab-overview" type="button">
                        <i class="bi bi-chat-square-text-fill me-1"></i>Overview &amp; Channel ({{ $document->channelMessages->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold" id="tab-versions-btn" data-bs-toggle="pill" data-bs-target="#tab-versions" type="button">
                        <i class="bi bi-layers-fill me-1"></i>Versions ({{ $document->versions->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold" id="tab-signatures-btn" data-bs-toggle="pill" data-bs-target="#tab-signatures" type="button">
                        <i class="bi bi-pen-fill me-1"></i>Digital Signatures ({{ $document->signatures->count() }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-semibold" id="tab-audit-btn" data-bs-toggle="pill" data-bs-target="#tab-audit" type="button">
                        <i class="bi bi-shield-check me-1"></i>Tracking &amp; Audit Logs ({{ $auditLogs->count() }})
                    </button>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: Overview, Encrypted File, Channel Members & Employee Communication Workflow -->
                <div class="tab-pane fade show active" id="tab-overview" role="tabpanel">
                    <div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-file-earmark-lock2-fill me-2 text-success"></i>Document Summary &amp; Current Encrypted File</h5>
                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-lock-fill me-1"></i>AES-256-GCM</span>
                        </div>
                        <div class="card-body">
                            @if($document->amount_lrd || $document->amount_usd)
                                <div class="row g-3 mb-3">
                                    @if($document->amount_lrd)
                                    <div class="col-md-6">
                                        <div class="p-3 rounded bg-light border">
                                            <div class="small text-muted">Requested Amount (LRD)</div>
                                            <div class="fs-4 fw-bold text-success font-monospace">LRD {{ number_format((float)$document->amount_lrd, 2) }}</div>
                                        </div>
                                    </div>
                                    @endif
                                    @if($document->amount_usd)
                                    <div class="col-md-6">
                                        <div class="p-3 rounded bg-light border">
                                            <div class="small text-muted">Requested Amount (USD)</div>
                                            <div class="fs-4 fw-bold text-primary font-monospace">USD {{ number_format((float)$document->amount_usd, 2) }}</div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            @endif

                            <div class="p-3 rounded bg-light border mb-3" style="white-space: pre-line;">{{ $document->summary }}</div>

                            @if($document->latest_feedback)
                                <div class="p-3 rounded border-start border-4 {{ $document->status === 'Returned' ? 'border-warning bg-warning-subtle' : ($document->status === 'Approved' ? 'border-success bg-success-subtle' : 'border-info bg-info-subtle') }} mb-3">
                                    <div class="small fw-bold text-navy mb-1">
                                        <i class="bi bi-chat-left-quote-fill me-1"></i>Latest Decision / Feedback
                                        @if($document->latestFeedbackUser)
                                            — {{ $document->latestFeedbackUser->name }} ({{ $document->latestFeedbackUser->primary_role }})
                                        @endif
                                    </div>
                                    <div class="small text-dark">{{ $document->latest_feedback }}</div>
                                </div>
                            @endif

                            @if($document->attachment_path)
                                <div class="p-3 rounded-3 border bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                            <i class="bi bi-file-earmark-lock2-fill fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold small text-navy">{{ $document->attachment_filename }}</div>
                                            <div class="text-muted" style="font-size:11.5px;">Current Official File ({{ $document->current_version ?? 'v1.0' }}) · Decrypted on-the-fly for channel members only</div>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('documents.attachment', [$document, 'preview' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i>Preview
                                        </a>
                                        <a href="{{ route('documents.attachment', $document) }}" class="btn btn-sm btn-navy">
                                            <i class="bi bi-download me-1"></i>Download
                                        </a>
                                    </div>
                                </div>
                            @endif

                            <!-- Channel Members & Tagging Section -->
                            <div class="mt-3 pt-3 border-top">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                    <div class="small fw-bold text-navy">
                                        <i class="bi bi-people-fill text-primary me-1"></i>
                                        {{ $document->isDirectChannel() ? 'Private Channel Members (ONLY these employees can view):' : 'Authorized Offices & Tagged Channel Members:' }}
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-primary py-1 px-2 small fw-semibold" data-bs-toggle="modal" data-bs-target="#tagMemberModal">
                                        <i class="bi bi-person-plus-fill me-1"></i>Tag Employee into Channel
                                    </button>
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($channelMembers as $member)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-2">
                                            <i class="bi bi-person-check-fill me-1"></i>{{ $member->name }}
                                            <span class="text-muted fw-normal">({{ $member->employee?->designation ?? $member->primary_role }})</span>
                                            @if((int)$member->id === (int)$document->sender_id)
                                                <span class="badge bg-navy text-white ms-1" style="font-size:9px;">Sender</span>
                                            @endif
                                        </span>
                                    @endforeach
                                    @if(!$document->isDirectChannel())
                                        @foreach($markedDepartments as $md)
                                            <span class="badge bg-light text-dark border py-1 px-2"><i class="bi bi-building me-1"></i>{{ $md->name }}</span>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Employee Communication Workflow Channel Thread -->
                    <div class="card border-0 shadow-sm" style="border-radius:14px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-chat-dots-fill me-2 text-primary"></i>Employee Communication Channel</h5>
                            <span class="badge bg-light text-dark border">{{ $document->channelMessages->count() }} Message(s)</span>
                        </div>
                        <div class="card-body">
                            <div class="mb-4" style="max-height:360px; overflow-y:auto;">
                                @forelse($document->channelMessages as $msg)
                                    @php $isMe = (int) $msg->user_id === (int) auth()->id(); @endphp
                                    <div class="d-flex flex-column {{ $isMe ? 'align-items-end' : 'align-items-start' }} mb-3">
                                        <div class="p-3 rounded-3 {{ $isMe ? 'bg-navy text-white' : 'bg-light border text-dark' }}" style="max-width:85%;">
                                            <div class="d-flex justify-content-between align-items-center gap-3 mb-1" style="font-size:11.5px;">
                                                <strong>{{ $msg->user?->name ?? 'Staff' }}</strong>
                                                <span style="opacity:.8;">{{ $msg->user?->employee?->designation ?? $msg->user?->primary_role }} &bull; {{ $msg->created_at?->format('d M, h:i A') }}</span>
                                            </div>
                                            <div class="small" style="white-space:pre-line;">{{ $msg->message }}</div>
                                            @if($msg->attachment_path)
                                                <div class="mt-2 pt-2 border-top {{ $isMe ? 'border-light border-opacity-25' : '' }}">
                                                    <a href="{{ route('documents.messages.attachment', [$document, $msg, 'preview' => 1]) }}" target="_blank" class="btn btn-xs {{ $isMe ? 'btn-light text-navy' : 'btn-outline-primary' }} py-0 px-2 small">
                                                        <i class="bi bi-paperclip me-1"></i>{{ $msg->attachment_original_name ?: 'Encrypted File' }}
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-4 text-muted small">
                                        <i class="bi bi-chat-square-dots fs-3 d-block mb-1 opacity-50"></i>
                                        No messages in this channel yet. Start collaborating securely below!
                                    </div>
                                @endforelse
                            </div>

                            <form method="POST" action="{{ route('documents.messages.store', $document) }}" enctype="multipart/form-data" class="border-top pt-3">
                                @csrf
                                <div class="mb-2">
                                    <textarea name="message" class="form-control form-control-sm" rows="2" required placeholder="Type a message to channel members..."></textarea>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-6">
                                        <input type="file" name="channel_attachment" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                                            <i class="bi bi-send-fill me-1"></i>Send to Channel
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Version Control & Revision History -->
                <div class="tab-pane fade" id="tab-versions" role="tabpanel">
                    <div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-layers-fill me-2 text-primary"></i>Document Version Control &amp; Revision History</h5>
                            <span class="badge bg-navy">Latest: {{ $document->current_version ?? 'v1.0' }}</span>
                        </div>
                        <div class="card-body">
                            @if($canUploadVersion)
                            <form method="POST" action="{{ route('documents.versions.store', $document) }}" enctype="multipart/form-data" class="p-3 rounded-3 bg-light border mb-4">
                                @csrf
                                <h6 class="fw-bold text-navy small mb-2"><i class="bi bi-cloud-arrow-up-fill text-success me-1"></i>Upload New Document Revision (Encrypted)</h6>
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <input type="file" name="version_file" class="form-control form-control-sm" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                                    </div>
                                    <div class="col-md-5">
                                        <input type="text" name="change_notes" class="form-control form-control-sm" required placeholder="Describe what changed in this revision...">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">Upload</button>
                                    </div>
                                </div>
                            </form>
                            @endif

                            <div class="table-responsive">
                                <table class="table table-hover align-middle small mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Version</th>
                                            <th>File &amp; Change Notes</th>
                                            <th>Uploaded By</th>
                                            <th>SHA-256 Integrity</th>
                                            <th class="text-end">File</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($document->versions as $ver)
                                            <tr>
                                                <td>
                                                    <span class="badge {{ $loop->first ? 'bg-success' : 'bg-secondary' }}">{{ $ver->version_label }}</span>
                                                    @if($loop->first)<div class="text-success" style="font-size:10px;">Current</div>@endif
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-navy">{{ $ver->original_name }}</div>
                                                    <div class="text-muted">{{ $ver->change_notes }}</div>
                                                    <small class="text-muted">{{ $ver->file_size }}</small>
                                                </td>
                                                <td>
                                                    <div>{{ $ver->uploader?->name ?? 'System' }}</div>
                                                    <small class="text-muted">{{ $ver->created_at?->format('d M Y, h:i A') }}</small>
                                                </td>
                                                <td>
                                                    @if($ver->sha256_hash)
                                                        <code class="text-primary" style="font-size:10.5px;" title="{{ $ver->sha256_hash }}">{{ substr($ver->sha256_hash, 0, 14) }}...</code>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('documents.versions.download', [$document, $ver, 'preview' => 1]) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2"><i class="bi bi-eye"></i></a>
                                                    <a href="{{ route('documents.versions.download', [$document, $ver]) }}" class="btn btn-xs btn-navy py-0 px-2"><i class="bi bi-download"></i></a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">No revision history recorded yet. Upload a file or new version above to start version tracking.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Electronic Digital Signatures -->
                <div class="tab-pane fade" id="tab-signatures" role="tabpanel">
                    <div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-pen-fill me-2 text-success"></i>Electronic Digital Signatures</h5>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $document->signatures->count() }} Signed</span>
                        </div>
                        <div class="card-body">
                            @if($document->signatures->isNotEmpty())
                                <div class="row g-3 mb-4">
                                    @foreach($document->signatures as $sig)
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-3 border bg-light h-100">
                                                <div class="bg-white border rounded p-2 text-center mb-2" style="min-height:74px; display:flex; align-items:center; justify-content:center;">
                                                    @if($sig->signature_type === 'drawn')
                                                        <img src="{{ $sig->signature_data }}" alt="Signature of {{ $sig->signer_name }}" style="max-height:64px; max-width:100%;">
                                                    @else
                                                        <span style="font-family:'Brush Script MT','Segoe Script',cursive; font-size:28px; color:#000a60;">{{ $sig->signature_data }}</span>
                                                    @endif
                                                </div>
                                                <div class="fw-bold text-navy small">{{ $sig->signer_name }}</div>
                                                <div class="text-muted" style="font-size:11.5px;">{{ $sig->signer_designation }} ({{ $sig->signer_role }})</div>
                                                @if($sig->remarks)
                                                    <div class="small fst-italic text-dark mt-1">"{{ $sig->remarks }}"</div>
                                                @endif
                                                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center" style="font-size:10.5px;">
                                                    <span class="text-muted">{{ $sig->signed_at?->format('d M Y, h:i A') }}</span>
                                                    <code class="text-success"><i class="bi bi-patch-check-fill me-1"></i>{{ strtoupper(substr($sig->certificate_hash, 0, 12)) }}</code>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($canSign)
                            <div class="p-3 rounded-3 border border-2 border-success-subtle bg-white">
                                <h6 class="fw-bold text-navy mb-2"><i class="bi bi-vector-pen text-success me-1"></i>Sign This Document Electronically</h6>
                                <p class="small text-muted mb-3">Your signature is cryptographically sealed with SHA-256 against tracking # <strong>{{ $document->tracking_number }}</strong> ({{ $document->current_version ?? 'v1.0' }}), your identity, IP address, and timestamp.</p>

                                <div class="btn-group btn-group-sm mb-3">
                                    <button type="button" id="sigModeDrawnBtn" class="btn btn-navy" onclick="setSigMode('drawn')"><i class="bi bi-brush me-1"></i>Draw Signature</button>
                                    <button type="button" id="sigModeTypedBtn" class="btn btn-outline-navy" onclick="setSigMode('typed')"><i class="bi bi-fonts me-1"></i>Type Official Signature</button>
                                </div>

                                <form method="POST" action="{{ route('documents.sign', $document) }}" id="digitalSignForm">
                                    @csrf
                                    <input type="hidden" name="signature_type" id="sigTypeInput" value="drawn">
                                    <input type="hidden" name="signature_data" id="sigDataInput" value="">

                                    <div id="sigDrawnBox" class="mb-3">
                                        <canvas id="signatureCanvas" width="560" height="150" class="border rounded bg-light w-100" style="touch-action:none; cursor:crosshair; max-width:560px;"></canvas>
                                        <div class="mt-1">
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 small" onclick="clearSignaturePad()">
                                                <i class="bi bi-eraser me-1"></i>Clear Pad
                                            </button>
                                        </div>
                                    </div>

                                    <div id="sigTypedBox" class="mb-3 d-none">
                                        <input type="text" id="typedSigInput" class="form-control mb-2" value="{{ auth()->user()?->name }}" placeholder="Type your full legal name...">
                                        <div class="p-3 rounded border bg-light text-center">
                                            <span id="typedSigPreview" style="font-family:'Brush Script MT','Segoe Script',cursive; font-size:32px; color:#000a60;">{{ auth()->user()?->name }}</span>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Signing Remarks <span class="text-muted">(optional)</span></label>
                                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="e.g. Reviewed & Approved for execution">
                                    </div>

                                    <button type="submit" class="btn btn-success fw-semibold px-4">
                                        <i class="bi bi-patch-check-fill me-1"></i>Apply Electronic Signature &amp; Seal
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- TAB 4: Routing Trail & Complete Audit Log (Upload / View / Edit / Download / Sign) -->
                <div class="tab-pane fade" id="tab-audit" role="tabpanel">
                    <div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2 text-primary"></i>Movement, Approval &amp; Revision Trail</h5>
                            <span class="badge bg-light text-dark border">{{ $document->routingLogs->count() }} Event(s)</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                @foreach($document->routingLogs as $log)
                                    <div class="list-group-item px-4 py-3">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div>
                                                <span class="badge text-uppercase me-1 {{ $log->action_badge_class }}">{{ $log->action_label }}</span>
                                                <strong class="text-navy small">{{ $log->fromDepartment?->name ?? 'Origin' }} &rarr; {{ $log->toDepartment?->name ?? '—' }}</strong>
                                                @if($log->targetUser)
                                                    <span class="badge bg-light text-primary border ms-1" style="font-size:10.5px;">Attn: {{ $log->targetUser->name }}</span>
                                                @endif
                                            </div>
                                            <small class="text-muted">{{ $log->acted_at?->format('d M Y, h:i A') }}</small>
                                        </div>
                                        <div class="small mt-1"><strong>{{ $log->actor_name }}</strong> <span class="badge bg-light text-dark border" style="font-size:10px;">{{ $log->actor_role }}</span></div>
                                        @if($log->minutes_note)
                                            <div class="mt-2 p-2 px-3 rounded bg-light small text-dark border-start border-3 border-primary">{{ $log->minutes_note }}</div>
                                        @endif
                                        @if($log->attachment_path)
                                            <div class="mt-2">
                                                <a href="{{ route('documents.logs.attachment', [$document, $log, 'preview' => 1]) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2 small">
                                                    <i class="bi bi-paperclip me-1"></i>{{ $log->attachment_original_name ?: basename($log->attachment_path) }}
                                                </a>
                                            </div>
                                        @endif
                                        <div class="mt-1 font-monospace text-primary" style="font-size:11px;">
                                            <i class="bi bi-fingerprint me-1"></i>{{ $log->digital_signature }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm" style="border-radius:14px;">
                        <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-bold text-navy"><i class="bi bi-shield-check me-2 text-success"></i>Complete Security Audit Log (Uploads, Views, Edits &amp; Downloads)</h5>
                            <span class="badge bg-light text-dark border">Latest {{ $auditLogs->count() }}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Action</th>
                                        <th>User</th>
                                        <th>Details</th>
                                        <th>IP Address</th>
                                        <th class="pe-3 text-end">Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($auditLogs as $al)
                                        <tr>
                                            <td class="ps-3"><span class="badge bg-light text-navy border text-uppercase" style="font-size:10px;">{{ str_replace('document_', '', $al->action) }}</span></td>
                                            <td class="fw-semibold">{{ $al->user_name ?? 'System' }}</td>
                                            <td class="text-muted">{{ $al->description }}</td>
                                            <td class="font-monospace" style="font-size:11px;">{{ $al->ip_address }}</td>
                                            <td class="pe-3 text-end text-muted">{{ $al->created_at?->format('d M Y, h:i:s A') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center py-3 text-muted">No audit events recorded yet.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Sidebar: Review, Approve, Revert, Forward & Resubmit Panel -->
        <div class="col-12 col-xl-4">
            @if($canResubmit)
            <div class="card border-0 shadow-sm border-top border-4 border-warning mb-4" style="border-radius:14px;">
                <div class="card-header bg-warning text-dark py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-arrow-repeat me-2"></i>Document Reverted — Revise &amp; Resubmit</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('documents.resubmit', $document) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Upload Revised Document (New Version)</label>
                            <input type="file" name="revised_attachment" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Response to Feedback <span class="text-danger">*</span></label>
                            <textarea name="minutes_note" class="form-control form-control-sm" rows="3" required placeholder="Describe revisions made..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning text-dark fw-bold w-100">
                            <i class="bi bi-send-check-fill me-1"></i>Resubmit Revised File
                        </button>
                    </form>
                </div>
            </div>
            @endif

            @if($canAct && $document->status !== 'Returned')
            <div class="card border-0 shadow-sm mb-4" style="border-radius:14px;">
                <div class="card-header bg-navy text-white py-3">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-check2-square me-2"></i>Review, Approval &amp; Actions</h6>
                </div>
                <div class="card-body">
                    @if($document->status === 'In Transit')
                        <form method="POST" action="{{ route('documents.receive', $document) }}" class="mb-3 pb-3 border-bottom">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                <i class="bi bi-inbox-fill me-1"></i>Acknowledge Receipt
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('documents.action', $document) }}" enctype="multipart/form-data" class="mb-4 pb-3 border-bottom">
                        @csrf
                        <label class="form-label small fw-bold">Official Decision / Review Remarks</label>
                        <textarea name="minutes_note" class="form-control form-control-sm mb-2" rows="3" placeholder="Enter approval remarks, feedback, or revision reason..."></textarea>

                        <label class="form-label small fw-semibold text-muted">Attach Updated / Signed File <span class="text-muted">(optional)</span></label>
                        <input type="file" name="response_attachment" class="form-control form-control-sm mb-3" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">

                        <div class="d-grid gap-2">
                            <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-check-circle-fill me-1"></i>Approve Document
                            </button>
                            <button type="submit" name="decision" value="feedback" class="btn btn-info text-dark btn-sm fw-semibold">
                                <i class="bi bi-chat-left-text-fill me-1"></i>Record Feedback (Keep Open)
                            </button>
                            <div class="d-flex gap-2">
                                <button type="submit" name="decision" value="revert" class="btn btn-warning text-dark btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Revert
                                </button>
                                <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm flex-fill fw-semibold">
                                    <i class="bi bi-x-circle me-1"></i>Reject
                                </button>
                            </div>
                            <button type="submit" name="decision" value="complete" class="btn btn-outline-success btn-sm fw-semibold">
                                <i class="bi bi-archive-fill me-1"></i>Mark Completed / Archive
                            </button>
                        </div>
                    </form>

                    @if(!$document->isDirectChannel())
                    <form method="POST" action="{{ route('documents.forward', $document) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label small fw-bold">Minute &amp; Forward to Another Office / Person</label>
                        <select name="to_department_id" class="form-select form-select-sm mb-2" required>
                            <option value="">Select Next Office</option>
                            @foreach($departments as $dept)
                                @if($dept->id !== $document->current_department_id)
                                    <option value="{{ $dept->id }}">{{ $dept->name }} ({{ $dept->code }})</option>
                                @endif
                            @endforeach
                        </select>
                        <select name="to_user_id" class="form-select form-select-sm mb-2">
                            <option value="">Destined Person (Optional)</option>
                            @foreach($recipientUsers as $ru)
                                <option value="{{ $ru->id }}">{{ $ru->name }} — {{ $ru->employee?->designation ?? $ru->primary_role }}</option>
                            @endforeach
                        </select>
                        <textarea name="minutes_note" class="form-control form-control-sm mb-2" rows="2" required placeholder="Forwarding note..."></textarea>
                        <input type="file" name="response_attachment" class="form-control form-control-sm mb-2" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                        <button type="submit" class="btn btn-navy btn-sm w-100 fw-semibold">
                            <i class="bi bi-forward-fill me-1"></i>Minute &amp; Forward File
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endif

            @if($canFeedback)
            <div class="card border-0 shadow-sm" style="border-radius:14px;">
                <div class="card-header bg-light border-bottom py-3">
                    <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-chat-dots-fill text-primary me-2"></i>Quick Official Feedback</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('documents.feedback', $document) }}" enctype="multipart/form-data">
                        @csrf
                        <textarea name="feedback_note" class="form-control form-control-sm mb-2" rows="3" required placeholder="Post official feedback or clarification..."></textarea>
                        <input type="file" name="feedback_attachment" class="form-control form-control-sm mb-2" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.csv,.txt,.rtf,.odt,.ods,.zip">
                        <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                            <i class="bi bi-send me-1"></i>Post Feedback
                        </button>
                    </form>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Tag Additional Designated Employee into Channel Modal -->
<div class="modal fade" id="tagMemberModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('documents.channel-members.store', $document) }}">
                @csrf
                <div class="modal-header bg-navy text-white">
                    <h5 class="modal-title"><i class="bi bi-person-plus-fill me-2"></i>Tag Designated Employee into Channel</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted">Select an employee by name &amp; designation to grant them private access to this document channel.</p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Select Employee (Name — Designation) <span class="text-danger">*</span></label>
                        <select name="member_user_id" class="form-select" required>
                            <option value="">Choose employee...</option>
                            @foreach($recipientUsers as $ru)
                                @if(!in_array((int)$ru->id, $document->effectiveChannelMemberIds(), true))
                                    <option value="{{ $ru->id }}">
                                        {{ $ru->name }} — {{ $ru->employee?->designation ?? $ru->primary_role }}{{ $ru->employee?->department ? ' (' . $ru->employee->department->name . ')' : '' }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">Note <span class="text-muted">(optional)</span></label>
                        <input type="text" name="note" class="form-control" placeholder="e.g. Tagged for technical review and sign-off">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-check-lg me-1"></i>Tag &amp; Grant Access</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let sigMode = 'drawn';
let hasDrawn = false;

function setSigMode(mode) {
    sigMode = mode;
    document.getElementById('sigTypeInput').value = mode;
    document.getElementById('sigModeDrawnBtn').className = mode === 'drawn' ? 'btn btn-navy' : 'btn btn-outline-navy';
    document.getElementById('sigModeTypedBtn').className = mode === 'typed' ? 'btn btn-navy' : 'btn btn-outline-navy';
    document.getElementById('sigDrawnBox').classList.toggle('d-none', mode !== 'drawn');
    document.getElementById('sigTypedBox').classList.toggle('d-none', mode !== 'typed');
}

function clearSignaturePad() {
    const canvas = document.getElementById('signatureCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    hasDrawn = false;
}

document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('signatureCanvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.strokeStyle = '#000a60';
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        let drawing = false;

        function getPos(e) {
            const rect = canvas.getBoundingClientRect();
            const scaleX = canvas.width / rect.width;
            const scaleY = canvas.height / rect.height;
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return { x: (clientX - rect.left) * scaleX, y: (clientY - rect.top) * scaleY };
        }

        function startDraw(e) {
            e.preventDefault();
            drawing = true;
            hasDrawn = true;
            const p = getPos(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
        }

        function moveDraw(e) {
            if (!drawing) return;
            e.preventDefault();
            const p = getPos(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        }

        function endDraw() { drawing = false; }

        canvas.addEventListener('mousedown', startDraw);
        canvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', endDraw);
        canvas.addEventListener('touchstart', startDraw, { passive: false });
        canvas.addEventListener('touchmove', moveDraw, { passive: false });
        window.addEventListener('touchend', endDraw);
    }

    const typedInput = document.getElementById('typedSigInput');
    const typedPreview = document.getElementById('typedSigPreview');
    if (typedInput && typedPreview) {
        typedInput.addEventListener('input', () => {
            typedPreview.textContent = typedInput.value || 'Signature Preview';
        });
    }

    const signForm = document.getElementById('digitalSignForm');
    if (signForm) {
        signForm.addEventListener('submit', function (e) {
            const dataInput = document.getElementById('sigDataInput');
            if (sigMode === 'drawn') {
                if (!hasDrawn) {
                    e.preventDefault();
                    alert('Please draw your signature on the pad first (or switch to Type Official Signature).');
                    return;
                }
                dataInput.value = canvas.toDataURL('image/png');
            } else {
                const val = (typedInput?.value || '').trim();
                if (val.length < 2) {
                    e.preventDefault();
                    alert('Please enter your full legal name for the electronic signature.');
                    return;
                }
                dataInput.value = val;
            }
        });
    }
});
</script>
@endsection
