<?php

declare(strict_types=1);

namespace StreamFarm;

/**
 * What a key may do. Which one a method needs is in its description.
 */
final class Scope
{
    public const STREAMS_READ = 'streams:read';
    public const STREAMS_WRITE = 'streams:write';
    public const STREAMS_CREDENTIALS = 'streams:credentials';
    public const PLATFORMS_READ = 'platforms:read';
    public const PLATFORMS_WRITE = 'platforms:write';
    public const ADS_READ = 'ads:read';
    public const ADS_WRITE = 'ads:write';
    public const OVERLAY_WRITE = 'overlay:write';
    public const COMMENTS_READ = 'comments:read';
    public const COMMENTS_MODERATE = 'comments:moderate';
    public const CONNECTIONS_READ = 'connections:read';
    public const STUDIO_READ = 'studio:read';
    public const STUDIO_WRITE = 'studio:write';
    public const BILLING_READ = 'billing:read';

    /** Every value this version of the SDK knows. */
    public const ALL = [
        self::STREAMS_READ,
        self::STREAMS_WRITE,
        self::STREAMS_CREDENTIALS,
        self::PLATFORMS_READ,
        self::PLATFORMS_WRITE,
        self::ADS_READ,
        self::ADS_WRITE,
        self::OVERLAY_WRITE,
        self::COMMENTS_READ,
        self::COMMENTS_MODERATE,
        self::CONNECTIONS_READ,
        self::STUDIO_READ,
        self::STUDIO_WRITE,
        self::BILLING_READ,
    ];
}
