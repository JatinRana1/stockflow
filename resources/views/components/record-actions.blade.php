@props(['record','resource'])
<div class="flex items-center gap-4 font-medium text-brand">
    @unless(request()->routeIs($resource.'.show'))
        <a href="{{ route($resource.'.show',$record) }}">View</a>
    @endunless
    @can('update',$record)
        <a href="{{ route($resource.'.edit',$record) }}">Edit</a>
    @endcan
    @can('delete',$record)
        <form action="{{ route($resource.'.destroy',$record) }}" method="post" x-data="{ busy:false }"
              @submit="if (busy || !confirm('Archive this record? It will be removed from active lists.')) { $event.preventDefault() } else { busy=true }">
            @csrf
            @method('DELETE')
            <button :disabled="busy" class="text-red-700 disabled:opacity-50">Archive</button>
        </form>
    @endcan
</div>
