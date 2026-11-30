<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The broadcast's limits and times.
 *
 * The API document's `Stream.session`.
 */
final class StreamSession extends Model
{
    /** С какого момента идёт текущий эфир; `null` — энкодер выключен. */
    public readonly ?\DateTimeImmutable $startedAt;

    /** Когда лимит длительности остановит эфир; `null` — без лимита или энкодер выключен. */
    public readonly ?\DateTimeImmutable $endsAt;

    /** Лимит длительности эфира в минутах; 0 — без лимита. */
    public readonly int $limitMinutes;

    /** Сколько минут эфира у аккаунта в календарный месяц (UTC) по тарифу; 0 — без лимита. */
    public readonly int $monthlyLimitMinutes;

    /**
     * Когда при нынешнем темпе кончится время эфира на месяц и эфир остановится (два эфира аккаунта одновременно
     * тратят его вдвое быстрее); `null` — без месячного лимита или энкодер выключен. Остановит эфир то, что
     * раньше: это время или `endsAt`.
     */
    public readonly ?\DateTimeImmutable $monthEndsAt;

    /** Пауза после остановки по лимиту длительности, в минутах; 0 — без паузы. */
    public readonly int $cooldownMinutes;

    /** После остановки по лимиту новые эфиры аккаунта не начнутся до этого времени. */
    public readonly ?\DateTimeImmutable $publishBlockedUntil;

    /**
     * Почему энкодер недавно не пустили в эфир: по лимиту аккаунта или по адресу публикации (`publish_path`);
     * `null` — не было отказа за последние 10 минут (или с конца паузы после остановки) или с тех пор эфир
     * начался.
     */
    public readonly ?PublishRefused $publishRefused;

    /**
     * Последний эфир трансляции остановлен по лимиту длительности; `null` — с тех пор начался новый эфир или
     * последний закончился сам.
     */
    public readonly ?LimitStopped $limitStopped;

    /**
     * Лимит битрейта энкодера, кбит/с, со звуком; 0 — без лимита. Для 1080p хватает 4500–6000, для 1080p 60 к/с
     * — 6000–8000; в OBS лучше «Управление битрейтом: CBR», VBR и CQP дают всплески выше лимита.
     */
    public readonly int $inputLimitKbps;

    /**
     * Выше этого битрейта (лимит с запасом на всплески) эфир останавливается, повторное подключение — не раньше
     * чем через минуту; 0 — без лимита.
     */
    public readonly int $inputStopKbps;

    protected function hydrate(array $data): void
    {
        $this->startedAt = self::dateOrNull($data, 'startedAt');
        $this->endsAt = self::dateOrNull($data, 'endsAt');
        $this->limitMinutes = self::int($data, 'limitMinutes');
        $this->monthlyLimitMinutes = self::int($data, 'monthlyLimitMinutes');
        $this->monthEndsAt = self::dateOrNull($data, 'monthEndsAt');
        $this->cooldownMinutes = self::int($data, 'cooldownMinutes');
        $this->publishBlockedUntil = self::dateOrNull($data, 'publishBlockedUntil');
        $this->publishRefused = self::modelOrNull($data, 'publishRefused', PublishRefused::class);
        $this->limitStopped = self::modelOrNull($data, 'limitStopped', LimitStopped::class);
        $this->inputLimitKbps = self::int($data, 'inputLimitKbps');
        $this->inputStopKbps = self::int($data, 'inputStopKbps');
    }
}
