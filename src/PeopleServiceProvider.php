<?php

namespace Platform\People;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Livewire;
use Platform\Core\PlatformCore;
use Platform\Core\Routing\ModuleRouter;
use Platform\People\Models\Employee;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class PeopleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Config laden (Laravel Best Practice: in register())
        $this->mergeConfigFrom(__DIR__.'/../config/people.php', 'people');

        // Personen-Verzeichnis-Registry (CRM liefert den Provider) — Singleton.
        $this->app->singleton(\Platform\People\Services\ContactDirectoryRegistry::class);

        // Wirkung: Module, die Arbeit/Ziele/Meilensteine kennen, melden sich als Quelle an — Singleton.
        $this->app->singleton(\Platform\People\Services\ImpactSourceRegistry::class);

        // Gedächtnis der Agenten: organization hält die Agent-Schnittstelle, people führt das Gedächtnis
        // (guarded — nur wenn organization den Vertrag mitbringt).
        if (interface_exists(\Platform\Organization\Contracts\AgentMemoryStore::class)) {
            $this->app->singleton(\Platform\Organization\Contracts\AgentMemoryStore::class, \Platform\People\Services\AgentMemoryStore::class);
        }
        // Wirkung der Agenten: dieselbe Rechnung wie für Menschen, über die Agent-Schnittstelle lesbar.
        if (interface_exists(\Platform\Organization\Contracts\AgentImpactProvider::class)) {
            $this->app->singleton(\Platform\Organization\Contracts\AgentImpactProvider::class, \Platform\People\Services\AgentImpact::class);
        }
    }

    public function boot(): void
    {
        // Eigene Modelle über stabile Aliase morphbar machen (dimension_links / Cross-Modul).
        Relation::morphMap([
            'people_employee' => Employee::class,
            'people_job_profile' => \Platform\People\Models\JobProfile::class,
        ]);

        // Modul registrieren
        if (
            config()->has('people.routing') &&
            config()->has('people.navigation') &&
            Schema::hasTable('modules')
        ) {
            PlatformCore::registerModule([
                'key'        => 'people',
                'title'      => 'People',
                'group'      => 'admin',
                'routing'    => config('people.routing'),
                'guard'      => config('people.guard'),
                'navigation' => config('people.navigation'),
                'sidebar'    => config('people.sidebar'),
            ]);
        }

        // Routes laden
        if (PlatformCore::getModule('people')) {
            ModuleRouter::group('people', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
            });
        }

        // Migrationen laden
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Console-Commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Platform\People\Console\Commands\ImportSkillsCommand::class,
                \Platform\People\Console\Commands\ImportJobProfilesCommand::class,
                \Platform\People\Console\Commands\ImpactSnapshotCommand::class,
            ]);
        }

        // Wirkung: einmal am Tag den Score aller festhalten (Verlauf auf der Wirkungs-Karte).
        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function (\Illuminate\Console\Scheduling\Schedule $schedule) {
            $schedule->command('people:impact-snapshot')->dailyAt('05:30')->withoutOverlapping();
        });

        // Config veröffentlichen
        $this->publishes([
            __DIR__.'/../config/people.php' => config_path('people.php'),
        ], 'config');

        // Views & Livewire
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'people');
        \Illuminate\Support\Facades\Blade::anonymousComponentPath(__DIR__ . '/../resources/views/components', 'people');
        $this->registerLivewireComponents();

        // Tools registrieren (loose gekoppelt - für AI/Chat)
        $this->registerTools();

        // Org-Graph: Mitarbeiter am Personen-Knoten rendern (guarded — organization optional).
        $this->registerOrganizationIntegration();
    }

    /**
     * Registriert den EntityLinkProvider, damit Mitarbeiter am Org-Personen-Knoten rendern.
     */
    protected function registerOrganizationIntegration(): void
    {
        try {
            resolve(\Platform\Organization\Services\EntityLinkRegistry::class)
                ->register(new \Platform\People\Organization\PeopleEntityLinkProvider());
        } catch (\Throwable $e) {
            // organization-Modul nicht verfügbar — ignorieren.
        }
    }

    /**
     * Registriert People-Tools für die AI/Chat-Funktionalität.
     */
    protected function registerTools(): void
    {
        try {
            $registry = resolve(\Platform\Core\Tools\ToolRegistry::class);

            // Skill-Katalog
            $registry->register(new \Platform\People\Tools\CreateSkillTool());
            $registry->register(new \Platform\People\Tools\UpdateSkillTool());
            $registry->register(new \Platform\People\Tools\DeleteSkillTool());
            $registry->register(new \Platform\People\Tools\ListSkillsTool());

            // Mitarbeiter (Menschen + Agenten)
            $registry->register(new \Platform\People\Tools\ListEmployeesTool());
            $registry->register(new \Platform\People\Tools\AdoptAgentsTool());
            $registry->register(new \Platform\People\Tools\CreateEmployeeTool());
            $registry->register(new \Platform\People\Tools\UpdateEmployeeTool());

            // Employee-Skill-Zuordnung (Fähigkeits-Bestand)
            $registry->register(new \Platform\People\Tools\AssignEmployeeSkillTool());
            $registry->register(new \Platform\People\Tools\UpdateEmployeeSkillTool());
            $registry->register(new \Platform\People\Tools\RemoveEmployeeSkillTool());
            $registry->register(new \Platform\People\Tools\ListEmployeeSkillsTool());

            // JobProfile-Katalog
            $registry->register(new \Platform\People\Tools\CreateJobProfileTool());
            $registry->register(new \Platform\People\Tools\UpdateJobProfileTool());
            $registry->register(new \Platform\People\Tools\DeleteJobProfileTool());
            $registry->register(new \Platform\People\Tools\ListJobProfilesTool());

            // JobProfile-Rollen (weiche Org-Referenzen)
            $registry->register(new \Platform\People\Tools\ListJobProfileRolesTool());
            $registry->register(new \Platform\People\Tools\SyncJobProfileRolesTool());

            // JobProfile-Skills (People-Katalog)
            $registry->register(new \Platform\People\Tools\AssignJobProfileSkillTool());
            $registry->register(new \Platform\People\Tools\UpdateJobProfileSkillTool());
            $registry->register(new \Platform\People\Tools\RemoveJobProfileSkillTool());
            $registry->register(new \Platform\People\Tools\ListJobProfileSkillsTool());

            // Employee-JobProfile-Zuweisung
            $registry->register(new \Platform\People\Tools\CreateEmployeeJobProfileTool());
            $registry->register(new \Platform\People\Tools\UpdateEmployeeJobProfileTool());
            $registry->register(new \Platform\People\Tools\DeleteEmployeeJobProfileTool());
            $registry->register(new \Platform\People\Tools\ListEmployeeJobProfilesTool());
            $registry->register(new \Platform\People\Tools\SyncEmployeeJobProfileRolesTool());
            $registry->register(new \Platform\People\Tools\GetEmployeeJobProfileEffectiveRolesTool());

            // Entwicklungs-Karten (Reife, Erfahrung, Handlungsbedarf)
            $registry->register(new \Platform\People\Tools\GetDevelopmentTool());
            $registry->register(new \Platform\People\Tools\GetImpactTool());

            // Abwesenheiten (Lookup der Typen + Dokumentation je Mitarbeiter)
            $registry->register(new \Platform\People\Tools\ListAbsenceTypesTool());
            $registry->register(new \Platform\People\Tools\CreateAbsenceTypeTool());
            $registry->register(new \Platform\People\Tools\UpdateAbsenceTypeTool());
            $registry->register(new \Platform\People\Tools\DeleteAbsenceTypeTool());
            $registry->register(new \Platform\People\Tools\ListAbsencesTool());
            $registry->register(new \Platform\People\Tools\CreateAbsenceTool());
            $registry->register(new \Platform\People\Tools\UpdateAbsenceTool());
            $registry->register(new \Platform\People\Tools\DeleteAbsenceTool());

            // Gedächtnis der Agenten (Regeln lesen, Kuratier-Entwürfe) + alte organization-Namen als Alias
            $registry->register(new \Platform\People\Tools\ListAgentRulesTool());
            $registry->register(new \Platform\People\Tools\CreateAgentCurationDraftTool());
            $registry->register(new \Platform\People\Tools\Legacy\OrganizationAgentRulesAlias());
            $registry->register(new \Platform\People\Tools\Legacy\OrganizationAgentCurationsAlias());
        } catch (\Throwable $e) {
            // Registry nicht verfügbar (z. B. in Tests/CLI ohne Core-Tools) — ignorieren.
        }
    }

    protected function registerLivewireComponents(): void
    {
        $basePath = __DIR__ . '/Livewire';
        $baseNamespace = 'Platform\\People\\Livewire';
        $prefix = 'people';

        if (!is_dir($basePath)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $classPath = str_replace(['/', '.php'], ['\\', ''], $relativePath);
            $class = $baseNamespace . '\\' . $classPath;

            if (!class_exists($class)) {
                continue;
            }

            // Pro Segment kebaben — Str::kebab auf den ganzen Pfad macht aus "Employee/Memory" "employee/-memory".
            $segments = preg_split('#[\\\\/]#', str_replace('.php', '', $relativePath));
            $aliasPath = implode('.', array_map(fn ($s) => Str::kebab($s), $segments));
            $alias = $prefix . '.' . $aliasPath;

            Livewire::component($alias, $class);
        }
    }
}
