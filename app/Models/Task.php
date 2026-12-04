<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected $fillable = [
        'reference',
        'title',
        'description',
        'status',
        'priority',
        'due_date',
        'completed_at',
        'assigned_to',
        'created_by',
        'taskable_type',
        'taskable_id',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Task $task) {
            if (empty($task->reference)) {
                $task->reference = self::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        $prefix = 'TSK-'.date('Ymd');

        $lastTask = self::where('reference', 'like', $prefix.'-%')
            ->orderBy('reference', 'desc')
            ->first();

        if ($lastTask) {
            $lastNumber = intval(substr($lastTask->reference, -3));
            $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '001';
        }

        return $prefix.'-'.$newNumber;
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function taskable(): MorphTo
    {
        return $this->morphTo();
    }

    public function statusClass(): string
    {
        return match ($this->status) {
            'à faire' => 'secondary',
            'en cours' => 'primary',
            'terminée' => 'success',
            'annulée' => 'danger',
            default => 'secondary',
        };
    }

    public function priorityClass(): string
    {
        return match ($this->priority) {
            'faible' => 'info',
            'normale' => 'secondary',
            'haute' => 'warning',
            'urgente' => 'danger',
            default => 'secondary',
        };
    }

    public function isOverdue(): bool
    {
        return $this->due_date < now() && $this->status !== 'terminée' && $this->status !== 'annulée';
    }
}
