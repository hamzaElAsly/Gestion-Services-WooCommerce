<?php

return [
    // Comma-separated email allowlist for permanent catalogue deletion.
    'clear_admin_emails' => array_values(array_filter(array_map(
        static fn (string $email): string => mb_strtolower(trim($email)),
        explode(',', (string) env('CATALOG_ADMIN_EMAILS', '')),
    ))),
];
