<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The encoder was turned away for a limit of the account.
 *
 * The API document's `Stream.session.publishRefused`.
 */
final class PublishRefused extends Model
{
    /** Когда энкодер получил отказ. */
    public readonly \DateTimeImmutable $at;

    /**
     * `live_streams` — у аккаунта уже столько эфиров одновременно, сколько можно; `input_bitrate` — энкодер
     * передавал больше допустимого битрейта, эфир остановлен (повторное подключение — не раньше `until`);
     * `input_height` — картинка больше, чем позволяет тариф, эфир остановлен через минуту после начала (повторно
     * — не раньше `until`); `monthly_minutes` — кончилось время эфира тарифа на этот месяц; `stream_frozen` —
     * трансляция заморожена: в аккаунте больше трансляций, чем позволяет тариф; `publish_path` — энкодер
     * подключился по адресу, в котором после ключа есть что-то ещё (обычно OBS с полным адресом в поле «Сервер»
     * и ключом в поле «Ключ потока»): в «Сервер» — `rtmp://<домен региона>/live`, в «Ключ потока» —
     * `<streamKey>/<streamKeySecret>`. Values: `live_streams`, `input_bitrate`, `input_height`,
     * `monthly_minutes`, `stream_frozen`, `publish_path`.
     */
    public readonly string $reason;

    /**
     * Для `live_streams` — сколько эфиров аккаунта уже шло, для `input_bitrate` — битрейт энкодера, кбит/с, для
     * `input_height` — меньшая сторона картинки, пикселей, для `monthly_minutes` — минут эфира за месяц, для
     * `stream_frozen` — сколько трансляций позволяет тариф, для `publish_path` — 0.
     */
    public readonly int $value;

    /**
     * Сколько можно: эфиров одновременно, кбит/с, пикселей по меньшей стороне, минут в месяц или трансляций; для
     * `publish_path` — 0.
     */
    public readonly int $limit;

    /**
     * Для `input_bitrate` и `input_height` — раньше этого времени новый эфир трансляции не начнётся. Пауза
     * растёт с каждой такой остановкой подряд: минута, 5 минут, 15 минут; после повторного подключения площадки
     * включаются, только когда эфир пройдёт проверку, из-за которой остановился (полминуты для битрейта, минута
     * для картинки). Для остальных причин — `null`.
     */
    public readonly ?\DateTimeImmutable $until;

    protected function hydrate(array $data): void
    {
        $this->at = self::date($data, 'at');
        $this->reason = self::string($data, 'reason');
        $this->value = self::int($data, 'value');
        $this->limit = self::int($data, 'limit');
        $this->until = self::dateOrNull($data, 'until');
    }
}
