<?php

declare(strict_types=1);

namespace StreamFarm;

/**
 * A stream's category: the platforms that have one (YouTube, VK) show it.
 */
final class StreamCategory
{
    public const MUSIC = 'music';
    public const GAMING = 'gaming';
    public const SPORTS = 'sports';
    public const NEWS_AND_POLITICS = 'news_and_politics';
    public const EDUCATION = 'education';
    public const ENTERTAINMENT = 'entertainment';
    public const COMEDY = 'comedy';
    public const HOWTO_AND_STYLE = 'howto_and_style';
    public const SCIENCE_AND_TECHNOLOGY = 'science_and_technology';
    public const TRAVEL_AND_EVENTS = 'travel_and_events';
    public const PEOPLE_AND_BLOGS = 'people_and_blogs';
    public const FASHION = 'fashion';
    public const PETS_AND_ANIMALS = 'pets_and_animals';
    public const AUTOS_AND_VEHICLES = 'autos_and_vehicles';
    public const FILM_AND_ANIMATION = 'film_and_animation';
    public const NONPROFITS_AND_ACTIVISM = 'nonprofits_and_activism';
    public const OTHER = 'other';

    /** Every value this version of the SDK knows. */
    public const ALL = [
        self::MUSIC,
        self::GAMING,
        self::SPORTS,
        self::NEWS_AND_POLITICS,
        self::EDUCATION,
        self::ENTERTAINMENT,
        self::COMEDY,
        self::HOWTO_AND_STYLE,
        self::SCIENCE_AND_TECHNOLOGY,
        self::TRAVEL_AND_EVENTS,
        self::PEOPLE_AND_BLOGS,
        self::FASHION,
        self::PETS_AND_ANIMALS,
        self::AUTOS_AND_VEHICLES,
        self::FILM_AND_ANIMATION,
        self::NONPROFITS_AND_ACTIVISM,
        self::OTHER,
    ];
}
