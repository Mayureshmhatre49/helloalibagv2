<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Legal / Policy Details
    |--------------------------------------------------------------------------
    |
    | Used by the Privacy Policy and Terms of Service pages. Set the real
    | registered business name and the named grievance officer here — the
    | IT Act 2000 rules and the DPDP Act 2023 both expect a contactable
    | person to be published, not just a generic inbox.
    |
    */

    'entity_name' => env('LEGAL_ENTITY_NAME', 'Hello Alibaug'),

    'grievance_officer' => env('LEGAL_GRIEVANCE_OFFICER', 'The Grievance Officer'),

    'contact_email' => env('LEGAL_CONTACT_EMAIL', 'hello@helloalibaug.com'),

    // Date each policy was last changed. Shown on the page, and the privacy
    // date is stored with every enquiry as the version the sender agreed to.
    // Change it whenever the wording changes.
    'privacy_updated' => '2026-12-06',
    'terms_updated' => '2026-08-02',

];
