<x-app title="Dashboard">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($cards as [$label,$value,$icon,$url])
            <a class="panel hover:border-brand" href="{{ $url }}">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-medium">{{ $label }}</h2>
                    <span class="rounded-lg bg-indigo-50 p-2 text-brand"><i data-lucide="{{ $icon }}"></i></span>
                </div>
                <p class="mt-3 text-2xl font-semibold break-all tabular-nums">{{ $value }}</p>
            </a>
        @endforeach
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Activity</h2>
        <nav class="flex gap-1 rounded-lg border border-slate-200 bg-white p-1" aria-label="Activity period">
            @foreach([7,30,90] as $range)
                <a @class(['rounded-lg px-3 py-2 font-medium', 'bg-brand text-white'=>$days===$range])
                   href="{{ route('dashboard',['days'=>$range]) }}" @if($days===$range) aria-current="page" @endif>{{ $range }} days</a>
            @endforeach
        </nav>
    </div>
    <div class="grid gap-5 xl:grid-cols-2">
        @foreach($charts as [$title,$kind,$datasets])
            <section class="panel min-w-0">
                <h3 class="mb-4 text-base font-semibold">{{ $title }}</h3>
                @if(collect($datasets)->flatten()->contains(fn($value) => $value > 0))
                    <div class="relative h-64">
                        <canvas data-kind="{{ $kind }}" data-series="{{ json_encode($datasets) }}" role="img"
                                aria-label="{{ $title }}. Values are available in the table below."></canvas>
                    </div>
                    <details class="mt-3">
                        <summary class="cursor-pointer font-medium text-brand">View chart data</summary>
                        <div class="max-h-64 overflow-auto">
                            <table class="w-full text-left">
                                <thead><tr><th>{{ match($kind){'horizontal'=>'Product','doughnut'=>'Category',default=>'Date'} }}</th>
                                    @foreach(array_keys($datasets) as $label)<th>{{ $label }}</th>@endforeach
                                </tr></thead>
                                <tbody>
                                    @foreach(array_keys(reset($datasets)) as $key)
                                        <tr><td>{{ $key }}</td>@foreach($datasets as $values)<td>{{ $values[$key] }}</td>@endforeach</tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @else
                    <p class="py-12 text-center text-slate-500">No activity to chart.</p>
                @endif
            </section>
        @endforeach
    </div>
    <div class="grid gap-5 xl:grid-cols-2">
        <section class="panel">
            <h2 class="mb-3 text-base font-semibold">Low-stock alerts</h2>
            @forelse($alerts as $product)
                <a class="flex justify-between gap-4 border-t border-slate-200 py-3" href="{{ route('products.show',$product) }}">
                    <span class="font-medium text-brand">{{ $product->name }}</span>
                    <span class="shrink-0 text-red-700">{{ $product->stock }} left · threshold {{ $product->reorder_point }}</span>
                </a>
            @empty
                <p class="text-slate-500">No products below or at their threshold.</p>
            @endforelse
        </section>
        <section class="panel">
            <h2 class="mb-3 text-base font-semibold">Recent transactions</h2>
            @forelse($recent as $document)
                <a class="flex flex-wrap justify-between gap-2 border-t border-slate-200 py-3" href="{{ route($document->type.'s.show',$document) }}">
                    <span class="font-medium text-brand">{{ $document->reference() }}</span>
                    <span>{{ ucfirst($document->type) }} · {{ $document->document_date->format('d M') }}</span>
                    <span class="tabular-nums">₹{{ $document->total }}</span>
                </a>
            @empty
                <p class="text-slate-500">No data yet</p>
            @endforelse
        </section>
    </div>
    <section class="panel">
        <h2 class="mb-4 text-base font-semibold">Recent stock movements</h2>
        <x-movement-table :movements="$movements" />
    </section>
</x-app>
