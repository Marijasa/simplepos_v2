<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\TipoProducto;
use Database\Seeders\TipoProductoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TipoProductoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TipoProductoSeeder::class);
    }

    public function test_la_lista_trae_los_tipos_con_cuantos_productos_usan(): void
    {
        Producto::create(['nombre' => 'CAFE', 'precio' => 500, 'id_tipo_producto' => 1]);
        Producto::create(['nombre' => 'TE', 'precio' => 400, 'id_tipo_producto' => 1]);

        $this->get('/tipos-producto')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('TiposProducto/Index')
            ->has('tiposProducto', 3)
            // Ordenados por nombre: Bebida, Comida Dulce, Comida Salada.
            ->where('tiposProducto.0.nombre', 'Bebida')
            ->where('tiposProducto.0.productos_count', 2)
            ->where('tiposProducto.1.productos_count', 0));
    }

    public function test_se_crea_un_tipo_con_color(): void
    {
        $this->post('/tipos-producto', ['nombre' => 'Postres', 'color' => '#ff0000'])
            ->assertRedirect('/tipos-producto');

        $this->assertSame('#ff0000', TipoProducto::firstWhere('nombre', 'Postres')->color);
    }

    public function test_el_color_es_opcional(): void
    {
        $this->post('/tipos-producto', ['nombre' => 'Postres', 'color' => null])
            ->assertSessionHasNoErrors();

        $this->assertNull(TipoProducto::firstWhere('nombre', 'Postres')->color);
    }

    public function test_el_color_debe_ser_hexadecimal(): void
    {
        $this->post('/tipos-producto', ['nombre' => 'Postres', 'color' => 'rojo'])
            ->assertSessionHasErrors('color');

        $this->assertNull(TipoProducto::firstWhere('nombre', 'Postres'));
    }

    public function test_el_tipo_requiere_nombre_y_no_se_repite(): void
    {
        $this->post('/tipos-producto', [])->assertSessionHasErrors('nombre');

        $this->post('/tipos-producto', ['nombre' => 'Bebida'])->assertSessionHasErrors('nombre');

        $this->assertSame(3, TipoProducto::count());
    }

    public function test_editar_un_tipo_conserva_su_propio_nombre(): void
    {
        // La regla de nombre único no debe dispararse contra el registro editado.
        $this->put('/tipos-producto/1', ['nombre' => 'Bebida', 'color' => '#000000'])
            ->assertRedirect('/tipos-producto')
            ->assertSessionHasNoErrors();

        $this->assertSame('#000000', TipoProducto::find(1)->color);
    }

    public function test_un_tipo_sin_productos_se_elimina(): void
    {
        $this->delete('/tipos-producto/3')->assertRedirect('/tipos-producto');

        $this->assertNull(TipoProducto::find(3));
    }

    public function test_un_tipo_en_uso_no_se_elimina(): void
    {
        // Borrarlo dejaría productos apuntando a una categoría inexistente.
        Producto::create(['nombre' => 'CAFE', 'precio' => 500, 'id_tipo_producto' => 1]);

        $this->from('/tipos-producto')
            ->delete('/tipos-producto/1')
            ->assertRedirect('/tipos-producto')
            ->assertSessionHas('error');

        $this->assertNotNull(TipoProducto::find(1));
    }
}
