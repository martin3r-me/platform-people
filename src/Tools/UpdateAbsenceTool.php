<?php

namespace Platform\People\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Tools\Concerns\HasStandardizedWriteOperations;
use Platform\People\Models\Absence;
use Platform\People\Tools\Concerns\FormatsAbsences;
use Platform\People\Tools\Concerns\ResolvesPeopleTeam;

class UpdateAbsenceTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absences.PATCH';
    }

    public function getDescription(): string
    {
        return 'PATCH /people/absences/{id} - Ändert eine Abwesenheit (Typ, Zeitraum, halbe Tage, Notiz).';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'absence_id' => ['type' => 'integer', 'description' => 'ID der Abwesenheit (ERFORDERLICH, people.absences.GET).'],
            ] + $this->absenceProperties(),
            'required' => ['absence_id'],
        ]);
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            $resolved = $this->resolveTeamAndRoot($arguments, $context);
            if ($resolved['error']) {
                return $resolved['error'];
            }
            $rootTeamId = (int) $resolved['root_team_id'];

            $absence = Absence::forTeam($rootTeamId)->find((int) ($arguments['absence_id'] ?? 0));
            if (!$absence) {
                return ToolResult::error('NOT_FOUND', 'Abwesenheit nicht gefunden.');
            }

            $check = $this->validateAbsence(
                $rootTeamId,
                $arguments['absence_type_id'] ?? $absence->absence_type_id,
                $arguments['starts_on'] ?? $absence->starts_on->toDateString(),
                $arguments['ends_on'] ?? $absence->ends_on->toDateString(),
            );
            if ($check['error']) {
                return $check['error'];
            }

            $update = [
                'absence_type_id' => (int) ($arguments['absence_type_id'] ?? $absence->absence_type_id),
                'starts_on' => $check['start'],
                'ends_on' => $check['end'],
            ];
            foreach (['half_day_start', 'half_day_end'] as $field) {
                if (array_key_exists($field, $arguments)) {
                    $update[$field] = (bool) $arguments[$field];
                }
            }
            if (array_key_exists('note', $arguments)) {
                $update['note'] = trim((string) $arguments['note']) ?: null;
            }
            $absence->update($update);
            $absence->refresh()->load(['employee', 'type']);

            return ToolResult::success($this->formatAbsence($absence) + ['message' => 'Abwesenheit aktualisiert.']);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Aktualisieren der Abwesenheit: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['people', 'absences', 'update'],
            'read_only' => false,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'write',
            'idempotent' => true,
        ];
    }
}
