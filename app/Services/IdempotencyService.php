<?php

namespace App\Services;

use App\Models\IdempotencyKey;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IdempotencyService
{
    /**
     * Executes a critical state-changing operation idempotently inside a MySQL transaction.
     *
     * Guarantees:
     * - Duplicate retries with the same (user_id, scope, key) and identical payload return the
     *   original persisted resource without re-executing side effects.
     * - Reusing a key with a different payload throws a validation conflict error.
     * - If the operation throws, the transaction rolls back and the key is not marked completed.
     *
     * @template T of Model
     *
     * @param  array<string, mixed>  $payload
     * @param  Closure(): T  $operation
     * @param  class-string<T>  $resourceClass
     * @return array{model: T, replayed: bool}
     */
    public function execute(
        User $user,
        ?string $key,
        string $scope,
        array $payload,
        string $resourceClass,
        Closure $operation
    ): array {
        $trimmedKey = $key !== null ? trim($key) : '';

        if ($trimmedKey === '') {
            $model = DB::transaction($operation);

            return ['model' => $model, 'replayed' => false];
        }

        $requestHash = $this->hashPayload($payload);
        $ttlHours = (int) config('wego.idempotency.ttl_hours', 24);

        return DB::transaction(function () use ($user, $trimmedKey, $scope, $requestHash, $ttlHours, $resourceClass, $operation): array {
            $existing = IdempotencyKey::query()
                ->where('user_id', $user->id)
                ->where('scope', $scope)
                ->where('key', $trimmedKey)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $this->resolveExisting($existing, $requestHash, $resourceClass);
            }

            try {
                $record = IdempotencyKey::query()->create([
                    'user_id' => $user->id,
                    'key' => $trimmedKey,
                    'scope' => $scope,
                    'request_hash' => $requestHash,
                    'expires_at' => now()->addHours($ttlHours),
                ]);
            } catch (QueryException $e) {
                // Concurrent request inserted the exact same unique (user_id, scope, key)
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $existing = IdempotencyKey::query()
                        ->where('user_id', $user->id)
                        ->where('scope', $scope)
                        ->where('key', $trimmedKey)
                        ->lockForUpdate()
                        ->firstOrFail();

                    return $this->resolveExisting($existing, $requestHash, $resourceClass);
                }

                throw $e;
            }

            /** @var Model $model */
            $model = $operation();

            $record->update([
                'response_status' => 200,
                'resource_type' => $resourceClass,
                'resource_id' => $model->getKey(),
                'response_body' => [
                    'id' => $model->getKey(),
                    'status' => $model->getAttribute('status') instanceof \BackedEnum
                        ? $model->getAttribute('status')->value
                        : $model->getAttribute('status'),
                ],
                'completed_at' => now(),
            ]);

            return ['model' => $model, 'replayed' => false];
        });
    }

    /**
     * @template T of Model
     *
     * @param  class-string<T>  $resourceClass
     * @return array{model: T, replayed: bool}
     */
    private function resolveExisting(IdempotencyKey $existing, string $requestHash, string $resourceClass): array
    {
        if (! hash_equals($existing->request_hash, $requestHash)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'A chave de idempotência já foi utilizada com parâmetros diferentes.',
            ]);
        }

        if ($existing->resource_id !== null) {
            /** @var T|null $model */
            $model = $resourceClass::query()->find($existing->resource_id);
            if ($model !== null) {
                return ['model' => $model, 'replayed' => true];
            }
        }

        throw ValidationException::withMessages([
            'idempotency_key' => 'Operação já processada anteriormente, mas o recurso não está mais disponível.',
        ]);
    }

    /**
     * Produces a deterministic SHA-256 hash of a normalized payload.
     *
     * @param  array<string, mixed>  $payload
     */
    private function hashPayload(array $payload): string
    {
        $normalized = $this->normalizeArray($payload);

        return hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function normalizeArray(array $data): array
    {
        if (array_is_list($data)) {
            return array_map(fn ($value) => is_array($value) ? $this->normalizeArray($value) : $value, $data);
        }

        ksort($data);

        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = $this->normalizeArray($v);
            }
        }

        return $data;
    }
}
