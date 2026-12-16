<?php

namespace Platform\People\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Tools\Concerns\HasStandardizedWriteOperations;
use Platform\People\Models\Absence;
use Platform\People\Models\Employee;
use Platform\People\Tools\Concerns\FormatsAbsences;
use Platform\People\Tools\Concerns\ResolvesPeopleTeam;

class CreateAbsenceTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absences.POST';
    }

    public function getDescription(): string
    {
        return 'POST /people/absences - Dokumentiert eine Abwesenheit (Urlaub, krank …) eines Mitarbeiters. Kein Genehmigungsworkflow, keine Krankheitsgründe (Datenschutz).';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'employee_id' => ['type' => 'integer', 'description' => 'ID des Mitarbeiters (ERFORDERLICH, people.employees.GET).'],
            ] + $this->absenceProperties(),
            'required' => ['employee_id', 'absence_type_id', 'starts_on'],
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

            $employee = Employee::forTeam($rootTeamId)->find((int) ($arguments['employee_id'] ?? 0));
            if (!$employee) {
                return ToolResult::error('NOT_FOUND', 'Mitarbeiter nicht gefunden.');
            }

            $check = $this->validateAbsence(
                $rootTeamId,
                $arguments['absence_type_id'] ?? 0,
                $arguments['starts_on'] ?? null,
                $arguments['ends_on'] ?? ($arguments['starts_on'] ?? null),
            );
            if ($check['error']) {
                return $check['error'];
            }

            $absence = Absence::create([
                'team_id' => $rootTeamId,
                'employee_id' => $employee->id,
                'absence_type_id' => (int) $arguments['absence_type_id'],
                'starts_on' => $check['start'],
                'ends_on' => $check['end'],
                'half_day_start' => (bool) ($arguments['half_day_start'] ?? false),
                'half_day_end' => (bool) ($arguments['half_day_end'] ?? false),
                'note' => trim((string) ($arguments['note'] ?? '')) ?: null,
            ])->load(['employee', 'type']);

            return ToolResult::success($this->formatAbsence($absence) + ['message' => 'Abwesenheit dokumentiert.']);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Anlegen der Abwesenheit: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'action',
            'tags' => ['people', 'absences', 'create'],
            'read_only' => false,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'write',
            'idempotent' => false,
        ];
    }
}
