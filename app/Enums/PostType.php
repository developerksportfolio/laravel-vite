<?php

namespace App\Enums;

enum PostType: string
{
    case News = 'news';
    case Event = 'event';
    case Job = 'job';

    public function label(): string
    {
        return (string) __('enums.post_type.'.$this->value);
    }
}
