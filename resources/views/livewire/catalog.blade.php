<div id="catalogo">
    <section class="filters panel p-3 p-lg-4 mb-4" aria-label="Filtros del catálogo">
        <div class="row g-3">
            <label class="col-12 col-lg-6">Nombre o referencia
                <input class="form-control" type="search" placeholder="Busca un producto o su código SKU" maxlength="100" wire:model.live.debounce.350ms="search">
            </label>
            <label class="col-6 col-lg-3">Disponibilidad
                <select class="form-select" wire:model.live="stock">
                    <option value="">Todas</option><option value="disponible">Disponible</option><option value="agotado">Agotado</option>
                </select>
            </label>
            <label class="col-6 col-lg-3">Ordenar por
                <select class="form-select" wire:model.live="sort">
                    <option value="">Nombre A–Z</option><option value="menor">Menor precio</option><option value="mayor">Mayor precio</option><option value="recientes">Más recientes</option>
                </select>
            </label>
            <label class="col-6 col-lg-3">Desde (Q)
                <input class="form-control" type="number" inputmode="decimal" min="0" step="0.01" placeholder="0" wire:model.live.debounce.450ms="minimum">
            </label>
            <label class="col-6 col-lg-3">Hasta (Q)
                <input class="form-control" type="number" inputmode="decimal" min="0" step="0.01" placeholder="Sin límite" wire:model.live.debounce.450ms="maximum">
            </label>
            <div class="col-lg-6 d-flex justify-content-between align-items-end gap-2">
                <button class="link-primary border-0 bg-transparent py-2" wire:click="clear">Limpiar filtros</button>
                <span class="py-2" role="status">
                    {{ $items->count() ? $items->firstItem().'–'.$items->lastItem().' de ' : '' }}{{ $items->total() }} productos
                </span>
            </div>
        </div>
        @if($invalid)<p role="alert" class="text-danger mt-3 mb-0">Usa precios positivos o cero, con hasta dos decimales. El mínimo no puede superar el máximo.</p>@endif
    </section>
    <div class="row g-4" wire:loading.class="opacity-50">
    @forelse($items as $item)
        @php($url = route('producto', $item->slug))
        <div class="col-md-6 col-xl-4" wire:key="product-{{ $item->pro_id }}">
            <article class="panel h-100 d-flex flex-column">
                @php($photos = array_values($item->pro_imagenes))
                <div x-data="{current:0}" class="position-relative">
                    <a href="{{ route('producto', ['slug' => $item->slug] + $back) }}">
                        @foreach($photos as $photo)
                            <img class="product" src="{{ asset('storage/'.$photo) }}" loading="lazy" alt="{{ $item->pro_nombre }}"
                                 x-show="current === {{ $loop->index }}" @if(!$loop->first) style="display:none" @endif>
                        @endforeach
                    </a>
                    @include('site.stock')
                    @if(count($photos) > 1)
                        <div class="position-absolute bottom-0 end-0 m-2">
                            <span class="photo-count" x-text="(current+1)+' / {{ count($photos) }}'"></span> <button class="btn navy py-1 px-2" aria-label="Foto anterior" @click="current=(current+{{ count($photos)-1 }})%{{ count($photos) }}">←</button>
                            <button class="btn navy py-1 px-2" aria-label="Foto siguiente" @click="current=(current+1)%{{ count($photos) }}">→</button>
                        </div>
                    @endif
                </div>
                <div class="p-4 flex-grow-1 d-flex flex-column">
                    @if($item->pro_sku)<div class="sku">Ref. {{ $item->pro_sku }}</div>@endif
                    <h2 class="h4 mt-2"><a href="{{ route('producto', ['slug' => $item->slug] + $back) }}">{{ $item->pro_nombre }}</a></h2>
                    <p>{{ Str::limit($item->pro_descripcion ?? '', 130) }}</p>
                    <strong class="fs-4 mt-auto pt-3 border-top">{{ $item->publicPrice() }}</strong>
                    <div class="mt-3 d-flex gap-3 align-items-center flex-wrap">
                        <a class="btn navy" href="{{ route('producto', ['slug' => $item->slug] + $back) }}">Ver detalle</a>
                        <a href="https://wa.me/{{ config('site.phone') }}?text={{ rawurlencode('Hola, quisiera información sobre '.$item->pro_nombre.' '.$url) }}"><img width="19" src="/site/whatsapp.svg" alt=""> WhatsApp ↗</a>
                    </div>
                </div>
            </article>
        </div>
    @empty
        <p>No hay productos con esos filtros. Prueba otra búsqueda o <a href="/contacto">escríbenos</a>.</p>
    @endforelse
    </div>
    @if($items->hasPages())
        <nav x-data @click="if ($event.target.closest('button')) document.getElementById('catalogo').scrollIntoView()" aria-label="Páginas de productos" class="d-flex flex-wrap gap-2 align-items-center justify-content-center mt-4">
            <button class="btn" wire:click="previousPage" @disabled($items->onFirstPage())>Anterior</button>
            @foreach(range(max(1, $items->currentPage()-2), min($items->lastPage(), $items->currentPage()+2)) as $number)
                <button wire:key="page-{{ $number }}" class="btn {{ $number === $items->currentPage() ? 'navy' : 'bg-white border' }}"
                    wire:click="gotoPage({{ $number }})" aria-label="Página {{ $number }}" @if($number === $items->currentPage()) aria-current="page" @endif>{{ $number }}</button>
            @endforeach
            <button class="btn" wire:click="nextPage" @disabled(!$items->hasMorePages())>Siguiente</button>
        </nav>
    @endif
</div>
