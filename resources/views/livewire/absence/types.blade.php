<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="" />
    </x-slot>

    <x-slot name="actionbar">
        <x-people::actionbar :crumbs="[['label' => 'Abwesenheitstypen']]">
            <x-slot:filters>
                <p class="text-xs text-[color:var(--nx-muted)]">Typen für die Abwesenheiten der Mitarbeiter (z. B. Urlaub, krank, Kind krank). Inaktive Typen bleiben in alten Einträgen sichtbar.</p>
            </x-slot:filters>
        </x-people::actionbar>
    </x-slot>

    <x-people::body>
        <x-nx-card flush>
            <x-nx-table>
                <x-nx-table-header>
                    <x-nx-table-header-cell>Name</x-nx-table-header-cell>
                    <x-nx-table-header-cell align="center">Reihenfolge</x-nx-table-header-cell>
                    <x-nx-table-header-cell align="center">Einträge</x-nx-table-header-cell>
                    <x-nx-table-header-cell align="center">Status</x-nx-table-header-cell>
                    <x-nx-table-header-cell align="right">Aktionen</x-nx-table-header-cell>
                </x-nx-table-header>
                <x-nx-table-body>
                    @foreach($types as $type)
                        <x-nx-table-row class="{{ !$type->is_active ? 'opacity-50' : '' }}">
                            <x-nx-table-cell><span class="font-medium text-[color:var(--nx-text)]">{{ $type->name }}</span></x-nx-table-cell>
                            <x-nx-table-cell align="center">{{ $type->sort_order }}</x-nx-table-cell>
                            <x-nx-table-cell align="center">{{ $type->absences_count }}</x-nx-table-cell>
                            <x-nx-table-cell align="center">
                                <x-nx-badge variant="{{ $type->is_active ? 'success' : 'neutral' }}">{{ $type->is_active ? 'Aktiv' : 'Inaktiv' }}</x-nx-badge>
                            </x-nx-table-cell>
                            <x-nx-table-cell align="right">
                                <div class="flex items-center justify-end gap-1">
                                    <x-nx-button variant="ghost" size="sm" icon wire:click="openEdit({{ $type->id }})">@svg('heroicon-o-pencil', 'w-4 h-4')</x-nx-button>
                                    <x-nx-button variant="ghost" size="sm" icon wire:click="delete({{ $type->id }})" wire:confirm="Typ wirklich löschen?">@svg('heroicon-o-trash', 'w-4 h-4')</x-nx-button>
                                </div>
                            </x-nx-table-cell>
                        </x-nx-table-row>
                    @endforeach
                </x-nx-table-body>
            </x-nx-table>
        </x-nx-card>
        <div class="mt-3">
            <x-nx-button variant="primary" size="sm" wire:click="openCreate">@svg('heroicon-o-plus', 'w-4 h-4') Neuer Typ</x-nx-button>
        </div>

        <x-nx-modal size="md" wire:model="showModal">
            <x-slot name="header">{{ $editingId ? 'Typ bearbeiten' : 'Neuer Abwesenheitstyp' }}</x-slot>
            <div class="space-y-4">
                <x-nx-input-text name="form.name" label="Name" wire:model="form.name" placeholder="z. B. Elternzeit" size="sm" />
                <x-nx-input-number name="form.sort_order" label="Reihenfolge" wire:model="form.sort_order" :min="0" placeholder="leer = ans Ende" size="sm" />
                <x-nx-input-checkbox name="abstype_active" label="Aktiv" wire:model="form.is_active" />
            </div>
            <x-slot name="footer">
                <x-nx-button variant="ghost" size="sm" wire:click="$set('showModal', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" size="sm" wire:click="save">@svg('heroicon-o-check', 'w-4 h-4') <span>{{ $editingId ? 'Speichern' : 'Erstellen' }}</span></x-nx-button>
            </x-slot>
        </x-nx-modal>
    </x-people::body>
</x-ui-page>
