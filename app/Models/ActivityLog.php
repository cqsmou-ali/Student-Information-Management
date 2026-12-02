<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActivityLog extends Model
{
    public $timestamps = false;

<<<<<<< Updated upstream
    protected $fillable = ['user_id', 'role', 'action', 'details', 'ip_address'];
=======
    protected $fillable = ['user_id', 'role', 'action', 'details', 'ip_address', 'subject_type', 'subject_id', 'field_changes'];

    protected function casts(): array
    {
        return ['field_changes' => 'array', 'created_at' => 'datetime'];
    }

    /**
     * The log is append-only: an entry can be written, never edited or deleted through the app.
     * Returning false from these events cancels the save / delete.
     */
    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    /** The record this entry is about (for example a Student). */
    public function subject()
    {
        return $this->morphTo();
    }
>>>>>>> Stashed changes

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Write an audit entry. Logging must never break the page,
     * so any failure is sent to the Laravel log instead.
     */
    public static function record(string $action, string $details = '', ?int $userId = null, ?string $role = null): void
    {
        try {
            $user = Auth::user();
            self::create([
                'user_id'    => $userId ?? $user?->id,
                'role'       => $role ?? $user?->role,
                'action'     => $action,
                'details'    => mb_substr($details, 0, 1000),
                'ip_address' => request()->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
