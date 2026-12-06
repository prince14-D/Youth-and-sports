@extends('layouts.app')
@section('title', 'Delegate Task Permissions — ' . $user->name)
@section('page-title', 'Task Permission Delegation')
@section('breadcrumb', 'HRMS › Users & Roles › Delegate Tasks')

@section('content')
<div class="animate-in" style="max-width: 1120px; margin: 0 auto;">
    <div class="card border-0 shadow-sm mb-4 text-white" style="background: linear-gradient(135deg, #000a3d 0%, #0b1f4b 60%, #123f7a 100%); border-radius: 16px;">
        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="text-uppercase small fw-semibold opacity-75 mb-1">
                    <i class="bi bi-key-fill text-warning me-1"></i>Super Admin Task Delegation
                </div>
                <h4 class="fw-bold mb-1">{{ $user->name }}</h4>
                <div class="small opacity-85">
                    {{ $user->email }}
                    &bull; Primary Role: <span class="badge bg-warning text-dark">{{ $user->primary_role }}</span>
                    @if($user->employee)
                        &bull; {{ $user->employee->designation }} ({{ $user->employee->department?->name ?? 'Ministry HQ' }})
                    @endif
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-light btn-sm fw-semibold">
                    <i class="bi bi-pencil me-1"></i>Edit Account / Role
                </a>
                <a href="{{ route('users.index') }}" class="btn btn-light btn-sm text-navy fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back to Users
                </a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="small text-muted">Inherited from Role ({{ $user->primary_role }})</div>
                    <div class="fs-3 fw-bold text-success">{{ count($rolePermissions) }}</div>
                    <div class="small text-muted">Included automatically by role</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="small text-muted">Extra Delegated Task Permissions</div>
                    <div class="fs-3 fw-bold text-primary" id="delegatedCountDisplay">{{ count($directPermissions) }}</div>
                    <div class="small text-muted">Assigned directly by Super Admin</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <label class="form-label small fw-bold text-navy mb-1"><i class="bi bi-search me-1"></i>Quick Filter Tasks</label>
                    <input type="text" id="permSearchInput" class="form-control form-control-sm" placeholder="Search e.g. approve, asset, payroll, backup...">
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('users.permissions.update', $user) }}" id="delegatePermissionsForm">
        @csrf
        @method('PUT')

        <div class="alert alert-info border-0 shadow-sm small d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" style="border-radius:12px;">
            <div>
                <i class="bi bi-info-circle-fill me-1"></i>
                Check any additional task below to let <strong>{{ $user->name }}</strong> perform that task without changing their primary role. Green locked items are already included in their <strong>{{ $user->primary_role }}</strong> role.
            </div>
            <button type="button" class="btn btn-outline-danger btn-sm fw-semibold" onclick="revokeAllExtra()">
                <i class="bi bi-x-circle me-1"></i>Clear All Extra Tasks
            </button>
        </div>

        <div class="row g-4">
            @foreach($permissionGroups as $group)
                <div class="col-12 col-lg-6 perm-group-card">
                    <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-navy mb-0">
                                <i class="bi {{ $group['icon'] }} text-{{ $group['color'] }} me-2"></i>{{ $group['title'] }}
                            </h6>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary py-0 px-2" style="font-size:11px;" onclick="toggleGroup('{{ $group['key'] }}', true)">All</button>
                                <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size:11px;" onclick="toggleGroup('{{ $group['key'] }}', false)">None</button>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            @foreach($group['items'] as $permName => $meta)
                                @php
                                    $inRole = in_array($permName, $rolePermissions, true);
                                    $isDirect = in_array($permName, $directPermissions, true);
                                @endphp
                                <label class="d-flex align-items-start gap-2 p-2 rounded mb-1 perm-row {{ $inRole ? 'bg-success-subtle bg-opacity-25' : ($isDirect ? 'bg-primary-subtle bg-opacity-25 border border-primary-subtle' : 'bg-light') }}"
                                       data-search="{{ strtolower($meta['label'] . ' ' . $meta['description'] . ' ' . $permName) }}"
                                       style="cursor: {{ $inRole ? 'default' : 'pointer' }};">
                                    @if($inRole)
                                        <input type="checkbox" class="form-check-input mt-1" checked disabled>
                                    @else
                                        <input type="checkbox" name="permissions[]" value="{{ $permName }}"
                                               class="form-check-input mt-1 extra-perm-cb group-{{ $group['key'] }}"
                                               {{ $isDirect ? 'checked' : '' }}
                                               onchange="updateDelegatedCount()">
                                    @endif
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-1">
                                            <span class="fw-semibold text-navy" style="font-size:12.5px;">{{ $meta['label'] }}</span>
                                            @if($inRole)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;">Included in Role</span>
                                            @elseif($isDirect)
                                                <span class="badge bg-primary text-white" style="font-size:10px;">Delegated Task</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size:11px;">{{ $meta['description'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm mt-4" style="border-radius:14px;">
            <div class="card-body p-4">
                <div class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label fw-bold text-navy small">Task Delegation Reason / Note <span class="text-muted">(logged in Audit Trail &amp; sent to user)</span></label>
                        <input type="text" name="delegation_note" class="form-control" placeholder="e.g. Authorized to cover leave approvals & asset assignments for Q4">
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="submit" class="btn btn-navy fw-semibold w-100 py-2">
                            <i class="bi bi-shield-check me-1"></i>Save Delegated Task Permissions
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @if($delegationLogs->isNotEmpty())
    <div class="card border-0 shadow-sm mt-4" style="border-radius:14px;">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="fw-bold text-navy mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Task Delegation Audit History</h6>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Admin</th>
                        <th>Changes &amp; Note</th>
                        <th class="pe-3 text-end">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($delegationLogs as $dl)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $dl->user_name ?? 'System' }}</td>
                            <td class="text-muted">{{ $dl->description }}</td>
                            <td class="pe-3 text-end text-muted">{{ $dl->created_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<script>
function updateDelegatedCount() {
    const count = document.querySelectorAll('.extra-perm-cb:checked').length;
    const el = document.getElementById('delegatedCountDisplay');
    if (el) el.textContent = count;
}

function toggleGroup(key, checked) {
    document.querySelectorAll('.group-' + key).forEach(cb => {
        if (!cb.closest('.perm-row').classList.contains('d-none')) {
            cb.checked = checked;
        }
    });
    updateDelegatedCount();
}

function revokeAllExtra() {
    document.querySelectorAll('.extra-perm-cb').forEach(cb => cb.checked = false);
    updateDelegatedCount();
}

document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('permSearchInput');
    if (input) {
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.perm-group-card').forEach(card => {
                let anyVisible = false;
                card.querySelectorAll('.perm-row').forEach(row => {
                    const hay = row.getAttribute('data-search') || '';
                    const match = q === '' || hay.includes(q);
                    row.classList.toggle('d-none', !match);
                    if (match) anyVisible = true;
                });
                card.classList.toggle('d-none', !anyVisible);
            });
        });
    }
});
</script>
@endsection
