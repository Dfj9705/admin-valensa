<span class="availability {{ $item->balance > 0 ? 'in-stock' : 'sold-out' }}">
    {{ $item->balance > 0 ? 'Disponible' : 'Agotado' }}
</span>
