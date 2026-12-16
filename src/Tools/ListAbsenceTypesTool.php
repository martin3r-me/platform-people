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

class ListAbsenceTypesTool implements ToolContract, ToolMetadataContract
{
    use FormatsAbsences;
    use HasStandardizedWriteOperations;
    use ResolvesPeopleTeam;

    public function getName(): string
    {
        return 'people.absence_types.GET';
    }

    public function getDescription(): string
    {
        return 'GET /people/absence-types - Listet die Abwesenheitstypen des Teams (Lookup, z. B. Urlaub, Krank, Kind krank). Legt beim ersten Aufruf den Startbestand an.';
    }

    public function getSchema(): array
    {
        return $this->mergeWriteSchema([
            'properties' => [
                'team_id' => $this->teamProperty(),
                'is_active' => ['type' => 'boolean', 'description' => 'Optional: nur aktive (true) bzw. inaktive (false). Default: alle.'],
            ],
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

            AbsenceType::ensureDefaults($rootTeamId);
            $q = AbsenceType::forTeam($rootTeamId)->orderBy('sort_order')->orderBy('name');
            if (isset($arguments['is_active'])) {
                $q->where('is_active', (bool) $arguments['is_active']);
            }
            $items = $q->get()->map(fn ($t) => $this->formatType($t))->values()->toArray();

            return ToolResult::success(['data' => $items, 'team_id' => $resolved['team_id'], 'root_team_id' => $rootTeamId]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'read',
            'tags' => ['people', 'absences', 'lookup'],
            'read_only' => true,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'safe',
            'idempotent' => true,
        ];
    }
}
