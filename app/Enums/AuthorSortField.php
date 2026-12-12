<?php

namespace App\Enums;

enum AuthorSortField: string
{
    case NAME = 'name';
    case BIRTH_DATE = 'birth_date';
    case CREATED_AT = 'created_at';
}
