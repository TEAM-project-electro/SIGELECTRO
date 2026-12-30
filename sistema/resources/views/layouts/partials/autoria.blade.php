{{-- Autoría, escuela y fecha de la última actualización. Los datos están en config/autoria.php --}}
<p><span class="font-semibold">Autores:</span> {{ implode(', ', config('autoria.autores')) }}</p>
<p>{{ config('autoria.universidad') }}, {{ config('autoria.escuela') }}</p>
<p>Última actualización: <time datetime="{{ config('autoria.actualizado') }}">{{ \Illuminate\Support\Carbon::parse(config('autoria.actualizado'))->format('d/m/Y') }}</time></p>
