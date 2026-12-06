<?php

namespace App\Http\Controllers;

use App\Models\ContractRenewal;
use App\Models\DepartmentCommunication;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\ExcuseApplication;
use App\Models\FinancialTransaction;
use App\Models\Grievance;
use App\Models\JobApplication;
use App\Services\EncryptedFileService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SecureFileController extends Controller
{
    public function employeePhoto(Request $request, Employee $employee): Response
    {
        if (!$employee->photo_path || !EncryptedFileService::exists($employee->photo_path)) {
            $fallback = public_path('images/default-avatar.png');
            abort_unless(is_file($fallback), 404);
            return response(file_get_contents($fallback), 200, [
                'Content-Type'           => 'image/png',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control'          => 'private, max-age=300',
            ]);
        }

        return EncryptedFileService::response(
            $employee->photo_path,
            "{$employee->employee_no}_photo",
            true
        );
    }

    public function verifiedIdPhoto(string $employeeNo, string $hash): Response
    {
        $employee = Employee::where('employee_no', $employeeNo)->firstOrFail();
        $expected = StaffIdCardController::verificationHash($employee);
        abort_unless(hash_equals($expected, strtoupper($hash)), 403, 'Invalid verification signature.');

        abort_unless($employee->photo_path && EncryptedFileService::exists($employee->photo_path), 404);

        return EncryptedFileService::response(
            $employee->photo_path,
            "{$employee->employee_no}_id_photo",
            true
        );
    }

    public function employeeDocument(Request $request, EmployeeDocument $document): Response
    {
        $user = $request->user();
        $isOwner = $user->employee_id && (int) $user->employee_id === (int) $document->employee_id;
        abort_unless($user->can('view employees') || $isOwner, 403, 'Unauthorized document access.');
        abort_unless($document->file_path && EncryptedFileService::exists($document->file_path), 404, 'Document not found.');

        $inline = $request->boolean('inline', true);
        return EncryptedFileService::response(
            $document->file_path,
            $document->title ?: basename($document->file_path),
            $inline,
            $document->mime_type
        );
    }

    public function excuseAttachment(Request $request, ExcuseApplication $excuse): Response
    {
        $user = $request->user();
        $isOwner = ($user->employee_id && (int) $user->employee_id === (int) $excuse->employee_id)
            || (int) $user->id === (int) $excuse->submitted_by;
        abort_unless($user->can('approve excuses') || $user->can('view employees') || $isOwner, 403, 'Unauthorized attachment access.');
        abort_unless($excuse->attachment_path && EncryptedFileService::exists($excuse->attachment_path), 404, 'Attachment not found.');

        return EncryptedFileService::response(
            $excuse->attachment_path,
            "excuse_{$excuse->id}_attachment",
            $request->boolean('inline', true)
        );
    }

    public function contractRenewalDocument(Request $request, ContractRenewal $renewal): Response
    {
        $user = $request->user();
        $isOwner = ($user->employee_id && (int) $user->employee_id === (int) $renewal->employee_id)
            || (int) $user->id === (int) $renewal->requested_by;
        abort_unless(
            $user->can('manage contract renewals') || $user->can('view contracts') || $user->can('view employees') || $isOwner,
            403,
            'Unauthorized contract document access.'
        );
        abort_unless($renewal->document_path && EncryptedFileService::exists($renewal->document_path), 404, 'Document not found.');

        return EncryptedFileService::response(
            $renewal->document_path,
            "contract_renewal_{$renewal->id}",
            $request->boolean('inline', true)
        );
    }

    public function jobApplicationResume(Request $request, JobApplication $application): Response
    {
        $user = $request->user();
        $isOwner = $user->employee_id && (int) $user->employee_id === (int) $application->employee_id;
        abort_unless(
            $user->can('view applications') || $user->can('manage applications') || $isOwner,
            403,
            'Unauthorized resume access.'
        );
        abort_unless($application->resume_path && EncryptedFileService::exists($application->resume_path), 404, 'Resume not found.');

        return EncryptedFileService::response(
            $application->resume_path,
            "resume_{$application->applicant_name}",
            $request->boolean('inline', true)
        );
    }

    public function grievanceEvidence(Request $request, Grievance $grievance): Response
    {
        $user = $request->user();
        $isOwner = (int) $user->id === (int) $grievance->submitted_by
            || ($user->employee_id && (int) $user->employee_id === (int) $grievance->employee_id);
        abort_unless(
            $user->can('view grievances') || $user->can('manage grievances') || $isOwner,
            403,
            'Unauthorized grievance file access.'
        );
        abort_unless($grievance->evidence_path && EncryptedFileService::exists($grievance->evidence_path), 404, 'Evidence file not found.');

        return EncryptedFileService::response(
            $grievance->evidence_path,
            "grievance_{$grievance->id}_evidence",
            $request->boolean('inline', false)
        );
    }

    public function departmentCommunicationAttachment(
        Request $request,
        DepartmentCommunication $communication,
        string $slot = 'attachment'
    ): Response {
        abort_unless($request->user()->can('manage department communications'), 403, 'Unauthorized communication attachment access.');

        $path = $slot === 'response'
            ? $communication->response_attachment_path
            : $communication->attachment_path;

        abort_unless($path && EncryptedFileService::exists($path), 404, 'Attachment not found.');

        return EncryptedFileService::response(
            $path,
            "{$communication->reference_no}_{$slot}",
            $request->boolean('inline', true)
        );
    }

    public function financeTransactionAttachment(Request $request, FinancialTransaction $transaction): Response
    {
        abort_unless($request->user()->can('view payroll'), 403, 'Unauthorized finance attachment access.');
        abort_unless($transaction->attachment_path && EncryptedFileService::exists($transaction->attachment_path), 404, 'Voucher attachment not found.');

        return EncryptedFileService::response(
            $transaction->attachment_path,
            "voucher_{$transaction->id}_attachment",
            $request->boolean('inline', true)
        );
    }
}
