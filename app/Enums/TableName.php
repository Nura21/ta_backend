<?php

namespace App\Enums;

enum TableName: string
{
    case USERS = 'ta_acc_users';
    case REVOKED_TOKENS = 'ta_acc_revokedtokens';
    case AUTHORS = 'ta_mtr_authors';
    case PUBLISHERS = 'ta_mtr_publishers';
    case BOOKS = 'ta_cat_books';
}
