<?php

namespace App\Enums;

enum ChatSender: string
{
    case Visitor = 'visitor';
    case Staff = 'staff';
    case System = 'system';
    case Note = 'note';

    /** Notes are written by staff for staff only. */
    public function isVisibleToVisitor(): bool
    {
        return $this !== self::Note;
    }
}
