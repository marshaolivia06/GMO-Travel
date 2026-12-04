<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

final class MissingRecord
{
    /**
     * @param  ModelNotFoundException<Model>  $exception
     */
    public static function sentence(ModelNotFoundException $exception): string
    {
        $name = Str::lower(Str::headline(class_basename($exception->getModel())));

        return "This {$name} does not exist or was removed.";
    }
}
