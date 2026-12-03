@if(session('success'))<p role="status" class="mb-4 rounded-xl bg-emerald-50 p-3">{{ session('success') }}</p>@endif
@if($errors->any())<p role="alert" class="mb-4 rounded-xl bg-rose-50 p-3 text-rose-800">{{ $errors->first() }}</p>@endif
<nav aria-label="Estado" class="my-4 flex flex-wrap gap-2">
    @foreach($tabs as $key=>$label)
        <a href="{{ request()->fullUrlWithQuery(['status'=>$key,'page'=>1]) }}" class="rounded-lg border px-4 py-2 text-sm font-bold {{ $key===$status?'bg-emerald-900 text-white':'bg-white' }}">{{ $label }}</a>
    @endforeach
</nav>
