<?php

// Draft for review by an Ethiopian lawyer before launch. It must match what the code does:
// when a service, a stored field or a keep period changes, change this text, lang/am/privacy.php
// and Consent::PRIVACY_NOTICE_VERSION too.
return [
    'title' => 'Privacy notice',
    'updated' => 'Version 2026-12-24 · draft pending legal review',
    'sections' => [
        ['h' => 'Who we are', 'p' => ':app helps landlords keep records of leases, rent and repairs. The landlord decides what is recorded about their tenants; we store it for them.'],
        ['h' => 'What we store', 'p' => [
            'About landlords, second owners and caretakers: name, phone number, address and ID number if given for the lease, settings, and the bank account number if online rent is switched on.',
            'About tenants: name, phone number, address, ID number if the lease needs it, lease details, payments, how much rent was paid on time, repair requests with photos or voice messages, messages sent, and notes the landlord writes.',
            'About people who apply to rent a home: name, phone number, number of people in the household, move-in date and message.',
        ]],
        ['h' => 'Why', 'p' => 'To keep rent and lease records, send receipts and reminders, take online rent, handle repairs and choose a tenant. We do not sell data or use it for advertising.'],
        ['h' => 'Where it is stored', 'p' => 'On servers located in Ethiopia. ID numbers and bank account numbers are encrypted. Some messages also pass through services outside Ethiopia, listed below.'],
        ['h' => 'Who can see it', 'p' => [
            'The landlord who recorded it, and a second owner if the landlord adds one. A second owner sees everything about the homes and tenants that the landlord sees.',
            'A caretaker, if the landlord adds one. Caretakers can see tenants\' details, their leases, payments and repairs, and applications to rent. They cannot see a saved ID number, photos of the signed lease, or the landlord\'s private notes about a tenant.',
            'Our own staff, only to set up a landlord\'s account, fix a problem or obey the law.',
            'Anyone who has the private link to a receipt, tenant page or deposit statement. Do not share these links.',
        ]],
        ['h' => 'Services we use', 'p' => [
            'SMS: AfroMessage and the mobile networks receive the phone number and the message.',
            'Telegram, only if you connect it: messages, and any repair photos or voice messages you send there, pass through Telegram\'s servers outside Ethiopia. We leave tenants\' names and ID numbers out of the messages we send. Send /stop to go back to SMS.',
            'Google (Firebase): sends alerts to landlords\' phones through servers outside Ethiopia. An alert can include the unit, an amount or the title of a repair, but not the tenant\'s name.',
            'Chapa, only if rent is paid online: receives the tenant\'s phone number, the amount and the landlord\'s bank account. We never see card or wallet PINs.',
        ]],
        ['h' => 'How long we keep it', 'p' => [
            'Tenant records: until the landlord removes them or closes their account.',
            'Applications to rent: 30 days after the person is not chosen or the listing closes.',
            'A closed landlord account: deleted with everything in it after 30 days.',
            'Backups: 14 days. Deleted data can stay in a backup until then.',
        ]],
        ['h' => 'Your rights', 'p' => 'Tenants can ask their landlord for a copy of their data, a correction, or, once the lease has ended, removal of their personal details. Payment amounts, lease dates and any signed lease or proof of payment the landlord has saved can be kept for tax and legal records.'],
        ['h' => 'If something goes wrong', 'p' => 'If personal data is exposed, we will notify the Ethiopian Communications Authority within 72 hours and inform the people affected.'],
        ['h' => 'Contact', 'p' => 'Questions about your data: contact your landlord first.'],
    ],
    'contact_us' => 'You can also contact us: :contact',
];
