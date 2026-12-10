<?php

namespace App\Modules\SaaS\Services;

use App\Modules\Core\Support\TenantContext;
use App\Modules\SaaS\Models\Complaint;
use App\Modules\SaaS\Models\PhoneLog;
use App\Modules\SaaS\Models\PostalLog;
use App\Modules\SaaS\Models\Visitor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class FrontOfficeService
{
    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function checkInVisitor(array $data): Visitor
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Visitor::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'visitor_name' => trim((string) $data['visitor_name']),
            'phone' => trim((string) $data['phone']),
            'purpose' => trim((string) $data['purpose']),
            'whom_to_see' => trim((string) $data['whom_to_see']),
            'check_in' => $data['check_in'] ?? now(),
            'entry_pass_no' => $data['entry_pass_no'] ?? 'VIS-'.strtoupper(Str::random(6)),
            'status' => 'checked_in',
            'created_by' => $data['created_by'] ?? Auth::id(),
        ]);
    }

    public function checkOutVisitor(int $visitorId): Visitor
    {
        /** @var Visitor $visitor */
        $visitor = Visitor::query()->withoutSchoolScope()->findOrFail($visitorId);
        $visitor->update([
            'check_out' => now(),
            'status' => 'checked_out',
        ]);

        return $visitor->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function logPhoneCall(array $data): PhoneLog
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return PhoneLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'caller_name' => trim((string) $data['caller_name']),
            'phone' => trim((string) $data['phone']),
            'type' => $data['type'] ?? 'incoming',
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'notes' => $data['notes'] ?? null,
            'logged_by' => $data['logged_by'] ?? Auth::id(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function logPostal(array $data): PostalLog
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return PostalLog::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'type' => $data['type'] ?? 'receive',
            'sender_receiver' => trim((string) $data['sender_receiver']),
            'subject' => trim((string) $data['subject']),
            'tracking_no' => $data['tracking_no'] ?? null,
            'date' => $data['date'] ?? now()->toDateString(),
            'status' => $data['status'] ?? 'logged',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createComplaint(array $data): Complaint
    {
        $schoolId = (int) ($data['school_id'] ?? $this->tenantContext->getSchoolId());

        return Complaint::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'ticket_no' => $data['ticket_no'] ?? 'TKT-'.strtoupper(Str::random(6)),
            'complainant_name' => trim((string) $data['complainant_name']),
            'complainant_type' => $data['complainant_type'] ?? 'parent',
            'subject' => trim((string) $data['subject']),
            'description' => trim((string) $data['description']),
            'status' => 'open',
            'assigned_to' => $data['assigned_to'] ?? null,
        ]);
    }

    public function resolveComplaint(int $complaintId, string $resolution): Complaint
    {
        /** @var Complaint $complaint */
        $complaint = Complaint::query()->withoutSchoolScope()->findOrFail($complaintId);
        $complaint->update([
            'status' => 'resolved',
            'resolution' => trim($resolution),
        ]);

        return $complaint->refresh();
    }
}
