@if ($errors->any())
    <div id="aviso-acceso" class="mt-6 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900" role="alert">
        <x-icon name="circle-alert" class="w-5 h-5 shrink-0 text-rose-700" />
        <div>@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    </div>
@elseif (session('success'))
    <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-energy-100 bg-energy-50 px-4 py-3 text-sm font-medium text-energy-700" role="status">
        <x-icon name="circle-check" class="w-5 h-5 shrink-0" /><p>{{ session('success') }}</p>
    </div>
@endif
