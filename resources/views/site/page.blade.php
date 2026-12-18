<!doctype html>
<html lang="es-GT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} | Servicios Valensa</title>
    <link rel="icon" href="/site/logo.png">
    <link rel="stylesheet" href="/site/bootstrap.min.css">
    <link rel="stylesheet" href="/site/valensa.css">
    @isset($item)
        @php
            $name = $item->pro_nombre;
            $detail = route('producto', $item->slug);
            $images = array_values($item->pro_imagenes);
        @endphp
        <link rel="canonical" href="{{ $detail }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="Servicios Valensa">
        <meta property="og:title" content="{{ $name }} · {{ $item->publicPrice() }}">
        <meta property="og:description" content="Precio: {{ $item->publicPrice() }} · Servicios Valensa">
        <meta property="og:url" content="{{ $detail }}">
        <meta property="og:image" content="{{ asset('storage/'.$images[0]) }}">
        <meta property="og:image:alt" content="{{ $name }}">
    @endisset
    @livewireStyles
</head>
<body>
<header>
    <nav class="container d-flex align-items-center justify-content-between" x-data="{open:false}">
        <a href="/" class="brand"><img src="/site/logo.png" alt=""><span>SERVICIOS<b>VALENSA</b></span></a>
        <button class="btn d-lg-none" @click="open=!open" :aria-expanded="open" aria-controls="menu">Menú</button>
        <div id="menu" :class="{expanded:open}">
            @foreach(['inicio'=>'Inicio','productos'=>'Catálogo','quienes-somos'=>'Quiénes somos','mision-vision'=>'Misión y visión','contacto'=>'Contacto'] as $route=>$label)
                <a href="{{ route($route) }}" @class(['active'=>request()->routeIs($route) || ($route === 'productos' && isset($item))])>{{ $label }}</a>
            @endforeach
            <a class="btn" href="https://wa.me/{{ config('site.phone') }}"><img class="social" src="/site/whatsapp.svg" alt=""> WhatsApp ↗</a>
        </div>
    </nav>
</header>
<main>
@if(request()->routeIs('inicio'))
    <section class="hero">
        <div class="container">
            <div class="eyebrow">Servicios Valensa · Guatemala</div>
            <h1>Maquinaria para<br>perforación <br>de pozos<span>.</span></h1>
            <p>Equipos, accesorios y estudios de suelo para proyectos de agua, minería y construcción.</p>
            <div class="d-flex flex-wrap gap-3"><a class="btn" href="/productos">Ver catálogo &nbsp; →</a><a class="btn outline" href="/contacto">Hablar con un asesor</a></div>
        </div>
    </section>
    <section class="container section">
        <div class="eyebrow">Nuestros servicios</div>
        <h2>Del estudio a la perforación</h2>
        <div class="row g-4 mt-1">
            @foreach([['Maquinaria','/productos'],['Accesorios','/productos'],['Estudios de suelo','https://wa.me/'.config('site.studies').'?text=Hola%2C%20quisiera%20información%20sobre%20estudios%20de%20suelo']] as [$label,$href])
                <div class="col-md-4">
                    <a class="service" href="{{ $href }}">
                        <img src="/site/{{ $loop->iteration }}.jpg" alt="">
                        <strong><small>0{{ $loop->iteration }}</small>{{ $label }} <span class="ms-auto">↗</span></strong>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@elseif(isset($item))
    <section class="container section">
        <a href="{{ route('productos', request()->only(['buscar','desde','hasta','estado','orden','page'])) }}">← Volver al catálogo</a>
        <div class="row g-5 mt-0">
            <div class="col-lg-7" x-data="{current:0}">
                <button class="gallery" @click="$refs.full.showModal()" aria-label="Ampliar fotografía">
                    <img :src="$refs.thumbs.children[current].firstElementChild.src" src="{{ asset('storage/'.$images[0]) }}" alt="{{ $name }}">
                </button>
                <div x-ref="thumbs" class="d-flex gap-2 flex-wrap my-3">
                    @foreach($images as $photo)
                        <button class="thumb" @click="current={{ $loop->index }}" :aria-pressed="current==={{ $loop->index }}"><img src="{{ asset('storage/'.$photo) }}" alt="Foto {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
                <dialog x-ref="full" class="border-0">
                    <img style="max-height:74vh;max-width:82vw" :src="$refs.thumbs.children[current].firstElementChild.src" alt="{{ $name }}">
                    <div class="d-flex justify-content-between mt-2">
                        <button class="btn" aria-label="Anterior" @click="current=(current+{{ count($images)-1 }})%{{ count($images) }}">←</button>
                        <button class="btn" @click="$refs.full.close()">Cerrar</button>
                        <button class="btn" aria-label="Siguiente" @click="current=(current+1)%{{ count($images) }}">→</button>
                    </div>
                </dialog>
            </div>
            <div class="col-lg-5">
              <article class="panel p-4">
                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    @include('site.stock')
                    @if($item->pro_sku)<span class="sku">Ref. {{ $item->pro_sku }}</span>@endif
                </div>
                <h1 class="my-4 fs-2">{{ $name }}</h1>
                <strong class="fs-3 d-block mb-4">{{ $item->publicPrice() }}</strong>
                @if(filled($item->pro_descripcion))
                    <h2 class="fs-5 border-top pt-4">Descripción</h2>
                    <p class="mb-4" style="white-space:pre-line">{{ $item->pro_descripcion }}</p>
                @endif
                <a class="btn navy w-100" href="https://wa.me/{{ config('site.phone') }}?text={{ rawurlencode('Hola, quisiera información sobre '.$name.' '.$detail) }}"><img class="social" src="/site/whatsapp.svg" alt=""> Consultar por WhatsApp ↗</a>
                @include('site.share')
                <a class="d-block text-center mt-3" href="tel:+{{ config('site.phone') }}">Llamar al 5368 2021</a>
              </article>
            </div>
        </div>
        @if($alternatives->isNotEmpty())
            <h2 class="fs-3 mt-5 mb-4">Otros productos de precio similar</h2>
            <div class="row g-3">
                @foreach($alternatives as $other)
                    <div class="col-md-4">
                        <a class="panel p-3 d-flex align-items-center gap-3 h-100" href="{{ route('producto', $other->slug) }}">
                            <img width="84" height="84" loading="lazy" class="object-fit-contain" src="{{ asset('storage/'.array_values($other->pro_imagenes)[0]) }}" alt="">
                            <span>{{ $other->pro_nombre }}<br><span class="fw-normal">{{ $other->publicPrice() }}</span></span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@else
    <section class="container section">
        <div class="eyebrow">Servicios Valensa</div>
        <h1 class="mb-4">{{ $title }}</h1>
        @if(request()->routeIs('productos'))
            <livewire:catalog />
        @elseif(request()->routeIs('contacto'))
            <livewire:contact />
        @else
            <div class="row align-items-center g-5">
                <article class="col-lg-6 fs-5">
                    @if(request()->routeIs('quienes-somos'))
                        <p>En Servicios Valensa comercializamos maquinaria, herramientas y accesorios para perforar pozos de agua. También atendemos proyectos de minería y construcción.</p>
                        <p>Ofrecemos estudios de suelo y asesoría técnica para elegir el equipo adecuado para cada terreno.</p>
                        <a href="/mision-vision">Conoce nuestra misión y visión →</a>
                    @else
                        <h2>Misión</h2><p>Proveer herramientas, accesorios y estudios de suelo de calidad para proyectos de perforación, con asesoría especializada y compromiso con el desarrollo sostenible.</p>
                        <h2>Visión</h2><p>Ser referentes regionales en herramientas y soluciones técnicas para perforar pozos, reconocidos por la calidad, la innovación y el respaldo profesional en cada proyecto.</p>
                    @endif
                </article>
                <img class="col-lg-6" src="/site/1.jpg" alt="Equipo de perforación de Valensa">
            </div>
        @endif
    </section>
@endif
</main>
<footer>
    <div class="container d-flex flex-wrap gap-4 justify-content-between">
        <div><strong>Servicios Valensa</strong><br>Guatemala</div>
        <div><a href="tel:+50231862624">+502 3186 2624</a><br><a href="mailto:web@serviciosvalensa.com">web@serviciosvalensa.com</a></div>
        <div class="d-flex flex-wrap gap-3">
            <a href="https://www.facebook.com/share/1CNySxztE8/"><img class="social" src="/site/facebook.svg" alt=""> Facebook ↗</a>
            <a href="https://www.instagram.com/servicios_valensa/"><img class="social" src="/site/instagram.svg" alt=""> Instagram ↗</a>
            <a href="https://wa.me/{{ config('site.phone') }}"><img class="social" src="/site/whatsapp.svg" alt=""> WhatsApp ↗</a>
        </div>
    </div>
</footer>
@livewireScripts
</body>
</html>
