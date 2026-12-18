<?php

namespace App\Livewire;

use App\Models\Producto;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Catalog extends Component
{
    use WithPagination;

    #[Url(as: 'buscar')]
    public string $search = '';

    #[Url(as: 'estado')]
    public string $stock = '';

    #[Url(as: 'desde')]
    public string $minimum = '';

    #[Url(as: 'hasta')]
    public string $maximum = '';

    #[Url(as: 'orden')]
    public string $sort = '';

    public function updated(string $field): void
    {
        if (in_array($field, ['search', 'stock', 'minimum', 'maximum', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clear(): void
    {
        $this->reset('search', 'stock', 'minimum', 'maximum', 'sort');
        $this->resetPage();
    }

    public function render()
    {
        $term = trim(mb_substr($this->search, 0, 100));
        $min = trim($this->minimum);
        $max = trim($this->maximum);
        $invalid = false;
        foreach ([$min, $max] as $price) {
            if ($price !== '' && !preg_match('/^\d{1,12}(\.\d{1,2})?$/D', $price)) {
                $invalid = true;
            }
        }
        $invalid = $invalid || ($min !== '' && $max !== '' && $min > $max);
        $products = Producto::catalog();
        if ($term !== '') {
            $products->where(fn ($q) => $q->where('pro_nombre', 'like', '%'.$term.'%')
                ->orWhere('pro_sku', 'like', '%'.$term.'%'));
        }
        if ($invalid) {
            $products->whereRaw('1 = 0');
        } else {
            if ($min !== '') {
                $products->where('pro_precio_venta_max', '>=', $min);
            }
            if ($max !== '') {
                $products->where('pro_precio_venta_max', '<=', $max);
            }
        }

        // Filter the computed inventory balance in SQL, including the pagination count.
        $query = Producto::query()->fromSub($products, 'catalogo');
        if ($this->stock === 'disponible') {
            $query->where('balance', '>', 0);
        } elseif ($this->stock === 'agotado') {
            $query->where('balance', '<=', 0);
        }
        match ($this->sort) {
            'menor' => $query->orderBy('pro_precio_venta_max'),
            'mayor' => $query->orderByDesc('pro_precio_venta_max'),
            'recientes' => $query->orderByDesc('pro_id'),
            default => $query->orderBy('pro_nombre'),
        };
        $items = $query->orderBy('pro_id')->paginate(6);
        $back = array_filter([
            'buscar' => $term, 'desde' => $min, 'hasta' => $max,
            'estado' => $this->stock, 'orden' => $this->sort,
            'page' => $items->currentPage() > 1 ? $items->currentPage() : '',
        ], fn ($v) => $v !== '');

        return view('livewire.catalog', compact('items', 'invalid', 'back'));
    }
}
