<x-button :href="route('orders.show', $order)" variant="ghost" size="sm" class="min-h-11">
    {{ __('Detail') }}
</x-button>

@can('verifyPayment', $order)
    <form method="POST" action="{{ route('kasir.payments.verify', $order) }}">
        @csrf

        <x-button type="submit" variant="secondary" size="sm" class="min-h-11">
            <x-heroicon-o-check-badge class="h-4 w-4" />
            {{ __('Tandai Lunas') }}
        </x-button>
    </form>
@endcan

@can('transitionTo', [$order, \App\Enums\OrderStatus::Diproses])
    <form method="POST" action="{{ route('kasir.orders.process', $order) }}">
        @csrf

        <x-button type="submit" size="sm" class="min-h-11">
            <x-heroicon-o-fire class="h-4 w-4" />
            {{ __('Proses') }}
        </x-button>
    </form>
@endcan

@can('transitionTo', [$order, \App\Enums\OrderStatus::SiapDiambil])
    <form method="POST" action="{{ route('kasir.orders.ready', $order) }}">
        @csrf

        <x-button type="submit" size="sm" class="min-h-11">
            <x-heroicon-o-check-badge class="h-4 w-4" />
            {{ __('Siap Diambil') }}
        </x-button>
    </form>
@endcan

@can('transitionTo', [$order, \App\Enums\OrderStatus::Selesai])
    <form method="POST" action="{{ route('kasir.orders.complete', $order) }}">
        @csrf

        <x-button type="submit" size="sm" class="min-h-11">
            <x-heroicon-o-check-circle class="h-4 w-4" />
            {{ __('Selesai') }}
        </x-button>
    </form>
@endcan

@can('cancel', $order)
    <form method="POST" action="{{ route('kasir.orders.cancel', $order) }}">
        @csrf

        <x-button type="submit" variant="danger" size="sm" class="min-h-11">
            <x-heroicon-o-x-circle class="h-4 w-4" />
            {{ __('Batalkan') }}
        </x-button>
    </form>
@endcan
