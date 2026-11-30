<?php

declare(strict_types=1);

namespace StreamFarm;

/**
 * Kinds of platform: the `type` of a platform, comment or connection.
 * `CUSTOM_1`…`CUSTOM_5` are RTMP servers of your own. The API may add kinds: compare with
 * these, don't treat the list as closed.
 */
final class PlatformType
{
    public const TELEGRAM = 'telegram';
    public const VK = 'vk';
    public const VKLIVE = 'vklive';
    public const OK = 'ok';
    public const RUTUBE = 'rutube';
    public const YOUTUBE = 'youtube';
    public const TWITCH = 'twitch';
    public const TIKTOK = 'tiktok';
    public const LIKEE = 'likee';
    public const GOODGAME = 'goodgame';
    public const CUSTOM_1 = 'custom_1';
    public const CUSTOM_2 = 'custom_2';
    public const CUSTOM_3 = 'custom_3';
    public const CUSTOM_4 = 'custom_4';
    public const CUSTOM_5 = 'custom_5';

    /** Every value this version of the SDK knows. */
    public const ALL = [
        self::TELEGRAM,
        self::VK,
        self::VKLIVE,
        self::OK,
        self::RUTUBE,
        self::YOUTUBE,
        self::TWITCH,
        self::TIKTOK,
        self::LIKEE,
        self::GOODGAME,
        self::CUSTOM_1,
        self::CUSTOM_2,
        self::CUSTOM_3,
        self::CUSTOM_4,
        self::CUSTOM_5,
    ];
}
