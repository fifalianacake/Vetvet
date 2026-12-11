<?php

declare(strict_types=1);

namespace app\models;

class StockInsuffisantException extends \RuntimeException
{
    private array $manques;

    public function __construct(array $manques)
    {
        parent::__construct('Stock insuffisant');
        $this->manques = $manques;
    }

    public function manques(): array
    {
        return $this->manques;
    }
}
