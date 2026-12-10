<?php

namespace App\Models;

// Imports: Fillable attribute, BelongsTo. (Model is already generated.)


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;


// Concept: Mass assignment (Eloquent > Mass Assignment)
// Goal: create() fills only the 7 ERD columns (no id, no created_at)
// Structure: #[Fillable(['...', ...])] above the class, same style as User.php
// Why: callers cannot set columns you didn't list

#[Fillable([ 'actor_id','subject_user_id', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values'])]
class ActivityLog extends Model
{
    // Concept: Customizing timestamps (Eloquent > Timestamps)
    // Goal: table has created_at only
    // Structure: public const UPDATED_AT = ...;
    // Why: otherwise every insert writes a missing column and fails

    public const UPDATED_AT = null;

    // Concept: Attribute casting (Eloquent > Mutators and Casting)
    // Goal: old_values and new_values read as arrays, saved as JSON
    // Structure: protected function casts(): array { return ['...' => '...', ...]; }
    // Why: MySQL returns JSON as plain strings

    protected function casts (): array {
        return [
            'old_values' => 'array',
            'new_values' => 'array'
        ];
    }

    // Concept: belongsTo with custom foreign key (Eloquent > Relationships > One to Many (Inverse))
    // Goal: $log->actor is the User who made the change
    // Structure: public function actor(): BelongsTo { return $this->belongsTo(...::class, '...'); }
    // Why: two keys point to users, so the default key guess would be wrong
    public function actor(): BelongsTo {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subject(): BelongsTo {
        return $this->belongsTo(User::class, 'subject_user_id');
    }

    // Same as actor: subject, key subject_user_id. Null when the event isn't about one user.

    // Concept: Static method, nullable types with defaults (PHP manual); create() (Eloquent > Inserting and Updating Models)
    // Goal: ActivityLog::record(...) writes one row and returns it
    // Structure: public static function record(int $..., string $..., string $..., int $..., ?int $... = ..., ?array $... = ..., ?array $... = ...): self { return self::create([...]); }
    // Why: one logging call everywhere; last three are optional (no subject, no "before" on create, no "after" on delete)

    public static function record (
        int $actorId,
        string $action,
        string $entityType,
        int $entityId,
        ?int $subjectUserId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): self {
        return self::create ([
                        'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'subject_user_id' => $subjectUserId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }



    // Concept: Model events (Eloquent > Events)
    // Goal: logs cannot be updated or deleted through the model
    // Structure: protected static function booted(): void { static::updating(function () { throw ...; }); static::deleting(function () { throw ...; }); }
    // Why: ERD rule says logs are read-only; database permissions come later
    protected static function booted(): void {
        static::updating(function () { throw new \Exception('Logs cannot be updated.'); });
        static::deleting(function () { throw new \Exception('Logs cannot be deleted.');
        });
    }
    
}