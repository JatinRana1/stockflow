<x-app :title="ucfirst($resource)">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <p class="text-slate-500">{{ $resource === 'sales' ? 'Review sales to customers and walk-ins.' : 'Review posted receipts and goods received from suppliers.' }}</p>
        @unless(config('app.public_demo'))
            <a class="primary w-auto" href="{{ route($resource.'.create') }}">Create {{ Str::singular($resource) }}</a>
        @endunless
    </div>
    <section class="panel space-y-5">
        <form class="flex flex-wrap items-end gap-3" action="{{ route($resource.'.index') }}">
            <label class="grow font-medium">Reference
                <input class="field" name="search" type="search" placeholder="INV-00000001" value="{{ request('search') }}">
            </label>
            <label class="font-medium">{{ ucfirst($party) }}
                <select class="field max-w-56" name="{{ $party }}_id">
                    <option value="">All {{ $party }}s</option>
                    @foreach($contacts as $contact)
                        <option value="{{ $contact->id }}" @selected(request($party.'_id')==$contact->id)>{{ $contact->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="font-medium">From<input type="date" class="field" name="from" value="{{ request('from') }}"></label>
            <label class="font-medium">Through<input type="date" class="field" name="to" value="{{ request('to') }}"></label>
            <button class="rounded-lg border border-slate-200 px-4 py-2.5 font-medium">Apply</button>
            <a class="py-3 text-brand" href="{{ route($resource.'.index') }}">Clear</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="text-slate-500"><tr><th>Reference</th><th>{{ ucfirst(Str::singular($resource)) }} date</th><th>{{ ucfirst($party) }}</th><th>Status</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @forelse($documents as $document)
                        <tr class="border-t border-slate-200">
                            <td><a class="font-semibold whitespace-nowrap text-brand" href="{{ route($resource.'.show',$document) }}">{{ $document->reference() }}</a></td>
                            <td class="whitespace-nowrap">{{ $document->document_date->format('d M Y') }}</td>
                            <td>{{ $document->{$party}?->name ?? 'Walk-in' }}</td>
                            <td><span class="rounded-full bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800">Posted</span></td>
                            <td class="text-right tabular-nums">₹{{ $document->total }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12 text-center text-slate-500">No {{ $resource }} found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $documents->links() }}
    </section>
</x-app>
