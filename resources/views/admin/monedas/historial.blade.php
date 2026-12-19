@extends('layouts.app')
@section('title', 'Historial '.$moneda->code)
@section('content')
<a href="{{ route('admin.monedas.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Monedas</a>
<h1 class="h3 mt-2">Historial de tipos de cambio · {{ $moneda->code }}</h1>
<div class="card shadow-sm">
    <table class="table mb-0">
        <thead class="table-light">
            <tr><th>Fecha</th><th>1 {{ $base->code }} =</th><th>1 {{ $moneda->code }} =</th><th>Origen</th><th>Usuario</th></tr>
        </thead>
        <tbody>
            @forelse ($tasas as $tasa)
                <tr>
                    <td>{{ $tasa->fetched_at->format('d/m/Y H:i') }}</td>
                    <td class="tasa">{{ \App\Monedas\Formateador::tasa($tasa->rate) }} {{ $moneda->code }}</td>
                    <td class="tasa">{{ \App\Monedas\Formateador::tasa($conversor->invertir($tasa->rate)) }} {{ $base->code }}</td>
                    <td><span class="badge {{ $tasa->source === 'api' ? 'text-bg-info' : 'text-bg-warning' }}">{{ $tasa->source }}</span></td>
                    <td>{{ $tasa->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-secondary">Sin registros.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $tasas->links() }}</div>
@endsection
