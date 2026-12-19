<x-page :title="$title">
    <main class="grid min-h-dvh place-items-center p-5">
        <div class="w-full max-w-md space-y-7">
            <x-brand />
            <form method="post" action="{{ $action }}" class="panel space-y-5 sm:p-8">
                @csrf
                <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                <x-flash />
                {{ $slot }}
                <button class="primary">{{ $submit }}</button>
                @if(!request()->routeIs('login') && !request()->is('/'))
                    <a class="block text-center font-medium text-brand" href="{{ route('login') }}">Back to sign in</a>
                @endif
            </form>
        </div>
    </main>
</x-page>
