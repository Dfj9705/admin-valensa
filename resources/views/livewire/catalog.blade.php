<div>
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <input class="form-control form-control-lg flex-grow-1 w-auto" type="search" placeholder="Buscar por nombre" aria-label="Buscar por nombre" maxlength="100" wire:model.live.debounce.300ms="search">
        <span role="status">{{ $items->total() }} resultados</span>
    </div>
    <div class="row g-4" wire:loading.class="opacity-50">
    @forelse($items as $item)
        @php($url = route('producto', $item->slug))
        <div class="col-md-6 col-xl-4" wire:key="product-{{ $item->pro_id }}">
            <article class="panel h-100 d-flex flex-column">
                @php($photos = array_values($item->pro_imagenes))
                <div x-data="{current:0}" class="position-relative">
                    <a href="{{ $url }}">
                        @foreach($photos as $photo)
                            <img class="product" src="{{ asset('storage/'.$photo) }}" loading="lazy" alt="{{ $item->pro_nombre }}"
                                 x-show="current === {{ $loop->index }}" @if(!$loop->first) style="display:none" @endif>
                        @endforeach
                    </a>
                    @if(count($photos) > 1)
                        <div class="position-absolute bottom-0 end-0 m-2">
                            <button class="btn navy py-1 px-2" aria-label="Foto anterior" @click="current=(current+{{ count($photos)-1 }})%{{ count($photos) }}">←</button>
                            <button class="btn navy py-1 px-2" aria-label="Foto siguiente" @click="current=(current+1)%{{ count($photos) }}">→</button>
                        </div>
                    @endif
                </div>
                <div class="p-4 flex-grow-1 d-flex flex-column">
                    <small>{{ $item->balance > 0 ? 'Disponible' : 'Agotado' }}</small>
                    <h2 class="h4 mt-2"><a href="{{ $url }}">{{ $item->pro_nombre }}</a></h2>
                    <p>{{ Str::limit($item->pro_descripcion ?? '', 130) }}</p>
                    <strong class="fs-4 mt-auto">{{ $item->publicPrice() }}</strong>
                    <div class="mt-3 d-flex gap-3 align-items-center flex-wrap">
                        <a class="btn navy" href="{{ $url }}">Ver detalle</a>
                        <a href="https://wa.me/{{ config('site.phone') }}?text={{ rawurlencode('Hola, quisiera información sobre '.$item->pro_nombre.' '.$url) }}">WhatsApp ↗</a>
                    </div>
                </div>
            </article>
        </div>
    @empty
        <p>No encontramos equipos con ese nombre. Prueba otra búsqueda o <a href="/contacto">escríbenos</a>.</p>
    @endforelse
    </div>
    @if($items->hasPages())
        <nav class="d-flex gap-3 align-items-center justify-content-center mt-4">
            <button class="btn" wire:click="previousPage" @disabled($items->onFirstPage())>Anterior</button>
            {{ $items->currentPage() }} / {{ $items->lastPage() }}
            <button class="btn" wire:click="nextPage" @disabled(!$items->hasMorePages())>Siguiente</button>
        </nav>
    @endif
</div>
