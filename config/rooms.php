<?php

return [

    // Shown in the About dialog and the sidebar footer.
    'version' => env('ROOMS_VERSION', '0.1.0'),

    // The legacy ROOMS folder: files imported from the old app are kept as paths
    // relative to it (e.g. `uploads/Regional Office Orders/2024/...`) and read from
    // here, read-only. Copy them under storage/app/private to retire the folder.
    'legacy_root' => env('ROOMS_LEGACY_ROOT', base_path('../rooms')),

];
