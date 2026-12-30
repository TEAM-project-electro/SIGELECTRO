@if ($errors->any())
    <x-alert type="error" title="Revise estos datos">
        <ul class="list-disc list-inside space-y-0.5">@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul>
    </x-alert>
@endif
