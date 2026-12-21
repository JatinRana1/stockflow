@props(['title'])
<x-page :title="$title">
    <div x-data="{ mobile: false, collapsed: false, desktop: window.innerWidth >= 1024 }"
        @resize.window="desktop = window.innerWidth >= 1024; if (desktop) mobile = false"
        @keydown.escape.window="if (mobile) { mobile = false; $nextTick(() => $refs.toggle.focus()) }">
        <div x-cloak x-show="mobile" @click="mobile = false" class="fixed inset-0 z-20 bg-slate-900/40 lg:hidden"></div>
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-30 w-64 overflow-y-auto border-r border-slate-200 bg-white p-4"
            :class="[mobile ? 'block' : 'hidden', collapsed ? 'lg:hidden' : 'lg:block']">
            <div class="flex items-center justify-between px-2 py-1">
                <x-brand />
                <button x-ref="close" class="lg:hidden" aria-label="Close navigation" @click="mobile = false; $nextTick(() => $refs.toggle.focus())"><i data-lucide="x"></i></button>
            </div>
            <nav aria-label="Main" class="mt-8 space-y-1">
                <a class="nav-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                    <i data-lucide="layout-dashboard"></i>Dashboard
                </a>
                @foreach([
                    'Inventory' => ['Products'=>'package','Categories'=>'tags','Suppliers'=>'truck','Customers'=>'users'],
                    'Operations' => ['Purchases'=>'shopping-cart','Sales'=>'receipt','Stock Movements'=>'arrow-left-right','Reports'=>'chart-column'],
                    'Workspace' => ['Tokens'=>'settings'],
                ] as $group => $items)
                    @continue(config('app.public_demo') && $group === "Workspace")
                    <h2 class="px-3 pt-6 pb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">{{ $group }}</h2>
                    @if($group === 'Workspace')
                        @can('create', App\Models\User::class)
                            <a class="nav-link" href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                                <i data-lucide="user-cog"></i>User Management
                            </a>
                        @endcan
                    @endif
                    @foreach($items as $label => $icon)
                        @continue(in_array($label, ['Suppliers','Purchases','Reports']) && !auth()->user()->isAdmin())
                        @php
                            $resourceName = Str::slug($label);
                        @endphp
                        @if(Route::has($resourceName.'.index'))
                            <a class="nav-link" href="{{ route($resourceName.'.index') }}" @if(request()->routeIs($resourceName.'.*')) aria-current="page" @endif>
                                <i data-lucide="{{ $icon }}"></i>{{ $label === 'Tokens' ? 'API tokens' : $label }}
                            </a>
                            @continue
                        @endif
                        <span aria-disabled="true" class="nav-link text-slate-500">
                            <i data-lucide="{{ $icon }}"></i>{{ $label }}
                            <span class="ml-auto text-[10px] font-medium uppercase">Soon</span>
                        </span>
                    @endforeach
                @endforeach
            </nav>
        </aside>
        <div :class="{ 'lg:pl-64': !collapsed }" :inert="mobile">
            <header class="flex min-h-18 items-center gap-4 border-b border-slate-200 bg-white px-4 sm:px-8">
                <button aria-label="Toggle navigation" aria-controls="sidebar" class="rounded-lg p-2 hover:bg-slate-100"
                    x-ref="toggle" :aria-expanded="desktop ? !collapsed : mobile"
                    @click="if (desktop) { collapsed = !collapsed } else { mobile = true; $nextTick(() => $refs.close.focus()) }">
                    <i data-lucide="panel-left"></i>
                </button>
                <nav aria-label="Breadcrumb" class="text-slate-500">
                    <a class="hidden sm:inline" href="{{ route('dashboard') }}">Workspace</a>
                    <span class="mx-2 hidden sm:inline">/</span>
                    <span aria-current="page" class="font-medium text-slate-900">{{ $title }}</span>
                </nav>
                <div class="relative ml-auto" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false; $refs.account.focus()">
                    <button x-ref="account" @click="open = !open" :aria-expanded="open" aria-label="Account menu" class="flex items-center gap-3">
                        <span class="grid size-9 place-items-center rounded-full bg-indigo-100 font-semibold text-brand">{{ Str::upper(Str::substr(auth()->user()->name,0,1)) }}</span>
                        <span class="hidden max-w-48 truncate text-left font-medium sm:block">{{ auth()->user()->name }}
                            <span class="block text-xs text-slate-500">{{ ucfirst(auth()->user()->role) }}</span>
                        </span>
                        <i data-lucide="chevron-down"></i>
                    </button>
                    <form x-cloak x-show="open" method="post" action="{{ route('logout') }}" class="panel absolute right-0 z-10 mt-3 w-60">
                        @csrf
                        <p class="mb-3 break-all text-slate-500">{{ auth()->user()->email }}</p>
                        <button class="flex items-center gap-2 font-medium text-brand"><i data-lucide="log-out"></i>Sign out</button>
                    </form>
                </div>
            </header>
            <main class="mx-auto max-w-screen-2xl space-y-6 p-4 sm:p-8">
                @if(config('app.public_demo'))
                    <p class="rounded-lg bg-indigo-50 p-3 text-indigo-900">Read-only demo · All records are fictional.</p>
                @endif
                <x-flash />
                <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                {{ $slot }}
            </main>
        </div>
    </div>
</x-page>
