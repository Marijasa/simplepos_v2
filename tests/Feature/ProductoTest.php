<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\TipoProducto;
use App\Models\Venta;
use Database\Seeders\TipoPagoSeeder;
use Database\Seeders\TipoProductoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProductoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([TipoProductoSeeder::class, TipoPagoSeeder::class]);
    }

    public function test_la_raiz_lleva_al_catalogo_de_productos(): void
    {
        // RF-27
        $this->get('/')->assertRedirect('/productos');
    }

    public function test_el_catalogo_se_ordena_por_tipo_y_nombre(): void
    {
        // RF-01
        Producto::create(['nombre' => 'ZETA', 'precio' => 100, 'id_tipo_producto' => 1]);
        Producto::create(['nombre' => 'ALFA', 'precio' => 100, 'id_tipo_producto' => 2]);
        Producto::create(['nombre' => 'BETA', 'precio' => 100, 'id_tipo_producto' => 1]);

        $this->get('/productos')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Productos/Index')
            ->where('productos.0.nombre', 'BETA')
            ->where('productos.1.nombre', 'ZETA')
            ->where('productos.2.nombre', 'ALFA'));
    }

    public function test_un_producto_nuevo_queda_activo_por_defecto(): void
    {
        // RN-03
        $this->post('/productos', [
            'nombre' => 'CAFE',
            'precio' => 500,
            'id_tipo_producto' => 1,
        ])->assertRedirect('/productos');

        $this->assertTrue(Producto::firstWhere('nombre', 'CAFE')->activo);
    }

    public function test_el_producto_requiere_nombre_precio_y_tipo(): void
    {
        // RD-16
        $this->post('/productos', [])
            ->assertSessionHasErrors(['nombre', 'precio', 'id_tipo_producto']);

        $this->assertSame(0, Producto::count());
    }

    public function test_el_tipo_de_producto_admite_nombres_de_mas_de_diez_caracteres(): void
    {
        // Corrige el VARCHAR(10) de la v1, que no alcanzaba para "Comida Salada".
        $this->assertSame('Comida Salada', TipoProducto::find(2)->nombre);
    }

    public function test_la_pantalla_de_venta_solo_ofrece_productos_activos(): void
    {
        // RN-04
        Producto::create(['nombre' => 'CAFE', 'precio' => 500, 'id_tipo_producto' => 1]);
        Producto::create(['nombre' => 'SOBRANTE', 'precio' => 500, 'activo' => false, 'id_tipo_producto' => 2]);

        $this->get('/ventas/create')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Ventas/Create')
            ->has('productos', 1)
            ->where('productos.0.nombre', 'CAFE'));
    }

    public function test_un_producto_sin_ventas_se_puede_eliminar(): void
    {
        // RF-05
        $producto = Producto::create(['nombre' => 'CAFE', 'precio' => 500, 'id_tipo_producto' => 1]);

        $this->delete("/productos/{$producto->id}")->assertRedirect('/productos');

        $this->assertSame(0, Producto::count());
    }

    public function test_un_producto_ya_vendido_no_se_elimina(): void
    {
        // Protege el histórico de ventas: en su lugar se marca inactivo (RN-04).
        $producto = Producto::create(['nombre' => 'CAFE', 'precio' => 500, 'id_tipo_producto' => 1]);

        $venta = Venta::create([
            'total' => 500,
            'id_tipo_pago' => 1,
            'nombre_cliente' => 'Cliente Anónimo',
            'fecha_venta' => now(),
        ]);
        $venta->lineas()->create(['id_producto' => $producto->id, 'cantidad' => 1, 'precio' => 500]);

        $this->from('/productos')
            ->delete("/productos/{$producto->id}")
            ->assertRedirect('/productos')
            ->assertSessionHas('error');

        $this->assertSame(1, Producto::count());
    }
}
