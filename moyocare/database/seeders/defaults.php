<?php
declare(strict_types=1);

/**
 * Default roles, permissions and the starting role-permission matrix.
 * Permissions for later modules are seeded now so the access model is complete from Sprint 1.
 */

$permissions = [
    // module => [slug => description]
    'Users and access' => [
        'users.view'         => 'View user accounts',
        'users.create'       => 'Create user accounts',
        'users.edit'         => 'Edit user accounts',
        'users.suspend'      => 'Suspend and reactivate accounts, reset passwords',
        'users.assign_roles' => 'Assign roles to users',
        'roles.view'         => 'View roles and permissions',
        'roles.manage'       => 'Change which permissions each role has',
        'audit.view'         => 'View the audit log',
        'settings.manage'    => 'Change system settings',
    ],
    'Patients' => [
        'patients.view'   => 'View patient profiles (demographics only)',
        'patients.create' => 'Register patients',
        'patients.edit'   => 'Edit patient profiles',
    ],
    'Staff' => [
        'staff.view'         => 'View staff and contractor profiles',
        'staff.manage'       => 'Manage staff profiles and schedules',
        'credentials.verify' => 'Verify professional credentials',
    ],
    'Scheduling' => [
        'appointments.view_own' => 'View own appointments',
        'appointments.view_all' => 'View all appointments',
        'appointments.create'   => 'Book appointments',
        'appointments.manage'   => 'Reschedule and cancel appointments',
        'visits.manage'         => 'Register walk-in visits and check patients in',
        'queue.manage'          => 'Manage patient queues',
    ],
    'Clinical' => [
        'triage.record'         => 'Record triage and vital signs',
        'records.view_own'      => 'View own medical records',
        'records.view_clinical' => 'View patient clinical records',
        'records.write_clinical'=> 'Write clinical notes and records',
        'encounters.manage'     => 'Run consultations and encounters',
        'prescriptions.create'  => 'Issue prescriptions',
        'prescriptions.dispense'=> 'Verify and dispense prescriptions',
        'lab.request'           => 'Request laboratory tests',
        'lab.manage'            => 'Process laboratory tests and results',
    ],
    'Home visits and transport' => [
        'homevisits.request'  => 'Request a home visit',
        'homevisits.dispatch' => 'Assign and dispatch home visits',
        'homevisits.attend'   => 'Accept and carry out home visits',
        'transport.manage'    => 'Manage transport and ambulance requests',
    ],
    'Finance and reports' => [
        'billing.view'   => 'View invoices and payments',
        'billing.manage' => 'Create invoices, record payments and refunds',
        'reports.view'   => 'View operational and financial reports',
    ],
];

$roles = [
    'super_admin'            => ['Super Administrator',   'Full control of the platform. Has no clinical record access by design.', 1],
    'clinic_manager'         => ['Clinic Manager',        'Operations and facility management.', 1],
    'receptionist'           => ['Receptionist',          'Patient registration, bookings and walk-ins.', 1],
    'doctor'                 => ['Doctor',                'Consultations, diagnoses and prescriptions.', 1],
    'nurse'                  => ['Nurse',                 'Triage, vital signs and nursing records.', 1],
    'lab_technician'         => ['Laboratory Technician', 'Test processing and results.', 1],
    'pharmacist'             => ['Pharmacist',            'Prescription verification and dispensing.', 1],
    'accountant'             => ['Accountant',            'Billing, receipts and financial reports.', 1],
    'ambulance_operator'     => ['Ambulance Operator',    'Transport and emergency assignments.', 1],
    'home_visit_coordinator' => ['Home Visit Coordinator','Home visit scheduling and dispatch.', 1],
    'patient'                => ['Patient',               'Own profile, bookings and permitted records.', 0],
];

$matrix = [
    'super_admin' => [
        'users.view', 'users.create', 'users.edit', 'users.suspend', 'users.assign_roles',
        'roles.view', 'roles.manage', 'audit.view', 'settings.manage',
        'patients.view', 'staff.view', 'staff.manage', 'credentials.verify', 'reports.view', 'billing.view',
    ],
    'clinic_manager' => [
        'users.view', 'patients.view', 'staff.view', 'staff.manage', 'credentials.verify',
        'appointments.view_all', 'appointments.manage', 'visits.manage', 'queue.manage',
        'homevisits.dispatch', 'transport.manage', 'billing.view', 'reports.view',
    ],
    'receptionist' => [
        'patients.view', 'patients.create', 'patients.edit',
        'appointments.view_all', 'appointments.create', 'appointments.manage',
        'visits.manage', 'queue.manage', 'billing.view',
    ],
    'doctor' => [
        'patients.view', 'appointments.view_all', 'queue.manage',
        'records.view_clinical', 'records.write_clinical', 'encounters.manage',
        'prescriptions.create', 'lab.request', 'homevisits.attend',
    ],
    'nurse' => [
        'patients.view', 'queue.manage', 'triage.record',
        'records.view_clinical', 'records.write_clinical', 'homevisits.attend',
    ],
    'lab_technician'         => ['patients.view', 'lab.manage'],
    'pharmacist'             => ['patients.view', 'prescriptions.dispense'],
    'accountant'             => ['billing.view', 'billing.manage', 'reports.view'],
    'ambulance_operator'     => ['transport.manage'],
    'home_visit_coordinator' => ['patients.view', 'staff.view', 'homevisits.dispatch'],
    'patient'                => ['records.view_own', 'appointments.view_own', 'appointments.create', 'homevisits.request'],
];

$departments = [
    'General Outpatient' => 'Doctor consultations for walk-in and booked patients',
    'Nursing and Triage' => 'Triage, observations and nursing care',
    'Reception'          => 'Registration, bookings and queues',
    'Laboratory'         => 'Sample collection and testing',
    'Pharmacy'           => 'Dispensing and medicine stock',
    'Home Care'          => 'Doctor and nurse home visits',
    'Transport'          => 'Patient transport and ambulance coordination',
    'Administration'     => 'Management, finance and support',
];

$settings = [
    'clinic_name'        => 'MoyoCare',
    'clinic_phone'       => '',
    'currency'           => 'MWK',
    'timezone'           => 'Africa/Blantyre',
    'emergency_guidance' => 'If this is an emergency, do not wait for an online reply. Go to your nearest hospital or call your local emergency number now.',
];

return compact('permissions', 'roles', 'matrix', 'departments', 'settings');
