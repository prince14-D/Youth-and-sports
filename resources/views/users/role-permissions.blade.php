@extends('layouts.app')
@section('title', 'Edit Role Permissions — ' . $role->name)
@section('page-title', 'Role Permission Matrix')
@section('breadcrumb', 'HRMS › Users & Roles › ' . $role->name)

@section('content')
<div class="animate-in" style="max-width: 1120px; margin: 0 auto;">
    <div class="card border-0 shadow-sm mb-4 text-white" style="background: linear-gradient(135deg, #000a3d 0%, #0b1f4b 60%, #123f7a 100%); border-radius: 16px;">
        <div class="card-body p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="text-uppercase small fw-semibold opacity-75 mb-1">
                    <i class="bi bi-shield-lock-fill text-warning me-1"></i>Super Admin Role Configuration
                </div>
                <h4 class="fw-bold mb-1">Role: {{ $role->name }}</h4>
                <div class="small opacity-85">
                    Assigned to <strong>{{ $usersCount }}</strong> user account(s) &bull;
                    <strong id="rolePermCount">{{ count($assignedPermissions) }}</strong> active task permission(s)
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('users.index', ['tab' => 'roles']) }}" class="btn btn-light btn-sm text-navy fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Back to Roles Matrix
                </a>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('roles.permissions.update', $role) }}">
        @csrf
        @method('PUT')

        <div class="card border-0 shadow-sm mb-4" style="border-radius:12px;">
            <div class="card-body py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <input type="text" id="rolePermSearch" class="form-control form-control-sm" style="max-width:340px;" placeholder="Search task permissions...">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="toggleAllRolePerms(true)">Select All</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="toggleAllRolePerms(false)">Clear All</button>
                    <button type="submit" class="btn btn-navy btn-sm px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Save Role Permissions
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4">
            @foreach($permissionGroups as $group)
                <div class="col-12 col-lg-6 role-perm-card">
                    <div class="card border-0 shadow-sm h-100" style="border-radius:14px;">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold text-navy mb-0">
                                <i class="bi {{ $group['icon'] }} text-{{ $group['color'] }} me-2"></i>{{ $group['title'] }}
                            </h6>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-primary py-0 px-2" style="font-size:11px;" onclick="toggleRoleGroup('{{ $group['key'] }}', true)">All</button>
                                <button type="button" class="btn btn-outline-secondary py-0 px-2" style="font-size:11px;" onclick="toggleRoleGroup('{{ $group['key'] }}', false)">None</button>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            @foreach($group['items'] as $permName => $meta)
                                @php $checked = in_array($permName, $assignedPermissions, true); @endphp
                                <label class="d-flex align-items-start gap-2 p-2 rounded mb-1 role-perm-row {{ $checked ? 'bg-primary-subtle bg-opacity-25' : 'bg-light' }}"
                                       data-search="{{ strtolower($meta['label'] . ' ' . $meta['description'] . ' ' . $permName) }}"
                                       style="cursor:pointer;">
                                    <input type="checkbox" name="permissions[]" value="{{ $permName }}"
                                           class="form-check-input mt-1 role-perm-cb rgroup-{{ $group['key'] }}"
                                           {{ $checked ? 'checked' : '' }}
                                           onchange="updateRolePermCount()">
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold text-navy" style="font-size:12.5px;">{{ $meta['label'] }}</div>
                                        <div class="text-muted" style="font-size:11px;">{{ $meta['description'] }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-end mt-4">
            <button type="submit" class="btn btn-navy px-5 py-2 fw-semibold">
                <i class="bi bi-shield-check me-1"></i>Save Permissions for {{ $role->name }}
            </button>
        </div>
    </form>
</div>

<script>
function updateRolePermCount() {
    document.getElementById('rolePermCount').textContent = document.querySelectorAll('.role-perm-cb:checked').length;
}
function toggleRoleGroup(key, val) {
    document.querySelectorAll('.rgroup-' + key).forEach(cb => cb.checked = val);
    updateRolePermCount();
}
function toggleAllRolePerms(val) {
    document.querySelectorAll('.role-perm-cb').forEach(cb => cb.checked = val);
    updateRolePermCount();
}
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('rolePermSearch');
    if (input) {
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('.role-perm-card').forEach(card => {
                let any = false;
                card.querySelectorAll('.role-perm-row').forEach(row => {
                    const ok = q === '' || (row.getAttribute('data-search') || '').includes(q);
                    row.classList.toggle('d-none', !ok);
                    if (ok) any = true;
                });
                card.classList.toggle('d-none', !any);
            });
        });
    }
});
</script>
@endsection
