@if (session('success'))
    <p role="status" class="rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('success') }}</p>
@endif
@if ($errors->any())
    <ul role="alert" class="list-disc space-y-1 rounded-md bg-rose-50 py-3 pl-8 pr-3 text-sm text-rose-800">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
