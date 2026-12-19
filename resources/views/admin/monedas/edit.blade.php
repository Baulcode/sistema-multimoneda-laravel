@extends('layouts.app')
@section('title', 'Editar '.$moneda->code)
@section('content')
<a href="{{ route('admin.monedas.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Monedas</a>
<h1 class="h3 mt-2">{{ $moneda->code }} · {{ $moneda->name }}</h1>

<form method="POST" action="{{ route('admin.monedas.update', $moneda) }}" class="row g-4">
    @csrf @method('PUT')
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Formato</h2>
                <div class="row g-2">
                    <div class="col-8"><label class="form-label small" for="name">Nombre</label><input class="form-control" id="name" name="name" value="{{ old('name', $moneda->name) }}" required></div>
                    <div class="col-4"><label class="form-label small" for="symbol">Símbolo</label><input class="form-control" id="symbol" name="symbol" value="{{ old('symbol', $moneda->symbol) }}" required></div>
                    <div class="col-4"><label class="form-label small" for="decimals">Decimales</label><input type="number" min="0" max="4" class="form-control" id="decimals" name="decimals" value="{{ old('decimals', $moneda->decimals) }}" required></div>
                    <div class="col-4"><label class="form-label small" for="decimal_separator">Sep. decimal</label><input class="form-control" id="decimal_separator" name="decimal_separator" maxlength="1" value="{{ old('decimal_separator', $moneda->decimal_separator) }}" required></div>
                    <div class="col-4"><label class="form-label small" for="thousands_separator">Sep. miles</label><input class="form-control @error('thousands_separator') is-invalid @enderror" id="thousands_separator" name="thousands_separator" maxlength="1" value="{{ old('thousands_separator', $moneda->thousands_separator) }}" required></div>
                </div>
                @unless ($moneda->is_base)
                    <div class="form-check form-switch mt-3">
                        <input type="hidden" name="active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="active" name="active" value="1" @checked(old('active', $moneda->active))>
                        <label class="form-check-label" for="active">Activa (aparece en el selector de la tienda)</label>
                    </div>
                @endunless
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Tipo de cambio</h2>
                @if ($moneda->is_base)
                    <p class="text-secondary mb-0">Es la moneda base: todos los tipos de cambio se calculan a partir de ella.</p>
                @else
                    @if ($moneda->latestRate)
                        <p class="small mb-3">Actual: <span class="tasa">1 {{ $base->code }} = {{ \App\Monedas\Formateador::tasa($moneda->latestRate->rate) }} {{ $moneda->code }}</span>
                            · <span class="tasa">1 {{ $moneda->code }} = {{ \App\Monedas\Formateador::tasa($conversor->invertir($moneda->latestRate->rate)) }} {{ $base->code }}</span>
                            ({{ $moneda->latestRate->source }}, {{ $moneda->latestRate->fetched_at->format('d/m/Y H:i') }})</p>
                    @endif
                    <label class="form-label small" for="tasa">Nuevo tipo de cambio manual (opcional)</label>
                    <div class="input-group mb-2">
                        <select name="direccion" class="form-select" style="max-width: 55%" aria-label="Dirección">
                            <option value="moneda_a_base" @selected(old('direccion') !== 'base_a_moneda')>1 {{ $moneda->code }} = X {{ $base->code }}</option>
                            <option value="base_a_moneda" @selected(old('direccion') === 'base_a_moneda')>1 {{ $base->code }} = X {{ $moneda->code }}</option>
                        </select>
                        <input type="text" inputmode="decimal" class="form-control @error('tasa') is-invalid @enderror" id="tasa" name="tasa" value="{{ old('tasa') }}" placeholder="Ej.: 3.47">
                        @error('tasa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input type="hidden" name="auto_update" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="auto_update" name="auto_update" value="1" @checked(old('auto_update', $moneda->auto_update))>
                        <label class="form-check-label" for="auto_update">Actualizar automáticamente desde la API</label>
                    </div>
                    <p class="small text-secondary mt-2 mb-0">Si guardas un tipo de cambio manual, desactiva la actualización automática para que la API no lo sobrescriba mañana.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button></div>
</form>
@endsection
