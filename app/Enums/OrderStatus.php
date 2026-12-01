<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'Pending';
    case Confirmed = 'Confirmed';
    case Preparing = 'Preparing';
    case Ready = 'Ready';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';

    /**
     * Statuses an order may move to from the current one.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Preparing, self::Cancelled],
            self::Preparing => [self::Ready, self::Cancelled],
            self::Ready => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The normal (non-cancelled) progression, used by the order tracker.
     *
     * @return list<string>
     */
    public static function progression(): array
    {
        return ['Pending', 'Confirmed', 'Preparing', 'Ready', 'Completed'];
    }
}
