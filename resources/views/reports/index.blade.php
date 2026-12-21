<x-app title="Reports">
    <nav class="flex flex-wrap gap-2" aria-label="Reports">
        @foreach($tabs as $slug=>$label)
            <a @class(['nav-link', 'bg-white'=>$slug!==$report]) @if($slug===$report) aria-current="page" @endif href="{{ route('reports.index',$slug) }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach($summary as $label=>$total)
            <section class="panel"><h2 class="text-slate-500">{{ $label }}</h2><p class="mt-2 text-xl font-semibold tabular-nums">{{ $total }}</p></section>
        @endforeach
    </div>
    <section class="panel space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-base font-semibold">{{ $tabs[$report] }}</h2>
            <a class="primary w-auto" href="{{ route('reports.export',['report'=>$report]+request()->except('page')) }}">Export CSV</a>
        </div>
        @if(in_array($report,['sales','purchases']))
            <p class="text-slate-500">Totals include only the lines that match your filters.</p>
        @endif
        <form class="flex flex-wrap items-end gap-3" action="{{ route('reports.index',$report) }}">
            <label class="grow font-medium">Search<input type="search" name="search" class="field" value="{{ request('search') }}"></label>
            @unless(isset($options['stock_status']))
                @foreach(['from'=>'From','to'=>'Through'] as $key=>$label)
                    <x-field :label="$label" :name="$key" :required="false" type="date" :value="request($key)" />
                @endforeach
            @endunless
            @foreach($options as $field=>$items)
                <label class="font-medium">{{ Str::headline(Str::before($field,'_id')) }}
                    <select class="field max-w-48" name="{{ $field }}">
                        <option value="">All</option>
                        @foreach($items as $id=>$name)
                            <option value="{{ $id }}" @selected(request($field)==$id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <button class="rounded-lg border border-slate-200 px-4 py-2.5">Apply</button>
            <a class="py-3 text-brand" href="{{ route('reports.index',$report) }}">Reset</a>
        </form>
        @if($daily && $daily->isNotEmpty())
            <details class="rounded-lg bg-slate-50 p-4" @if(request('day_page')) open @endif>
                <summary class="cursor-pointer font-semibold text-brand">Daily totals</summary>
                <div class="overflow-x-auto">
                    <table class="w-full text-left tabular-nums">
                        <thead><tr><th>Date</th><th>Documents</th><th>Units</th><th>Amount (INR)</th></tr></thead>
                        <tbody>
                            @foreach($daily as $day)
                                <tr><td>{{ $day->document_date }}</td><td>{{ $day->documents }}</td><td>{{ $day->units }}</td><td>{{ $day->amount }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $daily->links() }}
            </details>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap tabular-nums">
                <thead class="text-slate-500"><tr>@foreach($columns as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-t border-slate-200">@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($columns) }}" class="py-12 text-center text-slate-500">No matching records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
    </section>
</x-app>
