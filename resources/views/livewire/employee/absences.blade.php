<div>
    <x-nx-card flush>
        <div class="flex items-center justify-between px-4 pt-3 pb-1">
            <span class="text-[11px] font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Abwesenheiten</span>
            <button type="button" wire:click="openCreate" class="text-xs text-[color:var(--nx-accent)] hover:underline">+ erfassen</button>
        </div>
        <div class="px-4 pb-3 divide-y divide-[color:var(--nx-line)]">
            @forelse($absences as $a)
                <div class="flex items-center justify-between gap-3 py-2">
                    <div class="min-w-0">
                        <div class="text-sm text-[color:var(--nx-text)]">
                            <span class="font-medium">{{ $a->type?->name ?? '—' }}</span>
                            <span class="tabular-nums text-[color:var(--nx-muted)]">
                                · {{ $a->starts_on->format('d.m.Y') }}@if(! $a->starts_on->isSameDay($a->ends_on)) – {{ $a->ends_on->format('d.m.Y') }}@endif
                                · {{ rtrim(rtrim(number_format($a->days(), 1, ',', ''), '0'), ',') }} {{ $a->days() == 1 ? 'Tag' : 'Tage' }}
                            </span>
                        </div>
                        @if($a->note)<div class="text-xs text-[color:var(--nx-muted)] truncate">{{ $a->note }}</div>@endif
                    </div>
                    <div class="shrink-0 flex items-center gap-1">
                        <x-nx-button variant="ghost" size="sm" icon wire:click="openEdit({{ $a->id }})">@svg('heroicon-o-pencil', 'w-4 h-4')</x-nx-button>
                        <x-nx-button variant="ghost" size="sm" icon wire:click="delete({{ $a->id }})" wire:confirm="Abwesenheit wirklich löschen?">@svg('heroicon-o-trash', 'w-4 h-4')</x-nx-button>
                    </div>
                </div>
            @empty
                <p class="m-0 py-2 text-sm text-[color:var(--nx-muted)]">Noch keine Abwesenheiten dokumentiert.</p>
            @endforelse
        </div>
    </x-nx-card>

    <x-nx-modal size="md" wire:model="showModal">
        <x-slot name="header">{{ $editingId ? 'Abwesenheit bearbeiten' : 'Abwesenheit erfassen' }}</x-slot>
        <div class="space-y-4">
            <x-nx-input-select name="form.absence_type_id" label="Typ" wire:model="form.absence_type_id" nullable nullLabel="— wählen —" :options="$types" size="sm" />
            <div class="grid grid-cols-2 gap-4">
                <x-nx-input-date name="form.starts_on" label="Von" wire:model="form.starts_on" size="sm" />
                <x-nx-input-date name="form.ends_on" label="Bis (leer = ein Tag)" wire:model="form.ends_on" size="sm" />
            </div>
            <div class="flex flex-wrap gap-4">
                <x-nx-input-checkbox name="abs_half_start" label="Erster Tag halb" wire:model="form.half_day_start" />
                <x-nx-input-checkbox name="abs_half_end" label="Letzter Tag halb" wire:model="form.half_day_end" />
            </div>
            <x-nx-input-textarea name="form.note" label="Notiz" wire:model="form.note" :rows="2" placeholder="Optional — keine Krankheitsgründe" size="sm" />
        </div>
        <x-slot name="footer">
            <x-nx-button variant="ghost" size="sm" wire:click="$set('showModal', false)">Abbrechen</x-nx-button>
            <x-nx-button variant="primary" size="sm" wire:click="save">@svg('heroicon-o-check', 'w-4 h-4') <span>{{ $editingId ? 'Speichern' : 'Erfassen' }}</span></x-nx-button>
        </x-slot>
    </x-nx-modal>
</div>
