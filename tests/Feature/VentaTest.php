<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaProducto;
use Database\Seeders\TipoPagoSeeder;
use Database\Seeders\TipoProductoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VentaTest extends TestCase
{
    use RefreshDatabase;

    private Producto $cafe;

    private Producto $empanada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([TipoProductoSeeder::class, TipoPagoSeeder::class]);

        $this->cafe = Producto::create(['nombre' => 'CAFE', 'precio' => 500, 'id_tipo_producto' => 1]);
        $this->empanada = Producto::create(['nombre' => 'EMPANADA', 'precio' => 750, 'id_tipo_producto' => 2]);
    }

    public function test_guardar_una_venta_registra_sus_lineas_y_lleva_al_ticket(): void
    {
        // RF-15 / CU-01
        $response = $this->post('/ventas', [
            'nombre_cliente' => 'Juan',
            'id_tipo_pago' => 1,
            'lineas' => [
                ['id_producto' => $this->cafe->id, 'cantidad' => 2],
                ['id_producto' => $this->empanada->id, 'cantidad' => 1],
            ],
        ]);

        $venta = Venta::sole();

        $response->assertRedirect("/ventas/{$venta->id}/ticket?nueva=1");
        $this->assertSame('Juan', $venta->nombre_cliente);
        $this->assertCount(2, $venta->lineas);
        $this->assertNotNull($venta->fecha_venta);
    }

    public function test_el_total_lo_calcula_el_servidor(): void
    {
        // RN-09: el cliente no puede imponer el total (500×2 + 750 = 1750).
        $this->post('/ventas', [
            'total' => 1,
            'id_tipo_pago' => 1,
            'lineas' => [
                ['id_producto' => $this->cafe->id, 'cantidad' => 2],
                ['id_producto' => $this->empanada->id, 'cantidad' => 1],
            ],
        ]);

        $this->assertSame('1750.00', Venta::sole()->total);
    }

    public function test_la_linea_guarda_el_precio_del_momento_de_la_venta(): void
    {
        // RN-11
        $this->post('/ventas', [
            'id_tipo_pago' => 1,
            'lineas' => [['id_producto' => $this->cafe->id, 'cantidad' => 1]],
        ]);

        $this->cafe->update(['precio' => 900]);

        $this->assertSame('500.00', VentaProducto::sole()->precio);
        $this->assertSame('500.00', Venta::sole()->total);
    }

    public function test_sin_cliente_la_venta_queda_como_cliente_anonimo(): void
    {
        // RN-07
        $this->post('/ventas', [
            'nombre_cliente' => '   ',
            'id_tipo_pago' => 1,
            'lineas' => [['id_producto' => $this->cafe->id, 'cantidad' => 1]],
        ]);

        $this->assertSame('Cliente Anónimo', Venta::sole()->nombre_cliente);
    }

    public function test_la_forma_de_pago_es_obligatoria(): void
    {
        // RN-06
        $this->post('/ventas', [
            'lineas' => [['id_producto' => $this->cafe->id, 'cantidad' => 1]],
        ])->assertSessionHasErrors('id_tipo_pago');

        $this->assertSame(0, Venta::count());
    }

    public function test_no_se_guarda_una_venta_sin_productos(): void
    {
        $this->post('/ventas', ['id_tipo_pago' => 1, 'lineas' => []])
            ->assertSessionHasErrors('lineas');

        $this->assertSame(0, Venta::count());
    }

    public function test_no_se_admiten_cantidades_menores_a_uno(): void
    {
        // RN-10
        $this->post('/ventas', [
            'id_tipo_pago' => 1,
            'lineas' => [['id_producto' => $this->cafe->id, 'cantidad' => 0]],
        ])->assertSessionHasErrors('lineas.0.cantidad');

        $this->assertSame(0, Venta::count());
    }

    public function test_eliminar_una_venta_borra_sus_lineas(): void
    {
        // RF-22 / RN-13
        $this->post('/ventas', [
            'id_tipo_pago' => 1,
            'lineas' => [['id_producto' => $this->cafe->id, 'cantidad' => 3]],
        ]);

        $venta = Venta::sole();

        $this->delete("/ventas/{$venta->id}")->assertRedirect('/ventas');

        $this->assertSame(0, Venta::count());
        $this->assertSame(0, VentaProducto::count());
    }

    public function test_el_ticket_muestra_el_detalle_de_la_venta(): void
    {
        // RF-17 / CU-09
        $this->post('/ventas', [
            'nombre_cliente' => 'Ana',
            'id_tipo_pago' => 2,
            'lineas' => [['id_producto' => $this->empanada->id, 'cantidad' => 2]],
        ]);

        $venta = Venta::sole();

        // Reimpresión desde el historial: no debe autoimprimirse.
        $this->get("/ventas/{$venta->id}/ticket")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Ventas/Ticket')
            ->where('autoImprimir', false)
            ->where('venta.nombre_cliente', 'Ana')
            ->where('venta.tipo_pago.nombre', 'Sinpe')
            ->where('venta.total', '1500.00')
            ->has('venta.lineas', 1)
            ->where('venta.lineas.0.producto.nombre', 'EMPANADA'));

        // Venta recién guardada: se manda a imprimir sola (RF-18).
        $this->get("/ventas/{$venta->id}/ticket?nueva=1")
            ->assertInertia(fn (AssertableInertia $page) => $page->where('autoImprimir', true));
    }

    public function test_el_reporte_consolida_totales_por_pago_y_por_producto(): void
    {
        // RF-23 / RF-24 / RF-25
        $this->post('/ventas', [
            'id_tipo_pago' => 1,
            'lineas' => [['id_producto' => $this->cafe->id, 'cantidad' => 2]],
        ]);
        $this->post('/ventas', [
            'id_tipo_pago' => 2,
            'lineas' => [['id_producto' => $this->empanada->id, 'cantidad' => 3]],
        ]);

        $this->get('/totales')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Totales/Index')
            ->where('totalGeneral', 3250)
            ->where('cantidadVentas', 2)
            ->where('porFormaPago.0.nombre', 'Efectivo')
            ->where('porFormaPago.0.monto', 1000)
            ->where('porFormaPago.0.ventas', 1)
            ->where('porFormaPago.1.nombre', 'Sinpe')
            ->where('porFormaPago.1.monto', 2250)
            // RN-16: de mayor a menor monto.
            ->where('porProducto.0.nombre', 'EMPANADA')
            ->where('porProducto.0.cantidad', 3)
            ->where('porProducto.1.nombre', 'CAFE'));
    }
}
