<?php

namespace App\Modules\SalesLimit\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A calendar quarter in Polish time: an order paid at 0:30 on 1 January in Kraków belongs to the new year,
 * whatever the server's clock says.
 */
final readonly class Quarter
{
    public const TIMEZONE = 'Europe/Warsaw';

    /** The limit is counted by quarters since 2026; before that it was a monthly one. */
    public const FIRST_DAY = '2026-01-01';

    private const MONTHS = [1 => 'styczeń–marzec', 'kwiecień–czerwiec', 'lipiec–wrzesień', 'październik–grudzień'];

    private function __construct(public int $year, public int $number) {}

    public static function current(): self
    {
        return self::of(now());
    }

    public static function of(CarbonInterface $moment): self
    {
        $local = $moment->toImmutable()->setTimezone(self::TIMEZONE);

        return new self($local->year, $local->quarter);
    }

    /** The quarter from the address („2026-4”); the current one when there is none, or it has no limit to show yet. */
    public static function fromKey(mixed $key): self
    {
        $current = self::current();

        if (! is_string($key) || ! preg_match('/^(\d{4})-([1-4])$/', $key, $match)) {
            return $current;
        }

        $quarter = new self((int) $match[1], (int) $match[2]);

        return $quarter->firstDay() < self::FIRST_DAY || $quarter->firstDay() > $current->firstDay() ? $current : $quarter;
    }

    public function key(): string
    {
        return $this->year.'-'.$this->number;
    }

    public function label(): string
    {
        return $this->number.'. kwartał '.$this->year;
    }

    public function months(): string
    {
        return self::MONTHS[$this->number];
    }

    public function firstDay(): string
    {
        return sprintf('%04d-%02d-01', $this->year, $this->number * 3 - 2);
    }

    /** The moment the quarter starts, in the time zone the database keeps its dates in. */
    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->firstDay(), self::TIMEZONE)->setTimezone(config('app.timezone'));
    }

    public function next(): self
    {
        return $this->number === 4 ? new self($this->year + 1, 1) : new self($this->year, $this->number + 1);
    }

    /** Null before the first quarter that has a limit. */
    public function previous(): ?self
    {
        if ($this->firstDay() <= self::FIRST_DAY) {
            return null;
        }

        return $this->number === 1 ? new self($this->year - 1, 4) : new self($this->year, $this->number - 1);
    }

    public function isCurrent(): bool
    {
        return $this->key() === self::current()->key();
    }
}
