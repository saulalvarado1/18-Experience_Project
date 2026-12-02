<?php

return [
    // Solo las IP/CIDR del proxy TLS administrado; vacío conserva el aislamiento local.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
