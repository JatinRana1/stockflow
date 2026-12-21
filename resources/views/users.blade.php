<x-app title="User Management">
    <div class="grid items-start gap-6 xl:grid-cols-3">
        <section class="panel min-w-0 space-y-4 xl:col-span-2">
            <form class="flex items-end gap-3" action="{{ route('users.index') }}">
                <label class="grow font-medium">Find an account
                    <input class="field" type="search" name="search" value="{{ $search }}" placeholder="Name or email">
                </label>
                <button class="rounded-lg border border-slate-200 px-4 py-2.5">Search</button>
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead><tr><th>Account</th><th>Role</th><th>Status</th><th>Access</th></tr></thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr class="border-t border-slate-200">
                                <td>{{ $user->name }}<div class="text-slate-500">{{ $user->email }}</div></td>
                                <td>{{ ucfirst($user->role) }}</td>
                                <td>{{ $user->is_active ? 'Active' : 'Inactive' }}</td>
                                <td>
                                    @can('changeStatus', $user)
                                        <form method="post" action="{{ route('users.status',$user) }}" onsubmit="return confirm('Change access for this account?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                            <button class="font-medium text-brand">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                    @else
                                        You
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No matching accounts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </section>
        <form method="post" action="{{ route('users.store') }}" class="panel space-y-4" x-data="{busy:false}" @submit="if (busy) { $event.preventDefault() } else { busy = true }" @pageshow.window="busy = false">
            @csrf
            <h2 class="text-base font-semibold">Create account</h2>
            <x-field name="name" label="Full name" />
            <x-field name="email" label="Email address" type="email" />
            <label class="block font-medium">Role
                <select name="role" class="field">
                    <option value="staff">Staff</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                </select>
            </label>
            <x-new-password />
            <button class="primary" :disabled="busy" x-text="busy ? 'Creating…' : 'Create account'">Create account</button>
        </form>
    </div>
</x-app>
