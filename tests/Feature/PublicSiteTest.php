<?php

namespace Tests\Feature;

use App\Livewire\{Catalog, Contact};
use App\Models\Producto;
use Illuminate\Support\Facades\{DB, Http, Mail};
use Livewire\Livewire;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
        DB::purge('sqlite');
    }

    public function test_admin_and_pwa_are_separate_from_the_site(): void
    {
        (require database_path('migrations/2022_12_14_083707_create_settings_table.php'))->up();
        require_once database_path('migrations/2026_03_11_183314_pwa_settings.php');
        (new \PWASettings)->up();
        foreach (['/', '/quienes-somos', '/mision-vision', '/contacto'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('rel="manifest"', false)->assertDontSee('serviceWorker.register');
        }
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('/admin/manifest.json', false)
            ->assertSee("register('/admin/worker'", false)->assertDontSee('/serviceworker.js');
        $this->get('/admin/manifest.json')->assertOk()->assertJson(['scope'=>'/admin','start_url'=>'/admin','id'=>'/admin']);
        $this->get('/admin/worker')->assertOk()->assertHeader('Service-Worker-Allowed', '/admin');
        $this->get('/manifest.json')->assertNotFound();
        $this->get('/serviceworker.js')->assertNotFound();
        $this->get('/reportes/caja')->assertRedirect('/admin/login');
    }

    public function test_catalog_publication_search_and_sharing(): void
    {
        (require database_path('migrations/2026_02_13_202701_create_products_table.php'))->up();
        DB::statement('CREATE TABLE movimientos_productos (mop_id INTEGER PRIMARY KEY, pro_id INTEGER, mop_tipo TEXT, mop_cantidad INTEGER)');
        $data = ['pro_nombre'=>'Broca especial', 'pro_descripcion'=>'Acero',
            'pro_precio_costo'=>111, 'pro_precio_venta_min'=>222, 'pro_precio_venta_max'=>350,
            'pro_imagenes'=>['productos/foto.jpg']];
        DB::table('productos')->insert(array_merge($data, ['pro_imagenes'=>json_encode($data['pro_imagenes'])]));
        (require database_path('migrations/2026_12_18_000001_add_valensa_slugs.php'))->up();
        $this->get('/productos/broca-especial')->assertNotFound();
        DB::statement("INSERT INTO movimientos_productos VALUES (1,1,'entrada',2)");
        $second = Producto::create($data);
        $this->assertNotSame('broca-especial', $second->slug);
        $this->get('/productos')->assertOk()->assertSee('Disponible')->assertSee('Broca especial')
            ->assertDontSee('pro_precio_costo')->assertDontSee('pro_precio_venta_min');
        $this->get('/productos/broca-especial')->assertOk()->assertSee('og:image')
            ->assertSee('Q 350.00')->assertSee('Copiar enlace')->assertSee('productos/foto.jpg', false);
        DB::statement("INSERT INTO movimientos_productos VALUES (2,1,'venta',2)");
        Livewire::test(Catalog::class)->assertSee('Agotado')->set('search', 'bomba')
            ->assertDontSee('Broca especial')->set('search','Broca')->assertSee('Broca especial');
        DB::table('productos')->update(['pro_activo'=>false]);
        $this->get('/productos/broca-especial')->assertNotFound();
    }

    public function test_filters_and_paging(): void
    {
        (require database_path('migrations/2026_02_13_202701_create_products_table.php'))->up();
        DB::statement('CREATE TABLE movimientos_productos (pro_id INTEGER, mop_tipo TEXT, mop_cantidad INTEGER)');
        for ($i = 1; $i <= 9; $i++) {
            DB::table('productos')->insert([
                'pro_nombre'=>"Equipo $i", 'pro_sku'=>"REF-0$i", 'pro_precio_venta_max'=>$i*100,
                'pro_imagenes'=>'["productos/test.jpg"]',
            ]);
            DB::table('movimientos_productos')->insert(['pro_id'=>$i, 'mop_tipo'=>'entrada', 'mop_cantidad'=>$i%2]);
        }
        (require database_path('migrations/2026_12_18_000001_add_valensa_slugs.php'))->up();
        Livewire::test(Catalog::class)->assertSee('1–6 de 9')->assertDontSee('Equipo 7')
            ->call('gotoPage', 2)->assertSee('7–9 de 9')->assertDontSee('Equipo 1')
            ->set('stock','disponible')->assertSee('1–5 de 5')->assertDontSee('Equipo 2')
            ->set('minimum','300')->set('maximum','700')->set('sort','mayor')
            ->assertSeeInOrder(['Equipo 7','Equipo 5','Equipo 3'])->assertDontSee('Equipo 9')
            ->set('stock','agotado')->assertSee('Equipo 6')->assertDontSee('Equipo 7')
            ->set('minimum','800')->assertSee('El mínimo no puede superar')
            ->call('clear')->set('search','REF-09')->assertSee('Equipo 9')->assertDontSee('Equipo 8');
        $this->get('/productos/equipo-3?estado=disponible')->assertOk()
            ->assertSee('Ref. REF-03')->assertSee('precio similar')->assertSee('Equipo 4')
            ->assertSee('/productos?estado=disponible', false);
    }

    public function test_contact_checks_captcha(): void
    {
        config(['site.key'=>'test','site.secret'=>'secret','site.recipient'=>'test@example.org']);
        Http::fake(['*'=>Http::response(['success'=>true])]);
        Mail::shouldReceive('raw')->once();
        Livewire::test(Contact::class)->call('send')->assertHasErrors(['email'])
            ->set('name','Demo')->set('email','demo@example.org')->set('subject','Hola')
            ->set('message','Prueba')->call('send')->assertHasErrors(['form'])
            ->call('send','test')->assertHasNoErrors()->assertSee('Mensaje enviado');
    }
}
