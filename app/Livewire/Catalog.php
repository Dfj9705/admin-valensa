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

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim(mb_substr($this->search, 0, 100));
        $items = Producto::catalog()
            ->when($term !== '', fn ($q) => $q->where('pro_nombre', 'like', '%'.$term.'%'))
            ->orderBy('pro_nombre')->orderBy('pro_id')->paginate(12);

        return view('livewire.catalog', compact('items'));
    }
}
