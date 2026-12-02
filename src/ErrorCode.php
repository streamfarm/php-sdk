<?php

declare(strict_types=1);

namespace StreamFarm;

/**
 * The `error.code`s the API answers with (ApiException::getErrorCode()). New ones may come:
 * compare with these, don't treat the list as closed. `HTTP_ERROR` is the SDK's own: an answer
 * that isn't the API's JSON (a proxy's page).
 */
final class ErrorCode
{
    public const BAD_REQUEST = 'bad_request';
    public const UNAUTHORIZED = 'unauthorized';
    public const INSUFFICIENT_SCOPE = 'insufficient_scope';
    public const FORBIDDEN = 'forbidden';
    public const ACCOUNT_BLOCKED = 'account_blocked';
    public const NOT_FOUND = 'not_found';
    public const CONFLICT = 'conflict';
    public const CONNECTION_REQUIRED = 'connection_required';
    public const STREAM_NOT_LIVE = 'stream_not_live';
    public const STREAM_NOT_DEPLOYED = 'stream_not_deployed';
    public const STREAM_NOT_TRANSCODED = 'stream_not_transcoded';
    public const PAID_PROMOTION_OFF = 'paid_promotion_off';
    public const AD_ON_AIR = 'ad_on_air';
    public const PLAN_LIMIT = 'plan_limit';
    public const AD_INCOMPLETE = 'ad_incomplete';
    public const AD_TEXT_TOO_LONG = 'ad_text_too_long';
    public const RATE_LIMITED = 'rate_limited';
    public const INTERNAL_ERROR = 'internal_error';
    public const NOT_SUPPORTED = 'not_supported';
    public const CORE_UNAVAILABLE = 'core_unavailable';
    public const PLATFORM_QUOTA_EXCEEDED = 'platform_quota_exceeded';
    public const PLATFORM_RECONNECT_REQUIRED = 'platform_reconnect_required';
    public const PLATFORM_RATE_LIMITED = 'platform_rate_limited';
    public const PLATFORM_REFUSED = 'platform_refused';
    public const PLATFORM_UNAVAILABLE = 'platform_unavailable';
    public const STUDIO_UNAVAILABLE = 'studio_unavailable';
    public const INVITE_LIMIT = 'invite_limit';
    public const STUDIO_SERVER_UNAVAILABLE = 'studio_server_unavailable';
    public const HTTP_ERROR = 'http_error';

    /** Every value this version of the SDK knows. */
    public const ALL = [
        self::BAD_REQUEST,
        self::UNAUTHORIZED,
        self::INSUFFICIENT_SCOPE,
        self::FORBIDDEN,
        self::ACCOUNT_BLOCKED,
        self::NOT_FOUND,
        self::CONFLICT,
        self::CONNECTION_REQUIRED,
        self::STREAM_NOT_LIVE,
        self::STREAM_NOT_DEPLOYED,
        self::STREAM_NOT_TRANSCODED,
        self::PAID_PROMOTION_OFF,
        self::AD_ON_AIR,
        self::PLAN_LIMIT,
        self::AD_INCOMPLETE,
        self::AD_TEXT_TOO_LONG,
        self::RATE_LIMITED,
        self::INTERNAL_ERROR,
        self::NOT_SUPPORTED,
        self::CORE_UNAVAILABLE,
        self::PLATFORM_QUOTA_EXCEEDED,
        self::PLATFORM_RECONNECT_REQUIRED,
        self::PLATFORM_RATE_LIMITED,
        self::PLATFORM_REFUSED,
        self::PLATFORM_UNAVAILABLE,
        self::STUDIO_UNAVAILABLE,
        self::INVITE_LIMIT,
        self::STUDIO_SERVER_UNAVAILABLE,
        self::HTTP_ERROR,
    ];
}
