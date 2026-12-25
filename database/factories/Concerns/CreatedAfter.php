<?php

namespace Database\Factories\Concerns;

use DateTimeInterface;
use Illuminate\Support\Carbon;

trait CreatedAfter
{
    protected function getMaxCreateDate(): DateTimeInterface|string
    {
        return 'now';
    }

    protected function createdAfter(?DateTimeInterface $parentCreatedAt): static
    {
        return $this->state([
            'created_at' => function () use ($parentCreatedAt): DateTimeInterface {
                $start = Carbon::parse($parentCreatedAt);
                $end = Carbon::parse($this->getMaxCreateDate());

                return fake()->dateTimeBetween($start, $end->lessThan($start) ? $start : $end);
            },
        ]);
    }
}
