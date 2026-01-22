<?php

namespace App\Support;

class StatusMapper
{
    /**
     * Normalize provider-specific status strings to a common set.
     * Returns a concise, cross-platform status for UI/reporting.
     */
    public static function normalize(string $platform, ?string $rawStatus): string
    {
        if (!$rawStatus) {
            return 'unknown';
        }

        $key = self::sanitize($rawStatus);
        $platform = strtolower($platform);

        // Provider maps: add/update as new platforms are integrated
        $maps = [
            'trendyol' => [
                'created' => 'created',
                'picking' => 'picking',
                'invoiced' => 'invoiced',
                'shipped' => 'shipped',
                'cancelled' => 'cancelled',
                'delivered' => 'delivered',
                'undelivered' => 'exception',
                'returned' => 'returned',
                'repack' => 'exception',
                'atcollectionpoint' => 'ready_for_pickup',
                'unpacked' => 'pending',
                'unsupplied' => 'exception',
                // Other statuses can be added here as needed
            ],
        ];

        $map = $maps[$platform] ?? [];
        return $map[$key] ?? 'unknown';
    }

    private static function sanitize(string $status): string
    {
        // Lowercase and remove spaces/underscores for consistent matching
        return str_replace([' ', '_'], '', strtolower($status));
    }
}
