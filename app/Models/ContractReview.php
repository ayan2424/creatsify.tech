<?php
declare(strict_types=1);
namespace App\Models;

final class ContractReview extends DocumentReview
{
    protected const REVIEWS='contract_reviews', VERSIONS='contract_versions', DOCUMENT=Contract::class;
}
