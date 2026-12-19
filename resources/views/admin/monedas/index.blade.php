@extends('layouts.app')
@section('title', 'Monedas y tipos de cambio')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-0">Monedas y tipos de cambio</h1>
        <p class="text-secondary mb-0 small">Moneda base: <strong>{{ $base->code }}</strong>. Los precios se guardan en {{ $base->code }} y se convierten al mostrarlos.</p>
    </div>
    <form method="POST" action="{{ route('admin.monedas.actualizar') }}">
        @csrf
        <button class="btn btn-primary"><i class="bi bi-cloud-download"></i> Actualizar desde la API</button>
    </form>
</div>

@if (session('resultado'))
    <div class="card border-primary mb-3">
        <div class="card-header bg-primary-subtle">Resultado de la actualización</div>
        <ul class="list-group list-group-flush small">
            @foreach (session('resultado') as $fila)
                <li class="list-group-item d-flex justify-content-between">
                    <span><strong>{{ $fila['moneda'] }}</strong> · {{ $fila['mensaje'] }}</span>
                    <span class="badge {{ ['actualizada' => 'text-bg-success', 'omitida' => 'text-bg-secondary', 'rechazada' => 'text-bg-warning'][$fila['estado']] ?? 'text-bg-danger' }}">{{ $fila['estado'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card shadow-sm">
    <table class="table table-hover mb-0">
        <thead class="table-light">
            <tr>
                <th>Moneda</th>
                <th>Formato</th>
                <th>1 {{ $base->code }} =</th>
                <th>Equivale a</th>
                <th>Origen</th>
                <th>Actualizado</th>
                <th>Estado</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($monedas as $moneda)
                @php($rate = $moneda->latestRate)
                <tr>
                    <td><strong>{{ $moneda->code }}</strong> <span class="text-secondary">{{ $moneda->name }}</span></td>
                    <td class="tasa small text-nowrap">{{ app(\App\Monedas\Formateador::class)->importe(1234567, $moneda) }}</td>
                    @if ($moneda->is_base)
                        <td colspan="4" class="text-secondary">Moneda base</td>
                    @elseif ($rate)
                        <td class="tasa">{{ \App\Monedas\Formateador::tasa($rate->rate) }} {{ $moneda->code }}</td>
                        <td class="tasa">1 {{ $moneda->code }} = {{ \App\Monedas\Formateador::tasa($conversor->invertir($rate->rate)) }} {{ $base->code }}</td>
                        <td>
                            <span class="badge {{ $rate->source === 'api' ? 'text-bg-info' : 'text-bg-warning' }}">{{ $rate->source }}</span>
                            @if ($rate->user) <small class="text-secondary">{{ $rate->user->name }}</small> @endif
                        </td>
                        <td>
                            {{ $rate->fetched_at->format('d/m/Y H:i') }}
                            @if ($rate->isStale()) <span class="badge text-bg-danger">desactualizado</span> @endif
                        </td>
                    @else
                        <td colspan="4"><span class="badge text-bg-danger">Sin tipo de cambio</span></td>
                    @endif
                    <td>
                        <span class="badge {{ $moneda->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $moneda->active ? 'activa' : 'inactiva' }}</span>
                        @unless ($moneda->is_base)
                            <span class="badge text-bg-light border">{{ $moneda->auto_update ? 'automática' : 'manual' }}</span>
                        @endunless
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.monedas.edit', $moneda) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Editar</a>
                        @unless ($moneda->is_base)
                            <a href="{{ route('admin.monedas.historial', $moneda) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history"></i></a>
                        @endunless
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="small text-secondary mt-3">
    La actualización automática se ejecuta cada día a las {{ config('monedas.hora_actualizacion') }} ({{ config('monedas.zona_horaria') }})
    con <code>php artisan monedas:actualizar</code>. Se rechazan variaciones mayores al {{ config('monedas.variacion_maxima') }} %.
</p>
@endsection
