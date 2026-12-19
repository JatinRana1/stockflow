<x-app :title="($record->exists ? 'Edit ' : 'Create ').Str::singular($resource)">
    <form method="post" class="panel max-w-2xl space-y-5" x-data="{ busy:false }"
          @submit="if (busy) { $event.preventDefault() } else { busy=true }" @pageshow.window="busy=false"
          action="{{ $record->exists ? route($resource.'.update',$record) : route($resource.'.store') }}">
        @csrf
        @if($record->exists)
            @method('PUT')
        @endif
        <p class="text-slate-500">Fields marked * are required.</p>
        <x-field name="name" label="Name *" :value="$record->name" />
        @if($resource==='products')
            <x-field name="sku" label="SKU * (permanent)" :value="$record->sku" :readonly="$record->exists" maxlength="64" />
            <label class="block font-medium">Category *
                <select name="category_id" required class="field">
                    <option value="">Choose an active category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id',$record->category_id)==$category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            @if($categories->isEmpty())
                <a class="block text-brand" href="{{ route('categories.create') }}">Create a category first</a>
            @endif
            <label class="block font-medium">Description
                <textarea name="description" class="field" maxlength="5000">{{ is_string(old('description',$record->description)) ? old('description',$record->description) : '' }}</textarea>
            </label>
            <x-field name="sale_price" type="number" min="0.01" step="0.01" label="Selling price (INR) *" :value="$record->sale_price" />
            <x-field name="reorder_point" type="number" min="0" label="Low-stock threshold *" :value="$record->reorder_point ?? 0" />
            <p class="text-slate-500">Available stock is managed through inventory transactions.</p>
        @endif
        @if(in_array($resource,['suppliers','customers']))
            <x-field name="email" label="Email" type="email" :required="false" :value="$record->email" />
            <x-field name="phone" label="Phone" type="tel" maxlength="32" :required="false" :value="$record->phone" />
        @endif
        <div class="flex items-center gap-5">
            <button class="primary w-auto disabled:opacity-50" :disabled="busy" x-text="busy ? 'Saving…' : 'Save'">Save</button>
            <a href="{{ route($resource.'.index') }}" class="font-medium text-brand">Cancel</a>
        </div>
    </form>
</x-app>
