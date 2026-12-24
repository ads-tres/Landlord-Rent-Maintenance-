<?php

// Error pages people see in the browser, by HTTP status.
return [
    '404' => ['title' => 'Page not found', 'body' => 'This link is wrong or no longer works. Ask your landlord for a new one.'],
    '413' => ['title' => 'The photo is too large', 'body' => 'Go back and choose a smaller photo, or send without one.'],
    '419' => ['title' => 'This page was open too long', 'body' => 'Go back, refresh the page and try again.'],
    '429' => ['title' => 'Please wait a little', 'body' => 'Too many tries in a short time. Try again in a few minutes.'],
    '500' => ['title' => 'Something went wrong', 'body' => 'The problem is on our side. Try again in a few minutes.'],
    '503' => ['title' => 'We\'ll be right back', 'body' => 'The service is being updated. Try again in a few minutes.'],
];
