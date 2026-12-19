@if(session('status'))
    <p role="status" class="rounded-lg bg-emerald-50 p-3 text-emerald-800">{{ session('status') }}</p>
@endif
@if($errors->any())
    <ul role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
