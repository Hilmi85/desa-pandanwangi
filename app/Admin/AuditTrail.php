<?php

namespace App\Admin;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditTrail
{
    public function record(string $action, Model|string $entity, ?string $description = null, ?array $old = null, ?array $new = null): void
    {
        $model = $entity instanceof Model ? $entity : null;
        $class = $model?->getMorphClass() ?? $entity;
        $request = app(Request::class);

        AuditLog::query()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity_type' => class_basename($class),
            'entity_id' => $model?->getKey(),
            'description' => $description,
            'old_values' => $this->safeValues($old),
            'new_values' => $this->safeValues($new),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
        ]);
    }

    private function safeValues(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        return $this->withoutSensitiveValues($values);
    }

    /**
     * @param  array<string|int, mixed>  $values
     * @return array<string|int, mixed>
     */
    private function withoutSensitiveValues(array $values): array
    {
        $safeValues = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match('/password|passphrase|token|secret|two[_-]?factor|totp|recovery[_-]?codes?|api[_-]?key|credential|otp|(^|[_-])2fa([_-]|$)/i', $key) === 1) {
                continue;
            }

            $safeValues[$key] = is_array($value) ? $this->withoutSensitiveValues($value) : $value;
        }

        return $safeValues;
    }
}
