<?php

return [

    // The value of data-site in the line that Nevue gives you. Without it the package does nothing.
    'site' => env('NEVUE_SITE_ID'),

    // Only for events that your server sends: a key with the permission "Send events from a server".
    'key' => env('NEVUE_KEY'),

    // The currency of an event with an amount, when the event does not name one.
    'currency' => env('NEVUE_CURRENCY', 'USD'),

    // Send events through your queue. Otherwise they go out right after the response.
    'queue' => env('NEVUE_QUEUE', false),

    // The script from your own domain, such as /a1b2c3/s.js: https://nevue.io/docs/own-address
    'src' => env('NEVUE_SRC'),

];
