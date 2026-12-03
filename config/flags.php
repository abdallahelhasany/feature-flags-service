<?php

return [

    /*
    | Shared secret for POST /api/v1/evaluate, sent as a Bearer token.
    | Leave empty to disable the endpoint (it then answers 503).
    */
    'api_key' => env('FLAGS_API_KEY'),

    /*
    | Accounts listed on the login page of the demo.
    */
    'demo_accounts' => [
        'admin@flags.test',
        'editor@flags.test',
        'viewer@flags.test',
        'maya@acme.test',
    ],
];
