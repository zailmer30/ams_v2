<?php

namespace App\Services\Lookups;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Creates, updates, and retires lookup rows.
 *
 * A row that is still referenced is marked inactive and kept. A row nothing
 * references is soft-deleted. Hard deletes are not used.
 */
class LookupWriter
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $keys
     */
    public function create(Model $model, string $action, array $attributes, array $keys): Model
    {
        return DB::transaction(function () use ($model, $action, $attributes, $keys): Model {
            $model->fill($attributes);
            $model->setAttribute('is_active', true);
            $model->save();

            $this->audit->log($action, $model, null, $this->snapshot($model, $keys));

            return $model;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $keys
     */
    public function update(Model $model, string $action, array $attributes, array $keys): Model
    {
        return DB::transaction(function () use ($model, $action, $attributes, $keys): Model {
            $before = $this->snapshot($model, $keys);
            $model->fill($attributes);
            $model->save();
            $after = $this->snapshot($model, $keys);

            if ($before !== $after) {
                $this->audit->log($action, $model, $before, $after);
            }

            return $model;
        });
    }

    /**
     * @param  list<string>  $keys
     * @return 'deactivated'|'removed'
     */
    public function deactivate(Model $model, string $action, bool $inUse, array $keys): string
    {
        return DB::transaction(function () use ($model, $action, $inUse, $keys): string {
            $before = $this->snapshot($model, $keys);
            $model->setAttribute('is_active', false);
            $model->save();

            $removed = false;

            if (! $inUse) {
                if (! in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                    throw new LogicException('Lookup rows must use soft deletes.');
                }

                $model->delete();
                $removed = true;
            }

            $after = $this->snapshot($model, $keys);
            $after['removed'] = $removed;

            if ($before !== $this->snapshot($model, $keys) || $removed) {
                $this->audit->log($action, $model, $before, $after);
            }

            return $removed ? 'removed' : 'deactivated';
        });
    }

    /**
     * @param  list<string>  $keys
     */
    public function reactivate(Model $model, string $action, array $keys): Model
    {
        return DB::transaction(function () use ($model, $action, $keys): Model {
            if ($model->getAttribute('is_active') === true) {
                return $model;
            }

            $before = $this->snapshot($model, $keys);
            $model->setAttribute('is_active', true);
            $model->save();
            $this->audit->log($action, $model, $before, $this->snapshot($model, $keys));

            return $model;
        });
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function snapshot(Model $model, array $keys): array
    {
        $data = [];

        foreach ($keys as $key) {
            $data[$key] = $model->getAttribute($key);
        }

        $data['is_active'] = (bool) $model->getAttribute('is_active');

        return $data;
    }
}
