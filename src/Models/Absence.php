<?php

namespace Platform\People\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

/**
 * Absence — dokumentierte Abwesenheit eines Mitarbeiters (Zeitraum, optional halbe Randtage, Typ aus der Lookup).
 */
class Absence extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'people_absences';

    protected $fillable = [
        'uuid', 'team_id', 'employee_id', 'absence_type_id',
        'starts_on', 'ends_on', 'half_day_start', 'half_day_end', 'note',
    ];

    protected $casts = [
        'starts_on'      => 'date',
        'ends_on'        => 'date',
        'half_day_start' => 'boolean',
        'half_day_end'   => 'boolean',
    ];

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

    public function team(): BelongsTo
    {
        return $this->belongsTo(\Platform\Core\Models\Team::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AbsenceType::class, 'absence_type_id')->withTrashed();
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /** Kalendertage inkl. beider Ränder, halbe Randtage zählen 0,5 (Wochenenden/Feiertage bewusst nicht gerechnet — V2). */
    public function days(): float
    {
        $days = $this->starts_on->diffInDays($this->ends_on) + 1;
        if ($this->starts_on->isSameDay($this->ends_on)) {
            return ($this->half_day_start || $this->half_day_end) ? 0.5 : 1.0;
        }

        return $days - ($this->half_day_start ? 0.5 : 0) - ($this->half_day_end ? 0.5 : 0);
    }
}
