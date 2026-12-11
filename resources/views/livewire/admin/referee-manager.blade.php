<div class="space-y-6 p-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Bírók kezelése</h1>
            <p class="mt-1 text-sm text-zinc-500">Bírói fiókok létrehozása és kezelése. A bírók minden mérkőzést vezethetnek.</p>
        </div>
        @unless($showForm)
            <flux:button wire:click="$set('showForm', true)" variant="primary" icon="plus">Új bíró</flux:button>
        @endunless
    </div>

    @if(session('message'))
        <flux:callout variant="success">{{ session('message') }}</flux:callout>
    @endif

    {{-- Űrlap --}}
    @if($showForm)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <h2 class="mb-4 font-semibold text-zinc-900 dark:text-white">{{ $editingId ? 'Bíró szerkesztése' : 'Új bíró létrehozása' }}</h2>
            <form wire:submit="{{ $editingId ? 'updateUser' : 'createUser' }}" class="grid gap-4 md:grid-cols-3">
                <flux:input wire:model="name" label="Név" placeholder="pl. Kovács Péter" required />
                <flux:input wire:model="email" label="E-mail cím" type="email" placeholder="biro@example.com" required />
                <div>
                    <flux:input wire:model="password" label="{{ $editingId ? 'Új jelszó (üresen hagyva nem változik)' : 'Jelszó' }}" type="text" placeholder="min. 8 karakter" :required="! $editingId" />
                    <p class="mt-1 text-xs text-zinc-400">Írd át a bírónak — a belépés után megváltoztathatja.</p>
                </div>
                <div class="flex gap-2 md:col-span-3">
                    <flux:button type="submit" variant="primary">{{ $editingId ? 'Mentés' : 'Létrehozás' }}</flux:button>
                    <flux:button wire:click="cancel" variant="ghost">Mégse</flux:button>
                </div>
            </form>
        </div>
    @endif

    {{-- Lista --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-zinc-500">Név</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-zinc-500">E-mail</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-zinc-500">Létrehozva</th>
                    <th class="px-4 py-2 text-right text-xs font-medium uppercase text-zinc-500">Műveletek</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                @forelse($referees as $referee)
                    <tr>
                        <td class="px-4 py-2.5 text-sm font-medium text-zinc-900 dark:text-white">{{ $referee->name }}</td>
                        <td class="px-4 py-2.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $referee->email }}</td>
                        <td class="px-4 py-2.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $referee->created_at->format('Y. m. d.') }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <flux:button wire:click="editUser({{ $referee->id }})" size="sm" variant="ghost" icon="pencil">Szerkesztés</flux:button>
                            <flux:button wire:click="deleteUser({{ $referee->id }})" size="sm" variant="ghost" icon="trash" class="text-red-600"
                                         wire:confirm="Biztosan törlöd {{ $referee->name }} fiókját?">Törlés</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-sm text-zinc-500">Még nincs bíró. Hozz létre egyet a fenti gombbal!</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
