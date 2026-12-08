<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A payment of the account.
 *
 * The API document's `Payment`.
 */
final class Payment extends Model
{
    public readonly string $uuid;

    /** Когда начата оплата. */
    public readonly ?\DateTimeImmutable $createdAt;

    /** Когда оплачено; `null` — не оплачено. */
    public readonly ?\DateTimeImmutable $paidAt;

    /**
     * `new` — тариф с Free, `renewal` — следующий месяц тарифа (с опциями), `addon` — опция посреди месяца:
     * месяц опции, а если тариф кончается раньше — тариф до того же дня, `upgrade` — переход на тариф дороже
     * (Pro → Pro+) до конца оплаченного срока: доплата разницы цен за оставшиеся дни. Values: `new`, `renewal`,
     * `addon`, `upgrade`.
     */
    public readonly string $kind;

    /**
     * `pending` — ждёт оплаты, `succeeded` — оплачено, `canceled` — не оплачено или отменено, `refunded` —
     * деньги вернули. Values: `pending`, `succeeded`, `canceled`, `refunded`.
     */
    public readonly string $status;

    /** Что оплачено. */
    public readonly string $description;

    /** Сумма, копеек. */
    public readonly int $amountKopecks;

    /** С какого момента действует оплаченное; `null` — пока не оплачено. */
    public readonly ?\DateTimeImmutable $periodStart;

    /** До какого момента. */
    public readonly ?\DateTimeImmutable $periodEnd;

    /**
     * Почему не прошло, как сказал ЮKassa (`insufficient_funds`, `expired_on_confirmation`…); `expired` — не
     * оплатили за сутки.
     */
    public readonly ?string $cancelReason;

    /** Чек в «Мой налог»; `null` — пока нет. */
    public readonly ?string $receiptUrl;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->createdAt = self::dateOrNull($data, 'createdAt');
        $this->paidAt = self::dateOrNull($data, 'paidAt');
        $this->kind = self::string($data, 'kind');
        $this->status = self::string($data, 'status');
        $this->description = self::string($data, 'description');
        $this->amountKopecks = self::int($data, 'amountKopecks');
        $this->periodStart = self::dateOrNull($data, 'periodStart');
        $this->periodEnd = self::dateOrNull($data, 'periodEnd');
        $this->cancelReason = self::stringOrNull($data, 'cancelReason');
        $this->receiptUrl = self::stringOrNull($data, 'receiptUrl');
    }
}
