<?php

declare(strict_types=1);

namespace TodoApp\Todos;

enum Priority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
}
