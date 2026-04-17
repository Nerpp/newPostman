<?php

namespace App\Dto\Api;

use Symfony\Component\Validator\Constraints as Assert;

class ExecuteApiRequestRequest
{
    #[Assert\Positive]
    public ?int $environmentId = null;
}
