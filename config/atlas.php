<?php

return [
    // Clients get <id>.<client_domain> by default, e.g. kochai.atlas.af
    'client_domain' => env('ATLAS_CLIENT_DOMAIN', 'atlas.af'),
    // Shown to clients whose subscription has ended.
    'support_whatsapp' => env('ATLAS_SUPPORT_WHATSAPP', '12312934215'),
];
