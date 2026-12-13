<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreStatus extends Model
{
    protected $fillable = ['status', 'updated_by'];

    public function updater() { return $this->belongsTo(User::class, 'updated_by'); }

    /** The newest row is the current status. With no rows yet the store counts as Open. */
    public static function current(): string
    {
        return static::latest('id')->value('status') ?? 'Open';
    }

    public static function isOpen(): bool
    {
        return static::current() === 'Open';
    }

    public static function set(string $status, ?User $by = null): self
    {
        return static::create(['status' => $status, 'updated_by' => $by?->id]);
    }
}
