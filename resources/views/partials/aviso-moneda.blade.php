@unless ($monedaActual->is_base)
    <div class="alert alert-light border small d-flex align-items-center gap-2">
        <i class="bi bi-info-circle text-primary"></i>
        <span>
            Precios convertidos a <strong>{{ $monedaActual->name }}</strong> con el tipo de cambio
            <span class="tasa">1 {{ config('monedas.base') }} = {{ \App\Monedas\Formateador::tasa($monedaActual->latestRate->rate) }} {{ $monedaActual->code }}</span>
            del {{ $monedaActual->latestRate->fetched_at->format('d/m/Y H:i') }}.
            El precio se fija al confirmar el pedido.
        </span>
    </div>
@endunless
