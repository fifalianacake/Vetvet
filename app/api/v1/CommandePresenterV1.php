<?php

namespace app\api\v1;

class CommandePresenterV1
{
    public static function presenter(array $c): array
    {
        unset($c['user_id']);
        return $c;
    }
}
