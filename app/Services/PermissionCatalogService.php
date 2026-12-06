<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;

class PermissionCatalogService
{
    /**
     * Organized Ministry task groups with plain-English labels & descriptions
     * so System Administrators can easily delegate specific tasks to any user or role.
     */
    public static function groupedPermissions(): array
    {
        $allDbPermissions = Permission::orderBy('name')->pluck('name')->all();
        $dbSet = array_flip($allDbPermissions);

        $groups = [
            [
                'key'   => 'documents',
                'title' => 'Documents, Channels, Versioning & Signatures',
                'icon'  => 'bi-folder-symlink',
                'color' => 'primary',
                'items' => [
                    'view document workflow'    => ['View Documents & Channels', 'Open Document Hub and view authorized documents / private channels'],
                    'create document workflow'  => ['Upload Documents & Start Channels', 'Upload encrypted files and create private employee channels'],
                    'approve document workflow' => ['Approve / Revert Documents', 'Approve, revert, reject, or complete routed documents'],
                    'sign documents'            => ['Electronically Sign Documents', 'Apply handwritten or typed SHA-256 sealed electronic signatures'],
                    'manage document versions'  => ['Upload Document Revisions', 'Upload new encrypted versions (v2.0, v3.0...) to revision history'],
                    'track all documents'       => ['Executive Document Oversight', 'Track all department workflow documents Ministry-wide'],
                    'view department tasks'     => ['View & Submit Assigned Department Work', 'View tasks assigned to you and submit documents/work directly to your boss'],
                    'assign department tasks'   => ['Assign & Review Department Tasks', 'Assign tasks to department staff, track progress, and approve/return submitted work'],
                ],
            ],
            [
                'key'   => 'employees',
                'title' => 'Employees, Contracts & Staff Movements',
                'icon'  => 'bi-people-fill',
                'color' => 'navy',
                'items' => [
                    'view employees'           => ['View Employee Directory & Profiles', 'Access employee & contractor records'],
                    'create employees'         => ['Register New Employees', 'Onboard new permanent staff and contractors'],
                    'edit employees'           => ['Edit Employee Records', 'Update employee profiles, documents, and job details'],
                    'delete employees'         => ['Remove Employees', 'Soft-delete or archive employee records'],
                    'view employee salary'     => ['View Confidential Salaries', 'Inspect LRD & USD salary figures on employee records'],
                    'export employees'         => ['Export Employee Roster', 'Download employee lists and PDF profiles'],
                    'view departments'         => ['View Departments', 'Browse Ministry divisions and units'],
                    'create departments'       => ['Create Departments', 'Add new Ministry departments/units'],
                    'edit departments'         => ['Edit Departments', 'Modify department names, codes, and heads'],
                    'delete departments'       => ['Delete Departments', 'Remove unused department records'],
                    'view contracts'           => ['View Contracts', 'Monitor active and expiring staff/contractor contracts'],
                    'manage contract renewals' => ['Manage Contract Renewals', 'Submit, review, and approve contract renewals'],
                    'view staff movements'     => ['View Staff Movements', 'View transfers, promotions, and reassignments'],
                    'approve staff movements'  => ['Approve Staff Movements', 'Initiate and approve transfers or promotions'],
                ],
            ],
            [
                'key'   => 'leave',
                'title' => 'Leave & Excuse Management',
                'icon'  => 'bi-calendar-check-fill',
                'color' => 'success',
                'items' => [
                    'view leave'         => ['View Leave & Approval Center', 'Inspect leave requests and approval queues'],
                    'apply leave'        => ['Apply for Leave', 'Submit personal or staff leave applications'],
                    'approve leave'      => ['Approve / Reject Leave', 'Review and approve or reject leave applications'],
                    'manage leave types' => ['Manage Leave Types', 'Configure Ministry leave categories and day entitlements'],
                    'submit excuse'      => ['Submit Excuses', 'Submit absence/lateness excuses with attachments'],
                    'view excuses'       => ['View Excuse Requests', 'Inspect submitted staff excuses'],
                    'approve excuses'    => ['Approve / Reject Excuses', 'Review and decide on staff excuse submissions'],
                ],
            ],
            [
                'key'   => 'payroll',
                'title' => 'Finance Division & Payroll Operations',
                'icon'  => 'bi-cash-stack',
                'color' => 'warning',
                'items' => [
                    'view payroll'         => ['View Payroll & Finance Ledger', 'Access payroll runs, finance ledger, and vouchers'],
                    'create payroll'       => ['Create Payroll Runs', 'Generate monthly LRD/USD payroll batches'],
                    'approve payroll'      => ['Approve & Disburse Payroll', 'Approve payroll runs and payment vouchers'],
                    'export payroll'       => ['Export Bank & Payroll Schedules', 'Download CSV/PDF treasury and financial schedules'],
                    'view payslips'        => ['View Payslips', 'Access and download official staff payslips'],
                    'manage salary grades' => ['Manage Salary Grades', 'Configure salary scales and pay grades'],
                ],
            ],
            [
                'key'   => 'recruitment',
                'title' => 'Recruitment & Talent Acquisition',
                'icon'  => 'bi-briefcase-fill',
                'color' => 'info',
                'items' => [
                    'view vacancies'             => ['View Job Vacancies', 'See open and closed recruitment postings'],
                    'create vacancies'           => ['Post New Vacancies', 'Publish new job openings'],
                    'edit vacancies'             => ['Edit Vacancies', 'Modify job posting details and deadlines'],
                    'delete vacancies'           => ['Delete Vacancies', 'Remove recruitment postings'],
                    'view applications'          => ['View Job Applications', 'Review applicant CVs and submissions'],
                    'manage applications'        => ['Manage Applicants', 'Shortlist, update status, or hire applicants'],
                    'schedule interviews'        => ['Schedule Interviews', 'Arrange and notify candidates of interviews'],
                    'notify applicants'          => ['Notify Applicants', 'Send email status updates to candidates'],
                    'view recruitment reports'   => ['View Recruitment Reports', 'Access hiring funnel metrics'],
                    'export recruitment reports' => ['Export Recruitment Reports', 'Export hiring reports to Excel/PDF'],
                    'view internal vacancies'    => ['View Internal Vacancies', 'Browse internal staff job opportunities'],
                    'apply vacancies'            => ['Apply for Internal Vacancies', 'Submit internal job applications'],
                ],
            ],
            [
                'key'   => 'operations',
                'title' => 'Assets, Procurement & Stadium Operations',
                'icon'  => 'bi-box-seam-fill',
                'color' => 'secondary',
                'items' => [
                    'view assets'              => ['View Government Assets', 'Browse asset registry, vehicles & equipment'],
                    'manage assets'            => ['Manage Assets & Assignments', 'Register, assign, maintain, and update assets'],
                    'manage asset requests'    => ['Submit Asset Requisitions', 'Create equipment and asset requests'],
                    'approve asset requests'   => ['Approve Asset Requisitions', 'Approve or decline equipment requests'],
                    'view procurement'         => ['View Procurement Unit', 'Inspect tenders, bids, and supplier registry'],
                    'manage procurement'       => ['Manage Tenders & Suppliers', 'Create tenders, score bids, and award contracts'],
                    'view stadium management'  => ['View Stadium Facilities', 'Inspect stadium bookings, events, and maintenance'],
                    'manage stadium management'=> ['Manage Stadium Operations', 'Log work orders, event readiness & safety inspections'],
                ],
            ],
            [
                'key'   => 'communications',
                'title' => 'Communications, Performance, Training & Compliance',
                'icon'  => 'bi-chat-dots-fill',
                'color' => 'info',
                'items' => [
                    'manage email communications'      => ['Send HR Broadcast Emails', 'Send official bulk emails to staff/departments'],
                    'manage department communications' => ['Department Communications', 'Send and respond to inter-departmental notices'],
                    'view directory'                   => ['View Staff Directory', 'Browse Ministry contact directory'],
                    'view performance'                 => ['View Performance Appraisals', 'Inspect employee evaluations'],
                    'create appraisals'                => ['Create Appraisals', 'Submit staff performance reviews'],
                    'approve appraisals'               => ['Approve Appraisals', 'Finalize employee performance appraisals'],
                    'view training'                    => ['View Training Programs', 'Browse Ministry training courses'],
                    'create training'                  => ['Create Training Sessions', 'Add new workshops and capacity programs'],
                    'manage training'                  => ['Manage Enrollments & Completions', 'Enroll staff and mark training completed'],
                    'view grievances'                  => ['View Confidential Grievances', 'Inspect submitted staff grievances'],
                    'manage grievances'                => ['Submit / Manage Grievances', 'Log or resolve staff grievance cases'],
                ],
            ],
            [
                'key'   => 'audit_reports',
                'title' => 'Reports, Analytics & Internal Audit',
                'icon'  => 'bi-graph-up-arrow',
                'color' => 'danger',
                'items' => [
                    'view reports'          => ['View Workforce Reports & Analytics', 'Access Ministry-wide dashboards and reports'],
                    'export reports'        => ['Export Reports (CSV/PDF)', 'Download official statistical reports'],
                    'view audit logs'       => ['View System Audit Logs', 'Inspect user login, file access, and change logs'],
                    'view internal audit'   => ['View Internal Audit Division', 'Inspect audit findings and risk assessments'],
                    'manage internal audit' => ['Conduct Internal Audits', 'Verify transactions and log audit findings'],
                ],
            ],
            [
                'key'   => 'administration',
                'title' => 'Users, Roles, Security & System Backups',
                'icon'  => 'bi-shield-lock-fill',
                'color' => 'dark',
                'items' => [
                    'view dashboard'          => ['Access Dashboard', 'View primary system dashboard'],
                    'view minister dashboard' => ["Minister's Executive Dashboard", "Access the Minister's dedicated oversight dashboard"],
                    'view dma dashboard'      => ['DMA Command Center', 'Access the Deputy Minister for Administration dashboard'],
                    'view users'              => ['View User Accounts', 'Open Users & Roles Governance Center'],
                    'create users'            => ['Create User Accounts', 'Provision new system logins'],
                    'edit users'              => ['Edit User Accounts', 'Modify accounts and activate/deactivate users'],
                    'delete users'            => ['Delete User Accounts', 'Remove user login accounts'],
                    'view roles'              => ['View System Roles', 'Inspect role matrix and access scopes'],
                    'assign roles'            => ['Assign Roles & Delegate Tasks', 'Assign roles and delegate specific task permissions'],
                    'manage system settings'  => ['Manage System & Security Settings', 'Configure SMTP, 2FA, encryption, and operational rules'],
                    'manage system backups'   => ['Create & Download Encrypted Backups', 'Generate and download full encrypted system backups'],
                ],
            ],
        ];

        $assigned = [];
        $result = [];

        foreach ($groups as $group) {
            $filtered = [];
            foreach ($group['items'] as $permName => $meta) {
                if (isset($dbSet[$permName])) {
                    $filtered[$permName] = [
                        'name'        => $permName,
                        'label'       => $meta[0],
                        'description' => $meta[1],
                    ];
                    $assigned[$permName] = true;
                }
            }
            if (!empty($filtered)) {
                $group['items'] = $filtered;
                $result[] = $group;
            }
        }

        // Catch any extra/custom permissions present in DB not listed above
        $unassigned = [];
        foreach ($allDbPermissions as $permName) {
            if (!isset($assigned[$permName])) {
                $unassigned[$permName] = [
                    'name'        => $permName,
                    'label'       => ucwords($permName),
                    'description' => 'System permission',
                ];
            }
        }
        if (!empty($unassigned)) {
            $result[] = [
                'key'   => 'other',
                'title' => 'Additional Permissions',
                'icon'  => 'bi-key-fill',
                'color' => 'secondary',
                'items' => $unassigned,
            ];
        }

        return $result;
    }

    public static function labelFor(string $permissionName): string
    {
        foreach (self::groupedPermissions() as $group) {
            if (isset($group['items'][$permissionName])) {
                return $group['items'][$permissionName]['label'];
            }
        }
        return ucwords($permissionName);
    }
}
