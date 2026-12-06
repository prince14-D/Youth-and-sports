<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DocumentChannelMessage;
use App\Models\DocumentRoutingLog;
use App\Models\DocumentSignature;
use App\Models\DocumentVersion;
use App\Models\MinistryDocument;
use App\Models\User;
use App\Services\AuditService;
use App\Services\EncryptedFileService;
use App\Services\UserNotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class DocumentWorkflowController extends Controller
{
    private const ALLOWED_FILE_MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,webp,csv,txt,rtf,odt,ods,zip';
    private const MAX_FILE_KB = 20480; // 20 MB

    public function index(Request $request): View
    {
        $user = $request->user();
        $userDeptId = $user->employee?->department_id;
        $isExecutive = (new MinistryDocument())->hasExecutiveOversight($user);

        $tab = $request->query('tab', 'inbox');
        $statusFilter = $request->query('status');
        $departmentFilter = $request->query('department_id');
        $typeFilter = $request->query('document_type');
        $yearFilter = $request->query('year');
        $channelFilter = $request->query('channel_type');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = trim((string) $request->query('search', ''));

        $baseQuery = MinistryDocument::with([
            'originDepartment',
            'currentDepartment',
            'destinationDepartment',
            'destinationUser.employee',
            'sender.employee',
            'currentHandler',
            'latestFeedbackUser',
            'routingLogs',
        ])->withCount(['versions', 'signatures', 'channelMessages'])
          ->visibleTo($user);

        if ($statusFilter) {
            $baseQuery->where('status', $statusFilter);
        }
        if ($departmentFilter) {
            $deptIdInt = (int) $departmentFilter;
            $baseQuery->where(function ($dq) use ($deptIdInt) {
                $dq->where('origin_department_id', $deptIdInt)
                   ->orWhere('current_department_id', $deptIdInt)
                   ->orWhere('destination_department_id', $deptIdInt)
                   ->orWhereJsonContains('allowed_department_ids', $deptIdInt);
            });
        }
        if ($typeFilter) {
            $baseQuery->where('document_type', $typeFilter);
        }
        if ($yearFilter) {
            $baseQuery->where('document_year', (int) $yearFilter);
        }
        if ($channelFilter && in_array($channelFilter, [MinistryDocument::CHANNEL_DIRECT, MinistryDocument::CHANNEL_DEPARTMENT], true)) {
            $baseQuery->where('channel_type', $channelFilter);
        }
        if ($dateFrom) {
            $baseQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $baseQuery->whereDate('created_at', '<=', $dateTo);
        }
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhere('document_type', 'like', "%{$search}%")
                  ->orWhere('summary', 'like', "%{$search}%")
                  ->orWhere('attachment_original_name', 'like', "%{$search}%")
                  ->orWhereHas('sender', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('destinationUser', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($tab === 'channels') {
            $query = (clone $baseQuery)->where('channel_type', MinistryDocument::CHANNEL_DIRECT);
        } elseif ($tab === 'inbox') {
            $query = (clone $baseQuery)
                ->where(function ($q) use ($user, $userDeptId) {
                    $q->where(function ($du) use ($user) {
                        $du->where('destination_user_id', $user->id)
                           ->whereNotIn('status', ['Returned', 'Completed', 'Rejected']);
                    })->orWhere(function ($ch) use ($user) {
                        $ch->where('channel_type', MinistryDocument::CHANNEL_DIRECT)
                           ->where('sender_id', '!=', $user->id)
                           ->whereJsonContains('channel_member_ids', (int) $user->id)
                           ->whereNotIn('status', ['Completed', 'Rejected']);
                    });
                    if ($userDeptId) {
                        $q->orWhere(function ($cd) use ($userDeptId) {
                            $cd->where(function ($t) {
                                $t->whereNull('channel_type')->orWhere('channel_type', '!=', MinistryDocument::CHANNEL_DIRECT);
                            })
                            ->where('current_department_id', $userDeptId)
                            ->whereNotIn('status', ['Completed', 'Rejected']);
                        });
                    }
                });
        } elseif ($tab === 'reverted') {
            $query = (clone $baseQuery)->where('status', 'Returned');
        } elseif ($tab === 'outbox') {
            $query = (clone $baseQuery)->where(function ($q) use ($user, $userDeptId) {
                $q->where('sender_id', $user->id);
                if ($userDeptId) {
                    $q->orWhere(function ($od) use ($userDeptId) {
                        $od->where(function ($t) {
                            $t->whereNull('channel_type')->orWhere('channel_type', '!=', MinistryDocument::CHANNEL_DIRECT);
                        })->where('origin_department_id', $userDeptId);
                    });
                }
            });
        } else {
            $query = clone $baseQuery;
        }

        $documents = $query->latest('updated_at')->paginate(15)->withQueryString();

        $counts = [
            'inbox' => MinistryDocument::visibleTo($user)
                ->where(function ($q) use ($user, $userDeptId) {
                    $q->where(function ($du) use ($user) {
                        $du->where('destination_user_id', $user->id)
                           ->whereNotIn('status', ['Returned', 'Completed', 'Rejected']);
                    })->orWhere(function ($ch) use ($user) {
                        $ch->where('channel_type', MinistryDocument::CHANNEL_DIRECT)
                           ->where('sender_id', '!=', $user->id)
                           ->whereJsonContains('channel_member_ids', (int) $user->id)
                           ->whereNotIn('status', ['Completed', 'Rejected']);
                    });
                    if ($userDeptId) {
                        $q->orWhere(function ($cd) use ($userDeptId) {
                            $cd->where(function ($t) {
                                $t->whereNull('channel_type')->orWhere('channel_type', '!=', MinistryDocument::CHANNEL_DIRECT);
                            })
                            ->where('current_department_id', $userDeptId)
                            ->whereNotIn('status', ['Completed', 'Rejected']);
                        });
                    }
                })->count(),
            'channels' => MinistryDocument::visibleTo($user)
                ->where('channel_type', MinistryDocument::CHANNEL_DIRECT)
                ->count(),
            'reverted' => MinistryDocument::visibleTo($user)->where('status', 'Returned')->count(),
            'outbox'   => MinistryDocument::visibleTo($user)->where(function ($q) use ($user, $userDeptId) {
                $q->where('sender_id', $user->id);
                if ($userDeptId) {
                    $q->orWhere(function ($od) use ($userDeptId) {
                        $od->where(function ($t) {
                            $t->whereNull('channel_type')->orWhere('channel_type', '!=', MinistryDocument::CHANNEL_DIRECT);
                        })->where('origin_department_id', $userDeptId);
                    });
                }
            })->count(),
            'all'    => MinistryDocument::visibleTo($user)->count(),
            'urgent' => MinistryDocument::visibleTo($user)->where('priority', 'Urgent')->whereNotIn('status', ['Completed', 'Rejected'])->count(),
        ];

        $departments = Department::active()->orderBy('name')->get();
        $recipientUsers = User::with(['employee.department', 'roles'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $documentTypes = MinistryDocument::DOCUMENT_TYPES;
        $dmaDept = Department::where('code', 'DMA')->first();

        $availableYears = MinistryDocument::visibleTo($user)
            ->select('document_year')
            ->distinct()
            ->orderByDesc('document_year')
            ->pluck('document_year')
            ->filter()
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('documents.index', compact(
            'documents',
            'counts',
            'departments',
            'recipientUsers',
            'documentTypes',
            'availableYears',
            'dmaDept',
            'userDeptId',
            'isExecutive',
            'tab',
            'statusFilter',
            'departmentFilter',
            'typeFilter',
            'yearFilter',
            'channelFilter',
            'dateFrom',
            'dateTo',
            'search'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $channelType = $request->input('channel_type', MinistryDocument::CHANNEL_DEPARTMENT);
        if (!in_array($channelType, [MinistryDocument::CHANNEL_DIRECT, MinistryDocument::CHANNEL_DEPARTMENT], true)) {
            $channelType = MinistryDocument::CHANNEL_DEPARTMENT;
        }

        $rules = [
            'channel_type'              => 'nullable|in:direct_channel,department_workflow',
            'subject'                   => 'required|string|max:200',
            'document_type'             => 'required|string|max:80',
            'document_year'             => 'nullable|integer|min:2020|max:2035',
            'priority'                  => 'required|in:Normal,High,Urgent',
            'confidentiality'           => 'required|in:Restricted,Confidential,Internal',
            'origin_department_id'      => 'nullable|exists:departments,id',
            'destination_department_id' => $channelType === MinistryDocument::CHANNEL_DIRECT ? 'nullable|exists:departments,id' : 'required|exists:departments,id',
            'destination_user_id'       => 'nullable|exists:users,id',
            'tagged_user_ids'           => $channelType === MinistryDocument::CHANNEL_DIRECT ? 'required|array|min:1' : 'nullable|array',
            'tagged_user_ids.*'         => 'exists:users,id',
            'marked_department_ids'     => 'nullable|array',
            'marked_department_ids.*'   => 'exists:departments,id',
            'amount_lrd'                => 'nullable|numeric|min:0',
            'amount_usd'                => 'nullable|numeric|min:0',
            'summary'                   => 'required|string|max:4000',
            'attachment'                => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
        ];

        $messages = [
            'tagged_user_ids.required' => 'Please tag at least one designated employee for this private channel.',
            'tagged_user_ids.min'      => 'Please tag at least one designated employee for this private channel.',
        ];

        $data = $request->validate($rules, $messages);

        $originDeptId = ($data['origin_department_id'] ?? null)
            ?: ($user->employee?->department_id ?: Department::where('code', 'HR')->value('id') ?: Department::value('id'));

        $taggedIds = array_values(array_unique(array_filter(array_map('intval', $data['tagged_user_ids'] ?? []))));
        $isDirect = $channelType === MinistryDocument::CHANNEL_DIRECT;

        if ($isDirect) {
            $primaryTagged = User::with('employee')->find($taggedIds[0]);
            $destUserId = $primaryTagged?->id;
            $destUser = $primaryTagged;
            $destDeptId = $primaryTagged?->employee?->department_id ?: (int) $originDeptId;
            $channelMemberIds = array_values(array_unique(array_merge([(int) $user->id], $taggedIds)));
            $allowedIds = [(int) $originDeptId];
            $confidentiality = 'Restricted';
        } else {
            $destDeptId = (int) $data['destination_department_id'];
            $destUserId = !empty($data['destination_user_id']) ? (int) $data['destination_user_id'] : ($taggedIds[0] ?? null);
            $destUser = $destUserId ? User::with('employee')->find($destUserId) : null;

            $marked = array_map('intval', $data['marked_department_ids'] ?? []);
            if ($destUser?->employee?->department_id) {
                $marked[] = (int) $destUser->employee->department_id;
            }
            $allowedIds = array_values(array_unique(array_merge([(int) $originDeptId, $destDeptId], $marked)));
            $channelMemberIds = array_values(array_unique(array_filter(array_merge([(int) $user->id], $destUserId ? [$destUserId] : [], $taggedIds))));
            $confidentiality = $data['confidentiality'];
        }

        $attachmentPath = null;
        $attachmentName = null;
        $uploadedFile = $request->hasFile('attachment') ? $request->file('attachment') : null;
        if ($uploadedFile) {
            $attachmentPath = EncryptedFileService::storeUploadedFile($uploadedFile, 'ministry/documents');
            $attachmentName = $uploadedFile->getClientOriginalName();
        }

        $trackingNo = MinistryDocument::generateTrackingNumber();
        $docYear = (int) ($data['document_year'] ?? now()->format('Y'));

        $doc = MinistryDocument::create([
            'tracking_number'               => $trackingNo,
            'subject'                       => $data['subject'],
            'document_type'                 => $data['document_type'],
            'document_year'                 => $docYear,
            'priority'                      => $data['priority'],
            'confidentiality'               => $confidentiality,
            'channel_type'                  => $channelType,
            'origin_department_id'          => $originDeptId,
            'current_department_id'         => $destDeptId,
            'destination_department_id'     => $destDeptId,
            'destination_user_id'           => $destUserId,
            'allowed_department_ids'        => $allowedIds,
            'channel_member_ids'            => $channelMemberIds,
            'sender_id'                     => $user->id,
            'amount_lrd'                    => ($data['amount_lrd'] ?? null) ?: null,
            'amount_usd'                    => ($data['amount_usd'] ?? null) ?: null,
            'summary'                       => $data['summary'],
            'attachment_path'               => $attachmentPath,
            'attachment_original_name'      => $attachmentName,
            'status'                        => 'In Transit',
            'current_version'               => 'v1.0',
            'received_at_current_office_at' => now(),
        ]);

        // Record initial Version v1.0 in DocumentVersion table
        if ($uploadedFile && $attachmentPath) {
            $this->createVersionRecord($doc, $uploadedFile, $attachmentPath, $user, 'Initial encrypted document upload (v1.0)');
        }

        $originName = Department::find($originDeptId)?->name ?? 'Origin Office';
        $destName = Department::find($destDeptId)?->name ?? 'Destination Office';

        if ($isDirect) {
            $taggedUsers = User::with('employee')->whereIn('id', $taggedIds)->get();
            $taggedNames = $taggedUsers->map(fn ($u) => $u->name . ($u->employee?->designation ? " ({$u->employee->designation})" : ''))->implode(', ');
            $destLabel = "Private Channel: {$taggedNames}";

            // Seed opening message inside the private employee communication channel
            DocumentChannelMessage::create([
                'ministry_document_id'     => $doc->id,
                'user_id'                  => $user->id,
                'message'                  => $data['summary'],
                'tagged_user_ids'          => $taggedIds,
                'attachment_path'          => $attachmentPath,
                'attachment_original_name' => $attachmentName,
            ]);

            $this->logMovement(
                $doc,
                (int) $originDeptId,
                $destDeptId,
                'dispatched',
                $user,
                "Opened private employee channel with: {$taggedNames}." . ($attachmentName ? " Attached: {$attachmentName} (v1.0, AES-256-GCM)" : ''),
                $destUserId,
                $attachmentPath,
                $attachmentName
            );

            // Strictly notify ONLY tagged channel members
            foreach ($taggedUsers as $member) {
                if ((int) $member->id !== (int) $user->id && $member->is_active) {
                    UserNotificationService::send(
                        $member,
                        'document_channel_tagged',
                        "Private Document Channel ({$trackingNo})",
                        "{$user->name} tagged you in a private encrypted document channel: '{$doc->subject}'. Only channel members can view this file.",
                        ['url' => route('documents.show', $doc)]
                    );
                }
            }
        } else {
            $destLabel = $destUser ? "{$destName} (Attn: {$destUser->name})" : $destName;

            $this->logMovement(
                $doc,
                (int) $originDeptId,
                $destDeptId,
                'dispatched',
                $user,
                "Dispatched from {$originName} to {$destLabel}." . ($attachmentName ? " Attached: {$attachmentName} (v1.0, AES-256-GCM)" : ''),
                $destUserId,
                $attachmentPath,
                $attachmentName
            );

            $this->notifyDepartmentUsers(
                $destDeptId,
                'document_dispatched',
                "Incoming File ({$trackingNo}): {$doc->subject}",
                "{$originName} dispatched a {$doc->priority} {$doc->document_type} to {$destLabel}.",
                route('documents.show', $doc),
                $destUser
            );
        }

        AuditService::log(
            'document_uploaded',
            MinistryDocument::class,
            $doc->id,
            [],
            [
                'tracking_number' => $trackingNo,
                'channel_type'    => $channelType,
                'to'              => $destLabel,
                'year'            => $docYear,
                'has_attachment'  => (bool) $attachmentPath,
                'version'         => 'v1.0',
            ],
            "Uploaded & dispatched {$trackingNo} ({$doc->subject}) [{$channelType}] to {$destLabel}"
        );

        $successMsg = $isDirect
            ? "Private Channel {$trackingNo} created & encrypted. ONLY you and the tagged employee(s) can view or download this document."
            : "Document {$trackingNo} uploaded (encrypted v1.0) & dispatched to {$destLabel}.";

        return redirect()->route('documents.show', $doc)->with('success', $successMsg);
    }

    public function track(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $document = null;
        $matches = collect();
        $accessDenied = false;
        $notFound = false;

        if ($query !== '') {
            $found = MinistryDocument::with([
                'originDepartment',
                'currentDepartment',
                'destinationDepartment',
                'destinationUser',
                'sender',
                'currentHandler',
                'latestFeedbackUser',
                'routingLogs.fromDepartment',
                'routingLogs.toDepartment',
                'routingLogs.targetUser',
            ])->whereRaw('LOWER(tracking_number) = ?', [strtolower($query)])->first();

            if ($found) {
                if (!$found->canUserView($request->user())) {
                    $accessDenied = true;
                } else {
                    $document = $found;
                }
            } else {
                $matches = MinistryDocument::with(['originDepartment', 'currentDepartment', 'destinationDepartment', 'destinationUser', 'latestFeedbackUser'])
                    ->visibleTo($request->user())
                    ->where(function ($q) use ($query) {
                        $q->where('tracking_number', 'like', "%{$query}%")
                          ->orWhere('subject', 'like', "%{$query}%")
                          ->orWhere('document_type', 'like', "%{$query}%")
                          ->orWhereHas('destinationUser', fn ($uq) => $uq->where('name', 'like', "%{$query}%"));
                    })
                    ->latest('updated_at')
                    ->take(15)
                    ->get();

                if ($matches->count() === 1) {
                    $document = $matches->first()->load([
                        'originDepartment',
                        'currentDepartment',
                        'destinationDepartment',
                        'destinationUser',
                        'sender',
                        'currentHandler',
                        'latestFeedbackUser',
                        'routingLogs.fromDepartment',
                        'routingLogs.toDepartment',
                        'routingLogs.targetUser',
                    ]);
                    $matches = collect();
                } elseif ($matches->isEmpty()) {
                    $notFound = true;
                }
            }
        }

        return view('documents.track', compact('query', 'document', 'matches', 'accessDenied', 'notFound'));
    }

    public function show(Request $request, MinistryDocument $document): View
    {
        abort_unless(
            $document->canUserView($request->user()),
            403,
            $document->isDirectChannel()
                ? 'Access Restricted: Only tagged employees inside this private channel can view this document.'
                : 'Access Restricted: Your office was not marked on this document by the sender.'
        );

        $document->load([
            'originDepartment',
            'currentDepartment',
            'destinationDepartment',
            'destinationUser.employee',
            'sender.employee',
            'currentHandler',
            'latestFeedbackUser',
            'routingLogs.fromDepartment',
            'routingLogs.toDepartment',
            'routingLogs.targetUser',
            'versions.uploader',
            'signatures.user.employee',
            'signatures.version',
            'channelMessages.user.employee.department',
        ]);

        // Log document view to Audit Logs
        AuditService::log(
            'document_viewed',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'version' => $document->current_version ?? 'v1.0'],
            "Viewed document {$document->tracking_number} ({$document->subject})"
        );

        $markedDepartments = Department::whereIn('id', $document->effectiveAllowedDepartmentIds())->orderBy('name')->get();
        $channelMembers = $document->channelMembers();
        $departments = Department::active()->orderBy('name')->get();
        $recipientUsers = User::with(['employee.department', 'roles'])->where('is_active', true)->orderBy('name')->get();
        $canAct = $document->canUserActOnCurrentOffice($request->user());
        $canFeedback = $document->canUserGiveFeedback($request->user());
        $canResubmit = $document->canSenderResubmit($request->user());
        $canUploadVersion = !in_array($document->status, ['Completed', 'Rejected'], true) && (
            $document->isDirectChannel()
                ? $document->canUserView($request->user())
                : ($canAct || $canResubmit || (int) $document->sender_id === (int) $request->user()->id)
        );
        $canSign = $document->canUserView($request->user());

        $auditLogs = AuditLog::where('model_type', MinistryDocument::class)
            ->where('model_id', $document->id)
            ->latest('id')
            ->take(50)
            ->get();

        return view('documents.show', compact(
            'document',
            'markedDepartments',
            'channelMembers',
            'departments',
            'recipientUsers',
            'canAct',
            'canFeedback',
            'canResubmit',
            'canUploadVersion',
            'canSign',
            'auditLogs'
        ));
    }

    public function downloadAttachment(Request $request, MinistryDocument $document)
    {
        abort_unless($document->canUserView($request->user()), 403, 'Access Restricted.');
        abort_unless($document->attachment_path && EncryptedFileService::exists($document->attachment_path), 404, 'Uploaded document not found.');

        $filename = $document->attachment_filename ?: basename($document->attachment_path);
        $isPreview = $request->boolean('preview');

        AuditService::log(
            $isPreview ? 'document_previewed' : 'document_downloaded',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'filename' => $filename, 'version' => $document->current_version ?? 'v1.0'],
            ($isPreview ? 'Previewed' : 'Downloaded') . " {$filename} on {$document->tracking_number}"
        );

        return EncryptedFileService::response($document->attachment_path, $filename, $isPreview);
    }

    public function downloadLogAttachment(Request $request, MinistryDocument $document, DocumentRoutingLog $log)
    {
        abort_unless((int) $log->ministry_document_id === (int) $document->id, 404);
        abort_unless($document->canUserView($request->user()), 403, 'Access Restricted.');
        abort_unless($log->attachment_path && EncryptedFileService::exists($log->attachment_path), 404, 'Attached file not found.');

        $filename = $log->attachment_original_name ?: basename($log->attachment_path);
        $isPreview = $request->boolean('preview');

        AuditService::log(
            $isPreview ? 'document_previewed' : 'document_downloaded',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'filename' => $filename, 'log_id' => $log->id],
            ($isPreview ? 'Previewed' : 'Downloaded') . " routing attachment {$filename} on {$document->tracking_number}"
        );

        return EncryptedFileService::response($log->attachment_path, $filename, $isPreview);
    }

    public function uploadVersion(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserView($request->user()), 403, 'Access Restricted.');
        abort_if(in_array($document->status, ['Completed', 'Rejected'], true), 422, 'Cannot upload revisions to a closed document.');

        $data = $request->validate([
            'version_file' => 'required|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
            'change_notes' => 'required|string|max:1500',
        ]);

        $file = $request->file('version_file');
        $storedPath = EncryptedFileService::storeUploadedFile($file, 'ministry/documents');
        $version = $this->createVersionRecord($document, $file, $storedPath, $request->user(), trim($data['change_notes']));

        $document->update([
            'attachment_path'          => $storedPath,
            'attachment_original_name' => $file->getClientOriginalName(),
            'revision_count'           => max((int) $document->revision_count + 1, $version->version_number - 1),
            'current_version'          => $version->version_label,
        ]);

        $this->logMovement(
            $document,
            $document->current_department_id,
            $document->current_department_id,
            'edited',
            $request->user(),
            "Uploaded new version {$version->version_label} ({$file->getClientOriginalName()}): " . trim($data['change_notes']),
            null,
            $storedPath,
            $file->getClientOriginalName()
        );

        $this->notifyChannelMembers(
            $document,
            $request->user(),
            'document_version_uploaded',
            "New Document Version {$version->version_label} ({$document->tracking_number})",
            "{$request->user()->name} uploaded {$version->version_label} of '{$document->subject}': {$data['change_notes']}"
        );

        AuditService::log(
            'document_edited',
            MinistryDocument::class,
            $document->id,
            [],
            [
                'tracking_number' => $document->tracking_number,
                'version'         => $version->version_label,
                'filename'        => $version->original_name,
                'sha256'          => $version->sha256_hash,
            ],
            "Uploaded version {$version->version_label} ({$version->original_name}) on {$document->tracking_number}: {$data['change_notes']}"
        );

        return back()->with('success', "Version {$version->version_label} uploaded, encrypted (AES-256-GCM), and added to revision history.");
    }

    public function downloadVersion(Request $request, MinistryDocument $document, DocumentVersion $version)
    {
        abort_unless((int) $version->ministry_document_id === (int) $document->id, 404);
        abort_unless($document->canUserView($request->user()), 403, 'Access Restricted.');
        abort_unless($version->file_path && EncryptedFileService::exists($version->file_path), 404, 'Version file not found.');

        $isPreview = $request->boolean('preview');

        AuditService::log(
            $isPreview ? 'document_previewed' : 'document_downloaded',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'version' => $version->version_label, 'filename' => $version->original_name],
            ($isPreview ? 'Previewed' : 'Downloaded') . " version {$version->version_label} ({$version->original_name}) on {$document->tracking_number}"
        );

        return EncryptedFileService::response($version->file_path, $version->original_name, $isPreview, $version->mime_type);
    }

    public function sign(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserView($request->user()), 403, 'Only authorized channel members can sign this document.');

        $data = $request->validate([
            'signature_type' => 'required|in:drawn,typed',
            'signature_data' => 'required|string|max:500000',
            'remarks'        => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        $sigType = $data['signature_type'];
        $sigData = trim($data['signature_data']);

        if ($sigType === 'drawn' && !str_starts_with($sigData, 'data:image/png;base64,')) {
            return back()->withErrors(['signature_data' => 'Please draw your signature on the pad before submitting.']);
        }
        if ($sigType === 'typed' && strlen($sigData) < 2) {
            return back()->withErrors(['signature_data' => 'Please type your full legal name for the electronic signature.']);
        }

        $latestVersion = $document->versions()->first();
        $signedAt = now();
        $certHash = hash('sha256', implode('|', [
            $document->tracking_number,
            $document->current_version ?? 'v1.0',
            $latestVersion?->sha256_hash ?? 'no-file',
            $user->id,
            $user->email,
            $sigType,
            $signedAt->toIso8601String(),
            config('app.key'),
        ]));

        $signature = DocumentSignature::create([
            'ministry_document_id' => $document->id,
            'document_version_id'  => $latestVersion?->id,
            'user_id'              => $user->id,
            'signer_name'          => $user->name,
            'signer_designation'   => $user->employee?->designation ?? $user->primary_role,
            'signer_role'          => $user->primary_role,
            'signature_type'       => $sigType,
            'signature_data'       => $sigData,
            'remarks'              => trim((string) ($data['remarks'] ?? '')) ?: null,
            'certificate_hash'     => $certHash,
            'ip_address'           => $request->ip(),
            'signed_at'            => $signedAt,
        ]);

        $note = "Electronically signed ({$sigType}) — Certificate #" . strtoupper(substr($certHash, 0, 12))
            . ($signature->remarks ? ". Remarks: {$signature->remarks}" : '');

        $this->logMovement(
            $document,
            $document->current_department_id,
            $document->current_department_id,
            'signed',
            $user,
            $note
        );

        $this->notifyChannelMembers(
            $document,
            $user,
            'document_signed',
            "Document Signed ({$document->tracking_number})",
            "{$user->name} ({$signature->signer_designation}) electronically signed '{$document->subject}'."
        );

        AuditService::log(
            'document_signed',
            MinistryDocument::class,
            $document->id,
            [],
            [
                'tracking_number'  => $document->tracking_number,
                'signature_type'   => $sigType,
                'certificate_hash' => $certHash,
                'version'          => $document->current_version ?? 'v1.0',
            ],
            "Electronically signed {$document->tracking_number} ({$document->subject}) — Seal " . strtoupper(substr($certHash, 0, 12))
        );

        return back()->with('success', 'Electronic signature applied and cryptographically sealed (Cert #' . strtoupper(substr($certHash, 0, 12)) . ').');
    }

    public function postMessage(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserView($request->user()), 403, 'Only authorized channel members can communicate on this document.');

        $data = $request->validate([
            'message'            => 'required|string|max:4000',
            'channel_attachment' => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
            'mention_user_ids'   => 'nullable|array',
            'mention_user_ids.*' => 'exists:users,id',
        ]);

        $user = $request->user();
        [$attPath, $attName] = $this->storeUploadedFile($request, 'channel_attachment');

        $taggedIds = array_values(array_unique(array_filter(array_map('intval', $data['mention_user_ids'] ?? []))));
        // If user tagged new employee(s) in message, automatically grant them access to the channel
        if (!empty($taggedIds)) {
            $mergedMembers = array_values(array_unique(array_merge($document->effectiveChannelMemberIds(), $taggedIds)));
            $document->update(['channel_member_ids' => $mergedMembers]);
        }

        $msg = DocumentChannelMessage::create([
            'ministry_document_id'     => $document->id,
            'user_id'                  => $user->id,
            'message'                  => trim($data['message']),
            'tagged_user_ids'          => !empty($taggedIds) ? $taggedIds : null,
            'attachment_path'          => $attPath,
            'attachment_original_name' => $attName,
        ]);

        $this->notifyChannelMembers(
            $document->fresh(),
            $user,
            'document_channel_message',
            "Channel Message ({$document->tracking_number})",
            "{$user->name}: " . \Illuminate\Support\Str::limit(trim($data['message']), 110)
        );

        AuditService::log(
            'document_channel_message',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'message_id' => $msg->id, 'has_attachment' => (bool) $attPath, 'newly_tagged' => $taggedIds],
            "Posted communication message in channel {$document->tracking_number}" . ($attName ? " with attachment {$attName}" : '')
        );

        return back()->with('success', 'Message sent to channel members.');
    }

    public function downloadChannelAttachment(Request $request, MinistryDocument $document, DocumentChannelMessage $message)
    {
        abort_unless((int) $message->ministry_document_id === (int) $document->id, 404);
        abort_unless($document->canUserView($request->user()), 403, 'Access Restricted.');
        abort_unless($message->attachment_path && EncryptedFileService::exists($message->attachment_path), 404, 'Attachment not found.');

        $filename = $message->attachment_original_name ?: basename($message->attachment_path);
        $isPreview = $request->boolean('preview');

        AuditService::log(
            $isPreview ? 'document_previewed' : 'document_downloaded',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'filename' => $filename, 'channel_message_id' => $message->id],
            ($isPreview ? 'Previewed' : 'Downloaded') . " channel attachment {$filename} on {$document->tracking_number}"
        );

        return EncryptedFileService::response($message->attachment_path, $filename, $isPreview);
    }

    public function addChannelMember(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserView($request->user()), 403, 'Only channel members can tag additional employees.');

        $data = $request->validate([
            'member_user_id' => 'required|exists:users,id',
            'note'           => 'nullable|string|max:500',
        ]);

        $newMember = User::with('employee')->findOrFail((int) $data['member_user_id']);
        $currentIds = $document->effectiveChannelMemberIds();

        if (in_array((int) $newMember->id, $currentIds, true)) {
            return back()->with('warning', "{$newMember->name} is already a member of this channel.");
        }

        $updatedIds = array_values(array_unique(array_merge($currentIds, [(int) $newMember->id])));
        $document->update(['channel_member_ids' => $updatedIds]);

        $designation = $newMember->employee?->designation ?? $newMember->primary_role;
        $noteText = trim((string) ($data['note'] ?? ''));

        $this->logMovement(
            $document,
            $document->current_department_id,
            $document->current_department_id,
            'tagged',
            $request->user(),
            "Tagged {$newMember->name} ({$designation}) into this document channel." . ($noteText ? " Note: {$noteText}" : ''),
            $newMember->id
        );

        UserNotificationService::send(
            $newMember,
            'document_channel_tagged',
            "Tagged in Document Channel ({$document->tracking_number})",
            "{$request->user()->name} tagged you into '{$document->subject}'." . ($noteText ? " {$noteText}" : ''),
            ['url' => route('documents.show', $document)]
        );

        AuditService::log(
            'document_channel_member_added',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'added_user_id' => $newMember->id, 'added_user' => $newMember->name],
            "Tagged {$newMember->name} ({$designation}) into channel {$document->tracking_number}"
        );

        return back()->with('success', "{$newMember->name} ({$designation}) has been tagged into this private channel and can now view the document.");
    }

    public function receive(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserActOnCurrentOffice($request->user()), 403, 'Only the destination office or tagged recipient can acknowledge receipt.');

        $document->update([
            'status'                        => 'Received',
            'current_handler_id'            => $request->user()->id,
            'received_at_current_office_at' => now(),
        ]);

        $officeName = $document->isDirectChannel() ? $request->user()->name : ($document->currentDepartment?->name ?? 'Office');
        $note = trim((string) $request->input('minutes_note', '')) ?: "Receipt acknowledged by {$request->user()->name}.";

        $this->logMovement($document, $document->current_department_id, $document->current_department_id, 'received', $request->user(), $note);

        AuditService::log(
            'document_received',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'office' => $officeName],
            "Received document {$document->tracking_number} ({$document->subject}) at {$officeName}"
        );

        return back()->with('success', "Document {$document->tracking_number} marked as Received.");
    }

    public function forward(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserActOnCurrentOffice($request->user()), 403, 'Only the current holding office or destined person can forward this document.');

        $data = $request->validate([
            'to_department_id'    => 'required|exists:departments,id',
            'to_user_id'          => 'nullable|exists:users,id',
            'minutes_note'        => 'required|string|max:2000',
            'response_attachment' => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
        ]);

        $fromDeptId = $document->current_department_id;
        $toDeptId = (int) $data['to_department_id'];
        $toUserId = !empty($data['to_user_id']) ? (int) $data['to_user_id'] : null;
        $toUser = $toUserId ? User::with('employee')->find($toUserId) : null;

        $allowed = array_values(array_unique(array_merge(
            $document->effectiveAllowedDepartmentIds(),
            array_filter([$toDeptId, $toUser?->employee?->department_id])
        )));

        $channelIds = $document->effectiveChannelMemberIds();
        if ($toUserId) {
            $channelIds = array_values(array_unique(array_merge($channelIds, [$toUserId])));
        }

        [$attPath, $attName] = $this->storeUploadedFile($request, 'response_attachment');

        $document->update([
            'current_department_id'         => $toDeptId,
            'destination_department_id'     => $toDeptId,
            'destination_user_id'           => $toUserId ?? $document->destination_user_id,
            'allowed_department_ids'        => $allowed,
            'channel_member_ids'            => $channelIds,
            'current_handler_id'            => null,
            'latest_feedback'               => $data['minutes_note'],
            'latest_feedback_by'            => $request->user()->id,
            'latest_feedback_at'            => now(),
            'status'                        => 'In Transit',
            'received_at_current_office_at' => now(),
        ]);

        $toDept = Department::find($toDeptId);
        $targetLabel = $toUser ? "{$toDept?->name} (Attn: {$toUser->name})" : ($toDept?->name ?? 'Next Office');

        $this->logMovement($document, $fromDeptId, $toDeptId, 'forwarded', $request->user(), $data['minutes_note'], $toUserId, $attPath, $attName);

        if ($document->isDirectChannel() && $toUser) {
            UserNotificationService::send(
                $toUser,
                'document_forwarded',
                "Private Channel Forwarded ({$document->tracking_number})",
                "{$request->user()->name} forwarded '{$document->subject}' to you: {$data['minutes_note']}",
                ['url' => route('documents.show', $document)]
            );
        } else {
            $this->notifyDepartmentUsers(
                $toDeptId,
                'document_forwarded',
                "File Forwarded ({$document->tracking_number})",
                "{$request->user()->name} minuted & forwarded '{$document->subject}' to {$targetLabel}: {$data['minutes_note']}",
                route('documents.show', $document),
                $toUser
            );
        }

        AuditService::log(
            'document_forwarded',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'to' => $targetLabel],
            "Forwarded {$document->tracking_number} ({$document->subject}) to {$targetLabel}: {$data['minutes_note']}"
        );

        return back()->with('success', "Document {$document->tracking_number} minuted & forwarded to {$targetLabel}.");
    }

    public function action(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserActOnCurrentOffice($request->user()), 403, 'Only the destination office or tagged approver can act on this document.');

        $data = $request->validate([
            'decision'            => 'required|in:approve,revert,return,feedback,reject,complete',
            'minutes_note'        => 'required_if:decision,revert,return,reject,feedback|nullable|string|max:2500',
            'response_attachment' => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
        ]);

        $decision = $data['decision'] === 'revert' ? 'return' : $data['decision'];
        $note = trim((string) ($data['minutes_note'] ?? ''));
        $currentDeptId = $document->current_department_id;
        [$attPath, $attName] = $this->storeUploadedFile($request, 'response_attachment');

        if ($request->hasFile('response_attachment') && $attPath) {
            $ver = $this->createVersionRecord(
                $document,
                $request->file('response_attachment'),
                $attPath,
                $request->user(),
                "Attached with decision ({$decision}): " . ($note ?: 'Updated document')
            );
            $document->update(['current_version' => $ver->version_label]);
        }

        $feedbackUpdate = [];
        if ($note !== '') {
            $feedbackUpdate = [
                'latest_feedback'    => $note,
                'latest_feedback_by' => $request->user()->id,
                'latest_feedback_at' => now(),
            ];
        }

        if ($decision === 'approve') {
            $finalNote = $note !== '' ? $note : 'Approved by ' . $request->user()->name . ' (' . $request->user()->primary_role . ').';
            $document->update(array_merge([
                'status'             => 'Approved',
                'current_handler_id' => $request->user()->id,
                'latest_feedback'    => $finalNote,
                'latest_feedback_by' => $request->user()->id,
                'latest_feedback_at' => now(),
            ], $attPath ? ['attachment_path' => $attPath, 'attachment_original_name' => $attName] : []));

            $this->logMovement($document, $currentDeptId, $currentDeptId, 'approved', $request->user(), $finalNote, null, $attPath, $attName);
            UserNotificationService::send($document->sender, 'document_approved', "Document Approved ({$document->tracking_number})", "'{$document->subject}' was approved by {$request->user()->name}: {$finalNote}", ['url' => route('documents.show', $document)]);
            AuditService::log('document_approved', MinistryDocument::class, $document->id, [], ['tracking_number' => $document->tracking_number, 'feedback' => $finalNote], "Approved document {$document->tracking_number} ({$document->subject}): {$finalNote}");
            $msg = "Document {$document->tracking_number} approved and recorded with digital signature.";
        } elseif ($decision === 'return') {
            $originId = $document->origin_department_id;
            $document->update(array_merge([
                'current_department_id'         => $originId,
                'status'                        => 'Returned',
                'current_handler_id'            => null,
                'received_at_current_office_at' => now(),
            ], $feedbackUpdate));

            $this->logMovement($document, $currentDeptId, $originId, 'returned', $request->user(), $note, $document->sender_id, $attPath, $attName);
            UserNotificationService::send($document->sender, 'document_returned', "Document Reverted ({$document->tracking_number})", "'{$document->subject}' was reverted by {$request->user()->name} for revision: {$note}", ['url' => route('documents.show', $document)]);
            AuditService::log('document_reverted', MinistryDocument::class, $document->id, [], ['tracking_number' => $document->tracking_number, 'feedback' => $note], "Reverted document {$document->tracking_number} ({$document->subject}) to sender: {$note}");
            $msg = "Document {$document->tracking_number} reverted to sender with feedback.";
        } elseif ($decision === 'feedback') {
            $newStatus = $document->status === 'In Transit' ? 'Under Review' : $document->status;
            $document->update(array_merge([
                'status'             => $newStatus,
                'current_handler_id' => $request->user()->id,
            ], $feedbackUpdate));

            $this->logMovement($document, $currentDeptId, $currentDeptId, 'feedback', $request->user(), $note, null, $attPath, $attName);
            if ((int) $document->sender_id !== (int) $request->user()->id) {
                UserNotificationService::send($document->sender, 'document_feedback', "Feedback on {$document->tracking_number}", "{$request->user()->name} commented on '{$document->subject}': {$note}", ['url' => route('documents.show', $document)]);
            }
            AuditService::log('document_feedback', MinistryDocument::class, $document->id, [], ['tracking_number' => $document->tracking_number, 'feedback' => $note], "Recorded feedback on {$document->tracking_number} ({$document->subject}): {$note}");
            $msg = "Feedback recorded on document {$document->tracking_number}.";
        } elseif ($decision === 'reject') {
            $document->update(array_merge([
                'status'             => 'Rejected',
                'current_handler_id' => $request->user()->id,
                'completed_at'       => now(),
            ], $feedbackUpdate));

            $this->logMovement($document, $currentDeptId, $currentDeptId, 'rejected', $request->user(), $note, null, $attPath, $attName);
            UserNotificationService::send($document->sender, 'document_rejected', "Document Rejected ({$document->tracking_number})", "'{$document->subject}' was rejected by {$request->user()->name}: {$note}", ['url' => route('documents.show', $document)]);
            AuditService::log('document_rejected', MinistryDocument::class, $document->id, [], ['tracking_number' => $document->tracking_number, 'reason' => $note], "Rejected document {$document->tracking_number} ({$document->subject}): {$note}");
            $msg = "Document {$document->tracking_number} rejected.";
        } else {
            $finalNote = $note !== '' ? $note : 'Action completed & archived.';
            $document->update([
                'status'             => 'Completed',
                'current_handler_id' => $request->user()->id,
                'latest_feedback'    => $finalNote,
                'latest_feedback_by' => $request->user()->id,
                'latest_feedback_at' => now(),
                'completed_at'       => now(),
            ]);

            $this->logMovement($document, $currentDeptId, $currentDeptId, 'completed', $request->user(), $finalNote, null, $attPath, $attName);
            UserNotificationService::send($document->sender, 'document_completed', "Document Completed ({$document->tracking_number})", "'{$document->subject}' has been marked completed.", ['url' => route('documents.show', $document)]);
            AuditService::log('document_completed', MinistryDocument::class, $document->id, [], ['tracking_number' => $document->tracking_number], "Marked document {$document->tracking_number} ({$document->subject}) as Completed");
            $msg = "Document {$document->tracking_number} marked as Completed.";
        }

        return back()->with('success', $msg);
    }

    public function feedback(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canUserGiveFeedback($request->user()), 403, 'You are not authorized to add feedback on this document.');

        $data = $request->validate([
            'feedback_note'       => 'required|string|max:2500',
            'feedback_attachment' => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
        ]);

        [$attPath, $attName] = $this->storeUploadedFile($request, 'feedback_attachment');
        $note = trim($data['feedback_note']);

        $document->update([
            'status'             => $document->status === 'In Transit' ? 'Under Review' : $document->status,
            'latest_feedback'    => $note,
            'latest_feedback_by' => $request->user()->id,
            'latest_feedback_at' => now(),
        ]);

        $this->logMovement(
            $document,
            $document->current_department_id,
            $document->current_department_id,
            'feedback',
            $request->user(),
            $note,
            null,
            $attPath,
            $attName
        );

        $this->notifyChannelMembers(
            $document,
            $request->user(),
            'document_feedback',
            "New Feedback ({$document->tracking_number})",
            "{$request->user()->name} ({$request->user()->primary_role}) left feedback on '{$document->subject}': {$note}"
        );

        AuditService::log(
            'document_feedback',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'feedback' => $note],
            "Feedback recorded on {$document->tracking_number} ({$document->subject}) by {$request->user()->name}: {$note}"
        );

        return back()->with('success', "Feedback recorded on {$document->tracking_number}.");
    }

    public function resubmit(Request $request, MinistryDocument $document): RedirectResponse
    {
        abort_unless($document->canSenderResubmit($request->user()), 403, 'Only the originating sender or office can revise and resubmit a reverted document.');

        $data = $request->validate([
            'minutes_note'       => 'required|string|max:2500',
            'revised_attachment' => 'nullable|file|max:' . self::MAX_FILE_KB . '|mimes:' . self::ALLOWED_FILE_MIMES,
        ]);

        [$attPath, $attName] = $this->storeUploadedFile($request, 'revised_attachment');
        $nextRev = (int) $document->revision_count + 1;

        $update = [
            'current_department_id'         => $document->destination_department_id,
            'current_handler_id'            => null,
            'status'                        => 'In Transit',
            'revision_count'                => $nextRev,
            'latest_feedback'               => "Revision #{$nextRev} submitted: " . trim($data['minutes_note']),
            'latest_feedback_by'            => $request->user()->id,
            'latest_feedback_at'            => now(),
            'received_at_current_office_at' => now(),
        ];

        if ($request->hasFile('revised_attachment') && $attPath) {
            $ver = $this->createVersionRecord(
                $document,
                $request->file('revised_attachment'),
                $attPath,
                $request->user(),
                "Resubmitted Revision #{$nextRev}: " . trim($data['minutes_note'])
            );
            $update['attachment_path'] = $attPath;
            $update['attachment_original_name'] = $attName;
            $update['current_version'] = $ver->version_label;
        }

        $document->update($update);

        $this->logMovement(
            $document,
            $document->origin_department_id,
            $document->destination_department_id,
            'resubmitted',
            $request->user(),
            "Revision #{$nextRev}: " . trim($data['minutes_note']) . ($attName ? " (Uploaded: {$attName})" : ''),
            $document->destination_user_id,
            $attPath,
            $attName
        );

        if ($document->isDirectChannel()) {
            $this->notifyChannelMembers(
                $document,
                $request->user(),
                'document_resubmitted',
                "Revised Document Resubmitted ({$document->tracking_number})",
                "{$request->user()->name} addressed feedback and resubmitted '{$document->subject}' (Revision #{$nextRev})."
            );
        } else {
            $this->notifyDepartmentUsers(
                $document->destination_department_id,
                'document_resubmitted',
                "Revised Document Resubmitted ({$document->tracking_number})",
                "{$request->user()->name} addressed feedback and resubmitted '{$document->subject}' (Revision #{$nextRev}).",
                route('documents.show', $document),
                $document->destinationUser
            );
        }

        AuditService::log(
            'document_resubmitted',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'revision' => $nextRev],
            "Resubmitted {$document->tracking_number} ({$document->subject}) — Revision #{$nextRev}: {$data['minutes_note']}"
        );

        return back()->with('success', "Revision #{$nextRev} of {$document->tracking_number} submitted.");
    }

    public function movementSlipPdf(Request $request, MinistryDocument $document)
    {
        abort_unless($document->canUserView($request->user()), 403, 'Access Restricted.');
        $document->load([
            'originDepartment',
            'currentDepartment',
            'destinationDepartment',
            'destinationUser',
            'sender',
            'versions.uploader',
            'signatures',
            'routingLogs.fromDepartment',
            'routingLogs.toDepartment',
            'routingLogs.targetUser',
        ]);
        $logoFile = public_path('images/logo.png');
        $logoDataUri = is_file($logoFile) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile)) : null;

        AuditService::log(
            'document_downloaded',
            MinistryDocument::class,
            $document->id,
            [],
            ['tracking_number' => $document->tracking_number, 'export' => 'movement_docket_pdf'],
            "Exported Movement Docket PDF for {$document->tracking_number}"
        );

        return Pdf::loadView('documents.slip-pdf', compact('document', 'logoDataUri'))
            ->setPaper('a4', 'portrait')
            ->download("MYS-Movement-Docket-{$document->tracking_number}.pdf");
    }

    public function logMovement(
        MinistryDocument $doc,
        ?int $fromDeptId,
        ?int $toDeptId,
        string $action,
        User $actor,
        ?string $note,
        ?int $targetUserId = null,
        ?string $attachmentPath = null,
        ?string $attachmentOriginalName = null
    ): DocumentRoutingLog {
        $now = now();
        $sig = 'DOC-SIG-' . strtoupper(substr(hash('sha256', $doc->tracking_number . '|' . $action . '|' . $actor->id . '|' . $now->toIso8601String()), 0, 10));

        return DocumentRoutingLog::create([
            'ministry_document_id'     => $doc->id,
            'from_department_id'       => $fromDeptId,
            'to_department_id'         => $toDeptId,
            'target_user_id'           => $targetUserId,
            'action'                   => $action,
            'actor_id'                 => $actor->id,
            'actor_name'               => $actor->name,
            'actor_role'               => $actor->primary_role,
            'minutes_note'             => $note,
            'attachment_path'          => $attachmentPath,
            'attachment_original_name' => $attachmentOriginalName,
            'digital_signature'        => $sig,
            'acted_at'                 => $now,
        ]);
    }

    private function createVersionRecord(
        MinistryDocument $document,
        UploadedFile $file,
        string $storedPath,
        User $uploader,
        string $changeNotes
    ): DocumentVersion {
        $nextNum = ((int) $document->versions()->max('version_number')) + 1;
        $rawBytes = @file_get_contents($file->getRealPath());
        $sha256 = is_string($rawBytes) ? hash('sha256', $rawBytes) : null;

        return DocumentVersion::create([
            'ministry_document_id' => $document->id,
            'version_number'       => $nextNum,
            'version_label'        => "v{$nextNum}.0",
            'file_path'            => $storedPath,
            'original_name'        => $file->getClientOriginalName(),
            'file_size'            => $this->formatBytes((int) $file->getSize()),
            'mime_type'            => $file->getMimeType(),
            'sha256_hash'          => $sha256,
            'change_notes'         => $changeNotes,
            'uploaded_by'          => $uploader->id,
        ]);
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

    private function storeUploadedFile(Request $request, string $field): array
    {
        if (!$request->hasFile($field)) {
            return [null, null];
        }
        $file = $request->file($field);
        return [EncryptedFileService::storeUploadedFile($file, 'ministry/documents'), $file->getClientOriginalName()];
    }

    private function notifyChannelMembers(MinistryDocument $document, User $actor, string $type, string $title, string $message): void
    {
        try {
            $recipients = $document->channelMembers()
                ->filter(fn ($u) => $u->is_active && (int) $u->id !== (int) $actor->id);

            foreach ($recipients as $recipient) {
                UserNotificationService::send($recipient, $type, $title, $message, [
                    'url' => route('documents.show', $document),
                ]);
            }
        } catch (\Throwable $e) {
            // Non-blocking notification failure
        }
    }

    private function notifyDepartmentUsers(int $departmentId, string $type, string $title, string $message, string $url, ?User $destinedUser = null): void
    {
        try {
            $dept = Department::find($departmentId);
            $users = User::where('is_active', true)
                ->whereHas('employee', fn ($q) => $q->where('department_id', $departmentId))
                ->get();

            if ($dept?->code === 'DMA') {
                $users = $users->merge(User::role('Deputy Minister for Administration')->where('is_active', true)->get());
            } elseif ($dept?->code === 'MINISTER') {
                $users = $users->merge(User::role('Minister')->where('is_active', true)->get());
            }

            if ($destinedUser && $destinedUser->is_active) {
                $users = $users->push($destinedUser);
            }

            foreach ($users->unique('id') as $recipient) {
                UserNotificationService::send($recipient, $type, $title, $message, ['url' => $url]);
            }
        } catch (\Throwable $e) {
            // Non-blocking notification failure
        }
    }
}
