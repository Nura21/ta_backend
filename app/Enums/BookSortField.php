<?php

namespace App\Enums;

enum BookSortField: string
{
    case TITLE = 'title';
    case PUBLISHED_YEAR = 'published_year';
    case CREATED_AT = 'created_at';
}
