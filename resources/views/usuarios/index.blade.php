<x-app.layout>
    <x-app.page-header
        title="Usuários"
        subtitle="Gerenciar acesso ao sistema"
        icon="users"
    >
        <x-app.btn as="a" href="{{ route('usuarios.create') }}" icon="plus">Novo Usuário</x-app.btn>
    </x-app.page-header>

    <x-app.flash />

    @if (session('error'))
        <div class="mb-4 rounded-md border border-mv-danger-solid/50 bg-mv-danger-bg p-3 text-[14px] text-mv-danger">{{ session('error') }}</div>
    @endif

    <x-app.card class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[14px]">
                <thead>
                    <tr class="border-b border-mv-border">
                        @foreach (['Usuário', 'E-mail', 'Perfil', 'Status', 'Ações'] as $h)
                            <th class="whitespace-nowrap px-4 py-2.5 {{ $h === 'Ações' ? 'text-center' : 'text-left' }} text-[13px] uppercase tracking-wider text-mv-text-secondary">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        @php
                            $parts = explode(' ', trim($u->name));
                            $init = strtoupper(Str::substr($parts[0], 0, 1) . Str::substr($parts[1] ?? '', 0, 1));
                            $roleNames = $u->roles->pluck('name');
                        @endphp
                        <tr class="border-b border-mv-border">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-[30px] w-[30px] flex-shrink-0 items-center justify-center rounded-full text-[13px] font-bold text-white" style="background: {{ $u->is_admin ? 'var(--color-mv-accent)' : 'var(--color-mv-avatar-op)' }}">{{ $init }}</div>
                                    <span class="font-medium text-mv-text">{{ $u->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-mv-text-secondary">{{ $u->email }}</td>
                            <td class="px-4 py-3 text-mv-text-secondary">
                                @if ($u->is_admin)
                                    <span class="rounded-full bg-mv-accent-soft px-2 py-0.5 text-[12px] font-semibold text-mv-accent-hover">Administrador (acesso total)</span>
                                @endif
                                @forelse ($roleNames as $name)
                                    <span class="ml-1 rounded-full bg-mv-surface2 px-2 py-0.5 text-[12px] font-semibold text-mv-text-secondary">{{ $name }}</span>
                                @empty
                                    @if (! $u->is_admin)
                                        <span class="text-mv-text-muted">Sem perfil</span>
                                    @endif
                                @endforelse
                            </td>
                            <td class="px-4 py-3">
                                @if ($u->is_active)
                                    <span class="rounded bg-mv-success-bg px-2 py-0.5 text-[13px] font-medium text-mv-success">Ativo</span>
                                @else
                                    <span class="rounded bg-mv-danger-bg px-2 py-0.5 text-[13px] font-medium text-mv-danger">Inativo</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-app.actions-dropdown>
                                    <x-app.actions-dropdown.item href="{{ route('usuarios.edit', $u) }}" icon="edit">Editar</x-app.actions-dropdown.item>
                                    <form method="POST" action="{{ route('usuarios.destroy', $u) }}" data-confirm-title="Excluir usuário" data-confirm-name="{{ $u->name }}" data-confirm-message="O login será bloqueado imediatamente e o usuário não conseguirá mais acessar o sistema." data-confirm-accept="Excluir usuário">
                                        @csrf @method('DELETE')
                                        <x-app.actions-dropdown.item type="submit" icon="trash" variant="danger">Excluir</x-app.actions-dropdown.item>
                                    </form>
                                </x-app.actions-dropdown>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-app.card>
</x-app.layout>