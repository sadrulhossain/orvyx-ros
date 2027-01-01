<?php

namespace App\Enums;

enum SizeSampleStatus: string
{
    case Requested = 'requested';
    case InMaking = 'in_making';
    case Ready = 'ready';
    case Sent = 'sent';
    case Approved = 'approved';
    case Returned = 'returned';

    /** @return list<self> The statuses that may follow this one. */
    public function next(): array
    {
        return match ($this) {
            self::Requested => [self::InMaking],
            self::InMaking => [self::Ready],
            self::Ready => [self::Sent],
            self::Sent => [self::Approved, self::Returned],
            default => [],
        };
    }
}
