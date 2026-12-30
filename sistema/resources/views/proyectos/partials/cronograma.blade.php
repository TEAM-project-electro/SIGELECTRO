{{-- Línea de tiempo de los hitos: rombo = fecha prevista, círculo = cierre, línea = atraso. Recibe $hitos y $corte (Y-m-d o null). --}}
@php
    $hoy = now()->startOfDay();
    $fechaCorte = $corte ? \Illuminate\Support\Carbon::parse($corte) : null;
    $fechas = $hitos->flatMap(fn ($h) => [$h->fecha_prevista, $h->fecha_cierre])->push($fechaCorte)->filter();
    $desde = $fechas->min()->copy()->startOfQuarter();
    $hasta = $fechas->max()->copy()->addMonths(3)->endOfQuarter()->startOfDay();
    $dias = max(1, $desde->diffInDays($hasta));
    $pos = fn ($f) => round(min(100, max(0, $desde->diffInDays($f, false) / $dias * 100)), 2);
    $meses = $desde->diffInMonths($hasta);
    $paso = $meses <= 27 ? 3 : ($meses <= 54 ? 6 : 12);
    $abreviados = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'set', 'oct', 'nov', 'dic'];
    $marcas = [];
    for ($m = $desde->copy(); $m < $hasta; $m->addMonths($paso)) {
        $marcas[] = [$pos($m), $abreviados[$m->month].($m->month === 1 || $marcas === [] ? ' '.$m->format('y') : '')];
    }
    $referencia = $fechaCorte ?? ($hoy <= $hasta && $hoy >= $desde ? $hoy : null);
@endphp
<div class="overflow-x-auto">
    <div class="min-w-[600px] sm:min-w-[720px] pt-1 pb-2">
        <div class="grid grid-cols-[9rem_1fr] sm:grid-cols-[15rem_1fr] gap-x-4">
            <span></span>
            <div class="relative h-6 text-xs text-slate-600">
                @foreach($marcas as [$x, $rotulo])<span class="absolute top-0 pl-1" style="left: {{ $x }}%">{{ $rotulo }}</span>@endforeach
            </div>
        </div>
        <ul class="relative">
            @foreach($hitos as $h)
                @php
                    $previsto = $pos($h->fecha_prevista);
                    $cierre = $h->fecha_cierre;
                    $tarde = $cierre ? (int) $h->fecha_prevista->diffInDays($cierre, false) : 0;
                    $vencido = !$cierre && $h->fecha_prevista < $hoy;
                    [$texto, $fin, $clase] = match (true) {
                        $vencido => ['Vencido hace '.number_format((int) $h->fecha_prevista->diffInDays($hoy)).' días', 100, 'text-rose-700'],
                        !$cierre => ['Pendiente', $previsto, 'text-slate-700'],
                        $tarde > 0 => [$tarde.($tarde === 1 ? ' día tarde' : ' días tarde'), $pos($cierre), 'text-slate-900'],
                        default => [$tarde < 0 ? abs($tarde).' días antes' : 'A tiempo', $pos($cierre), 'text-slate-900'],
                    };
                    // El rótulo va a la derecha de la última marca, o a la izquierda si no cabe.
                    $izquierda = $vencido ? $previsto > 25 : $fin > 78;
                    $ancla = $izquierda ? min($previsto, $fin) : $fin;
                @endphp
                <li class="grid grid-cols-[9rem_1fr] sm:grid-cols-[15rem_1fr] gap-x-4 items-center">
                    <span class="py-3 text-sm font-medium text-slate-900 leading-snug">{{ $h->descripcion }}@unless($h->en_linea_base)<span class="block text-xs font-normal text-slate-600">Fuera de línea base</span>@endunless</span>
                    <span class="relative self-stretch min-h-[3rem]"
                          title="Previsto: {{ $h->fecha_prevista->format('d/m/Y') }}{{ $cierre ? '. Cierre: '.$cierre->format('d/m/Y') : '' }}">
                        @foreach($marcas as [$x, $rotulo])<span class="absolute inset-y-0 w-px bg-slate-200" style="left: {{ $x }}%" aria-hidden="true"></span>@endforeach
                        @if($referencia)<span class="absolute inset-y-0 border-l-2 border-dotted border-brand-700" style="left: {{ $pos($referencia) }}%" aria-hidden="true"></span>@endif
                        @if($vencido)
                            <span class="absolute top-1/2 -mt-0.5 border-t-4 border-dashed border-rose-600" style="left: {{ $previsto }}%; right: 0" aria-hidden="true"></span>
                        @elseif($cierre && $tarde !== 0)
                            <span class="absolute top-1/2 -mt-0.5 h-1 rounded {{ $tarde > 0 ? 'bg-amber-600' : 'bg-energy-600' }}" style="left: {{ min($previsto, $fin) }}%; width: {{ abs($fin - $previsto) }}%" aria-hidden="true"></span>
                        @endif
                        @if($tarde !== 0 || !$cierre)<span class="absolute top-1/2 w-3.5 h-3.5 -ml-[7px] -mt-[7px] rotate-45 rounded-[2px] bg-white border-2 border-slate-800" style="left: {{ $previsto }}%" aria-hidden="true"></span>@endif
                        @if($cierre)<span class="absolute top-1/2 w-4 h-4 -ml-2 -mt-2 rounded-full border-2 border-white {{ $tarde > 0 ? 'bg-amber-600' : 'bg-energy-600' }}" style="left: {{ $fin }}%" aria-hidden="true"></span>@endif
                        <span class="absolute top-1/2 -translate-y-1/2 whitespace-nowrap rounded bg-white px-1 text-sm font-semibold {{ $clase }}"
                              style="{{ $izquierda ? 'right: calc('.(100 - $ancla).'% + 12px)' : 'left: calc('.$ancla.'% + 12px)' }}">{{ $texto }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
        @if($referencia)
            <div class="grid grid-cols-[9rem_1fr] sm:grid-cols-[15rem_1fr] gap-x-4"><span></span><div class="relative h-5 text-xs font-semibold text-brand-700">
                <span class="absolute top-1 whitespace-nowrap {{ $pos($referencia) > 70 ? '-translate-x-full pr-1' : 'pl-1' }}" style="left: {{ $pos($referencia) }}%">{{ $fechaCorte ? 'Corte '.$fechaCorte->format('d/m/Y') : 'Hoy' }}</span>
            </div></div>
        @endif
    </div>
</div>
