<?php

return [
    'duplicate_reference' => 'This reference was already logged on :date for :tenant.',
    'exceeds_owed' => 'This is more than the lease owes, including all remaining months. The most you can log is Br :max.',
    'cannot_void_online' => 'Online and deposit payments cannot be removed here.',
    'no_cash' => 'Rent paid on or after :date can\'t be in cash. Choose Telebirr or bank transfer.',
    'methods' => [
        'cash' => 'Cash',
        'telebirr' => 'Telebirr',
        'bank' => 'Bank transfer',
        'chapa' => 'Chapa',
        'deposit' => 'From deposit',
    ],
    'telegram_cta' => 'Get receipts and repair updates on Telegram (free)',
    'receipt' => [
        'title' => 'Rent receipt',
        'received_from' => 'Received from :name',
        'unit' => 'Unit',
        'method' => 'Paid by',
        'reference' => 'Reference',
        'landlord' => 'Landlord',
        'covers' => 'For',
        'amount' => 'Amount',
        'partial' => 'part',
        'total' => 'Total',
        'outstanding' => 'Still to pay on this lease: :amount',
        'footer' => 'Recorded with :app',
    ],
];
