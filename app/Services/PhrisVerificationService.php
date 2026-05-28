<?php

namespace App\Services;

use App\Models\PhrisUserDetails;

/**
 * Wraps the PHRIS lookup used during employee self-registration.
 *
 * When PHRIS verification is disabled (default in dev/test), `lookup()`
 * returns null and callers should fall back to the free-form flow.
 */
class PhrisVerificationService
{
    public function enabled(): bool
    {
        return (bool) config('auth.phris.enabled', false);
    }

    /**
     * Find an active employee in PHRIS by their employee number.
     * Returns an array of user fields ready for User::updateOrCreate,
     * or null if not found / inactive / PHRIS disabled.
     */
    public function lookup(string $employeeNo): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $active = config('auth.phris.active_status', 'ACT');

        $row = PhrisUserDetails::where('con_per_no', $employeeNo)
            ->where('con_st_code', $active)
            ->first();

        if (! $row) {
            return null;
        }

        return $this->mapToUserAttributes($row);
    }

    /**
     * Map a raw PHRIS row to local users-table attributes.
     */
    public function mapToUserAttributes(PhrisUserDetails $row): array
    {
        $strip = (string) config('auth.phris.strip_email', '');
        $rawEmail = trim(strtolower((string) ($row->staff_email ?? '')));
        $email = $strip !== '' ? str_replace($strip, '', $rawEmail) : $rawEmail;

        return array_filter([
            'employee_no'        => $row->con_per_no,
            'name'               => $row->name,
            'firstname'          => $row->firstname ?? null,
            'middlename'         => $row->middlename ?? null,
            'lastname'           => $row->lastname ?? null,
            'email'              => $email ?: null,
            'nrc'                => $row->nrc ?? null,
            'dob'                => $row->dob ?? null,
            'sex'                => $row->sex ?? null,
            'mobile_no'          => $row->mobile_no ?? null,
            'bu_code'            => $row->bu_code ?? null,
            'cc_code'            => $row->cc_code ?? null,
            'bu_name'            => $row->bu_name ?? null,
            'cc_name'            => $row->cc_name ?? null,
            'directorate'        => $row->directorate ?? null,
            'division'           => $row->division ?? null,
            'location'           => $row->location ?? null,
            'functional_section' => $row->functional_section ?? null,
            'station'            => $row->station ?? null,
            'position'           => $row->position ?? null,
            'job_code'           => $row->job_code ?? null,
            'job_title'          => $row->job_title ?? null,
            'grade'              => $row->grade ?? null,
            'contract_type'      => $row->contract_type ?? null,
        ], fn ($v) => ! is_null($v) && $v !== '');
    }
}
