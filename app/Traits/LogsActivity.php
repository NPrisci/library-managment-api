<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * @mixin Model
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        /** @var Model $this */
        static::created(function (Model $model): void {
            Log::info(
                sprintf(
                    '[%s] #%s was created',
                    class_basename($model),
                    $model->getKey()
                )
            );
        });

        static::updated(function (Model $model): void {
            Log::info(
                sprintf(
                    '[%s] #%s was updated',
                    class_basename($model),
                    $model->getKey()
                )
            );
        });

        static::deleted(function (Model $model): void {
            Log::info(
                sprintf(
                    '[%s] #%s was deleted',
                    class_basename($model),
                    $model->getKey()
                )
            );
        });
    }
}
