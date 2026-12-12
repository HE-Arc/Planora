<?php

namespace App\Enums;

enum EventStatus: string
{
    case OPEN = 'open';
    case COMPLETED = 'completed';
    case FINISHED = 'finished';
}