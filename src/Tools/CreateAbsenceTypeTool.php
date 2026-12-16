<?php

namespace Platform\People\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Core\Tools\Concerns\HasStandardizedWriteOperations;
use Platform\People\Models\AbsenceType;
use Platform\People\Tools\Concerns\FormatsAbsences;
use Platform\People\Tools\Concerns\ResolvesPeopleTeam;

class CreateAbsenceTypeTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absence_types.POST';
    }

    public function getDescription(): string
    {
        return 'POST /people/absence-types - Legt einen Abwesenheitstyp an (z. B. Elternzeit).';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'name' => ['type' => 'string', 'description' => 'Name des Typs (ERFORDERLICH).'],
                'sort_order' => ['type' => 'integer', 'description' => 'Optional: Sortierung.'],
                'is_active' => ['type' => 'boolean', 'description' => 'Optional. Default: true.'],
            ],
            'required' => ['name'],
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

            $name = trim((string) ($arguments['name'] ?? ''));
            if ($name === '') {
                return ToolResult::error('VALIDATION_ERROR', 'name ist erforderlich.');
            }
            AbsenceType::ensureDefaults($rootTeamId);
            if (AbsenceType::forTeam($rootTeamId)->where('name', $name)->exists()) {
                return ToolResult::error('VALIDATION_ERROR', "Abwesenheitstyp '{$name}' existiert bereits.");
            }

            $type = AbsenceType::create([
                'team_id' => $rootTeamId,
                'name' => $name,
                'sort_order' => (int) ($arguments['sort_order'] ?? (AbsenceType::forTeam($rootTeamId)->max('sort_order') + 10)),
                'is_active' => (bool) ($arguments['is_active'] ?? true),
            ]);

            return ToolResult::success($this->formatType($type) + ['message' => 'Abwesenheitstyp erstellt.']);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Erstellen des Abwesenheitstyps: ' . $e->getMessage());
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
