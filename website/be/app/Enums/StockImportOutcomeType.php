<?php

namespace App\Enums;

enum StockImportOutcomeType: string
{
    case APPLIED = 'APPLIED';
    case NOT_NEWER = 'NOT_NEWER';
    case FAILED = 'FAILED';
}
