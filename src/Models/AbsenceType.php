<?php

namespace Platform\People\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

/**
 * AbsenceType — Lookup der Abwesenheitstypen (Urlaub, krank, Kind krank …), je Root-Team pflegbar.
 */
class AbsenceType extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'people_absence_types';

    protected $fillable = ['uuid', 'team_id', 'name', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    /** Startbestand, wenn ein Team noch keine Typen hat (danach frei pflegbar). */
    public const DEFAULTS = ['Urlaub', 'Krank', 'Kind krank', 'Sonderurlaub', 'Sonstiges'];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                do {
                    $uuid = UuidV7::generate();
                } while (self::where('uuid', $uuid)->exists());
                $model->uuid = $uuid;
            }
        });
    }

    /** Legt den Startbestand an, solange das Team noch gar keinen Typ (auch keinen gelöschten) hatte. */
    public static function ensureDefaults(int $teamId): void
    {
        if (self::withTrashed()->where('team_id', $teamId)->exists()) {
            return;
        }
        foreach (self::DEFAULTS as $i => $name) {
            self::create(['team_id' => $teamId, 'name' => $name, 'sort_order' => ($i + 1) * 10]);
        }
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class);
    }

    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class, 'absence_type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }
}
