<?php

namespace Platform\People\Tools\Concerns;

use Platform\People\Models\Absence;
use Platform\People\Models\AbsenceType;

trait FormatsAbsences
{
    protected function teamProperty(): array
    {
        return ['type' => 'integer', 'description' => 'Optional: Team-ID (wird auf Root/Elterteam aufgelöst). Default: Team aus Kontext.'];
    }

    protected function formatType(AbsenceType $t): array
    {
        return ['id' => $t->id, 'uuid' => $t->uuid, 'name' => $t->name, 'is_active' => (bool) $t->is_active, 'sort_order' => (int) $t->sort_order];
    }

    protected function formatAbsence(Absence $a): array
    {
        return [
            'id' => $a->id,
            'uuid' => $a->uuid,
            'employee_id' => $a->employee_id,
            'employee' => $a->employee?->display_name,
            'absence_type_id' => $a->absence_type_id,
            'type' => $a->type?->name,
            'starts_on' => $a->starts_on->toDateString(),
            'ends_on' => $a->ends_on->toDateString(),
            'half_day_start' => (bool) $a->half_day_start,
            'half_day_end' => (bool) $a->half_day_end,
            'days' => $a->days(),
            'note' => $a->note,
        ];
    }

    /** Eigenschaften, die POST und PATCH teilen. */
    protected function absenceProperties(): array
    {
        return [
            'absence_type_id' => ['type' => 'integer', 'description' => 'ID des Abwesenheitstyps (people.absence_types.GET).'],
            'starts_on' => ['type' => 'string', 'description' => 'Beginn (YYYY-MM-DD).'],
            'ends_on' => ['type' => 'string', 'description' => 'Ende inklusive (YYYY-MM-DD). Default bei POST: starts_on.'],
            'half_day_start' => ['type' => 'boolean', 'description' => 'Erster Tag nur halb.'],
            'half_day_end' => ['type' => 'boolean', 'description' => 'Letzter Tag nur halb.'],
            'note' => ['type' => 'string', 'description' => 'Optional: Notiz. KEINE Krankheitsgründe (Datenschutz).'],
        ];
    }

    /**
     * Prüft Typ + Zeitraum.
     *
     * @return array{error:?\Platform\Core\Contracts\ToolResult, start:?\Carbon\Carbon, end:?\Carbon\Carbon}
     */
    protected function validateAbsence(int $rootTeamId, $typeId, $startsOn, $endsOn): array
    {
        $fail = fn (string $msg) => ['error' => \Platform\Core\Contracts\ToolResult::error('VALIDATION_ERROR', $msg), 'start' => null, 'end' => null];

        if (!AbsenceType::forTeam($rootTeamId)->where('id', (int) $typeId)->exists()) {
            return $fail('absence_type_id unbekannt. Nutze people.absence_types.GET.');
        }
        try {
            $start = \Carbon\Carbon::parse((string) $startsOn)->startOfDay();
            $end = \Carbon\Carbon::parse((string) $endsOn)->startOfDay();
        } catch (\Throwable $e) {
            return $fail('starts_on/ends_on müssen Datumswerte (YYYY-MM-DD) sein.');
        }
        if ($end->lt($start)) {
            return $fail('ends_on darf nicht vor starts_on liegen.');
        }

        return ['error' => null, 'start' => $start, 'end' => $end];
    }
}
