<?php

return [
    'too_early' => 'A lease can be renewed in the last :days days before it ends.',
    'reminder' => 'Lease ending in :days days: :unit at :property, ends :date. Open the app to renew it or plan the move-out.',
    'ended' => 'Lease ended on :date: :unit at :property. No new rent is charged until you renew it. Open the app to renew it or record the move-out.',
    'addendum' => [
        'title' => 'Lease renewal addendum',
        'intro' => 'This addendum renews the lease between :landlord (landlord) and :tenant (tenant) for :place, which started on :start.',
        'place' => 'Home',
        'previous_end' => 'Previous end date',
        'new_end' => 'New end date',
        'old_rent' => 'Monthly rent until now',
        'new_rent' => 'Monthly rent from :date',
        'rest_unchanged' => 'All other terms of the original lease stay the same.',
        'cap_note' => 'The increase is within the :cap% yearly limit set for Addis Ababa.',
        'register' => 'Register this addendum with the woreda or sub-city office together with the original lease, as the rent directive requires.',
        'landlord_sign' => 'Landlord: :name',
        'tenant_sign' => 'Tenant: :name',
        'date' => 'Date: :date',
    ],
];
