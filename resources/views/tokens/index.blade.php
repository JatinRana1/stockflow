<x-app title="API tokens">
    @if($secret)
        <section class="panel space-y-2" role="status">
            <h2 class="text-base font-semibold">Copy this token now</h2>
            <p>Store it in a secret manager. You cannot retrieve it later.</p>
            <code class="block select-all break-all rounded-lg bg-slate-50 p-3">{{ $secret }}</code>
        </section>
    @endif
    <div class="grid items-start gap-6 xl:grid-cols-3">
        <form class="panel space-y-4" method="post" action="{{ route('tokens.store') }}"
              x-data="{ busy: false }" @submit="if (busy) { $event.preventDefault() } else { busy = true }" @pageshow.window="busy = false">
            @csrf
            <h2 class="text-base font-semibold">New read-only token</h2>
            <p class="text-slate-500">Expires in 30 days. Grant only the access this integration needs.</p>
            <x-field name="name" label="Integration name" maxlength="80" />
            <fieldset class="space-y-2">
                <legend class="font-medium">Permissions</legend>
                @foreach($abilities as $ability)
                    <label class="block"><input class="mr-2 accent-brand" type="checkbox" name="abilities[]" value="{{ $ability }}"
                        @checked(in_array($ability, (array) old('abilities', []), true))>{{ $ability }}</label>
                @endforeach
            </fieldset>
            <x-field name="password" type="password" label="Current password" autocomplete="current-password" />
            <button class="primary" :disabled="busy" x-text="busy ? 'Creating…' : 'Create token'">Create token</button>
        </form>
        <section class="panel space-y-4 xl:col-span-2">
            <h2 class="text-base font-semibold">Your tokens</h2>
            @forelse($tokens as $token)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                    <div class="break-all"><h3 class="font-medium">{{ $token->name }}</h3>
                        <p class="text-slate-500">{{ implode(', ', $token->abilities) }}</p>
                        <p>Expires {{ $token->expires_at?->toDateString() }}</p>
                    </div>
                    <form method="post" action="{{ route('tokens.destroy',$token) }}" onsubmit="return confirm('Revoke this token immediately?')">
                        @csrf
                        @method('DELETE')
                        <button class="font-medium text-red-700">Revoke</button>
                    </form>
                </div>
            @empty
                <p>No tokens issued.</p>
            @endforelse
            {{ $tokens->links() }}
        </section>
    </div>
</x-app>
