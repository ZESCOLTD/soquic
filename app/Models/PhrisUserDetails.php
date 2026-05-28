<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Read-only mirror of the company HRIS view (Oracle).
 * Lives on the `oracle_phris` connection.
 *
 * Common columns observed on ipa_phris_view:
 *   con_per_no (employee/man number, PK)
 *   con_st_code ("ACT" = active)
 *   name, firstname, middlename, lastname
 *   staff_email, mobile_no, nrc, dob, sex
 *   contract_type, grade, position, job_code, job_title
 *   directorate, division, location, functional_section, station
 *   bu_code, cc_code, bu_name, cc_name
 */
class PhrisUserDetails extends Model
{
    protected $connection = 'oracle_phris';
    protected $table      = 'ipa_phris_view';
    protected $primaryKey = 'con_per_no';
    public    $incrementing = false;
    protected $keyType    = 'string';
    public    $timestamps = false;
}
