<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Page;
use StreamFarm\Model\Payment;
use StreamFarm\Model\Plan;

/** The account's tariff and payments (`billing:read`). */
final class Account extends Resource
{
    /** Its add-ons, limits and how much of them is used, what is on sale. */
    public function plan(): Plan
    {
        return $this->item(Plan::class, 'GET', '/account/plan');
    }

    /**
     * A page of payments, newest first.
     *
     * @return Page<Payment>
     */
    public function payments(?int $page = null, ?int $size = null): Page
    {
        return $this->page(Payment::class, '/account/payments', ['page' => $page, 'size' => $size]);
    }

    /**
     * Every payment, page after page.
     *
     * @return \Generator<int, Payment>
     */
    public function allPayments(?int $size = null): \Generator
    {
        return self::paginate(fn(int $page): Page => $this->payments($page, $size));
    }
}
