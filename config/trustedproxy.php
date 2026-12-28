<?php

// Reject wildcard peers, including the IPv4 and IPv6 default routes.
return [
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))),
        static function (string $peer): bool {
            [$ip, $prefix] = array_pad(explode('/', $peer, 2), 2, null);
            if (! filter_var($ip, FILTER_VALIDATE_IP)) {
                return false;
            }

            return $prefix === null || (preg_match('/^[1-9][0-9]{0,2}$/D', $prefix)
                && (int) $prefix <= (str_contains($ip, ':') ? 128 : 32));
        })),
];
