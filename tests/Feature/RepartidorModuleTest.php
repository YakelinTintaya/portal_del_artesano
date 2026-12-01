<?php

namespace Tests\Feature;

use App\Models\Conversacion;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RepartidorModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }
    /**
     * Verifica que el login con las 4 credenciales demo del Portal del Artesano redirige a sus respectivos paneles.
     */
    public function test_login_demo_cuentas_lovitgo_redirige_segun_rol(): void
    {
        // 1. Repartidor -> repartidor.dashboard
        $respRider = $this->post('/login', [
            'correo' => 'repartidor@portalartesano.pe',
            'password' => 'secret123',
        ]);
        $respRider->assertRedirect(route('repartidor.dashboard'));

        // 2. Tienda/Artesano -> artesano.dashboard
        $this->post('/logout');
        $respTienda = $this->post('/login', [
            'correo' => 'edwin@portalartesano.pe',
            'password' => 'secret123',
        ]);
        $respTienda->assertRedirect(route('artesano.dashboard'));

        // 3. Admin HUB -> admin.dashboard
        $this->post('/logout');
        $respAdmin = $this->post('/login', [
            'correo' => 'admin@portalartesano.pe',
            'password' => 'secret123',
        ]);
        $respAdmin->assertRedirect(route('admin.dashboard'));

        // 4. Cliente -> catalogo.index
        $this->post('/logout');
        $respCliente = $this->post('/login', [
            'correo' => 'turista@gmail.com',
            'password' => 'secret123',
        ]);
        $respCliente->assertRedirect(route('catalogo.index'));
    }

    /**
     * Verifica que el panel de control del repartidor carga correctamente con sus métricas y mapa.
     */
    public function test_dashboard_repartidor_carga_correctamente(): void
    {
        $rider = User::where('correo', 'repartidor@portalartesano.pe')->firstOrFail();

        $response = $this->actingAs($rider)->get(route('repartidor.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Reparto Express Cusco');
        $response->assertSee('Panel de Reparto');
        $response->assertSee('Radar de Viajes Disponibles');
    }

    /**
     * Verifica que un usuario con rol cliente no puede acceder al panel del repartidor (403).
     */
    public function test_cliente_no_puede_acceder_al_panel_de_repartidor(): void
    {
        $cliente = User::where('correo', 'turista@gmail.com')->firstOrFail();

        $response = $this->actingAs($cliente)->get(route('repartidor.dashboard'));

        $response->assertStatus(403);
    }

    /**
     * Verifica el ciclo de vida completo de un viaje (Aceptar -> PIN Recojo -> Entrega con Foto -> Cobro).
     */
    public function test_ciclo_completo_de_viaje_repartidor(): void
    {
        Storage::fake('public');

        $rider = User::where('correo', 'repartidor@portalartesano.pe')->firstOrFail();
        $perfilRider = Repartidor::where('user_id', $rider->id)->firstOrFail();
        $cliente = User::where('correo', 'turista@gmail.com')->firstOrFail();

        // 1. Crear pedido listo en taller con PIN
        $pedido = Pedido::create([
            'cliente_id' => $cliente->id,
            'repartidor_id' => null,
            'cant_producto' => 1,
            'direccion_envio' => 'Cuesta de San Blas 410, Cusco',
            'pais_destino' => 'Perú',
            'tipo_envio' => 'Local Express',
            'subtotal' => 120.00,
            'comision_curaduria_hub' => 18.00,
            'costo_envio' => 15.00,
            'total' => 153.00,
            'estado_pedido' => 'confirmado_artesano',
            'pin_recojo' => '7392',
            'codigo_seguimiento' => 'TEST-CYCLE-'.time(),
        ]);

        // Asegurar que el repartidor está libre antes de tomar
        Pedido::where('repartidor_id', $rider->id)
            ->whereNull('entregada_en')
            ->update(['entregada_en' => now()]);
        $perfilRider->update(['disponible' => true]);

        // 2. Repartidor toma el pedido
        $respTomar = $this->actingAs($rider)->post(route('repartidor.pedidos.tomar', $pedido->id));
        $respTomar->assertRedirect(route('repartidor.dashboard'));
        $respTomar->assertSessionHas('success');

        $pedido->refresh();
        $this->assertEquals($rider->id, $pedido->repartidor_id);
        $this->assertEquals('asignado_repartidor', $pedido->estado_pedido);
        $this->assertNotNull($pedido->asignada_en);

        // 3. Validar recojo en taller con PIN incorrecto (debe fallar)
        $respPinError = $this->actingAs($rider)->post(route('repartidor.pedidos.recojo', $pedido->id), [
            'pin' => '0000',
        ]);
        $respPinError->assertSessionHas('error');

        // 4. Validar recojo en taller con PIN correcto (debe pasar a 'en_camino')
        $respPinOk = $this->actingAs($rider)->post(route('repartidor.pedidos.recojo', $pedido->id), [
            'pin' => '7392',
        ]);
        $respPinOk->assertRedirect(route('repartidor.dashboard'));
        $respPinOk->assertSessionHas('success');

        $pedido->refresh();
        $this->assertEquals('en_camino', $pedido->estado_pedido);
        $this->assertNotNull($pedido->recogida_en);

        // 5. Finalizar entrega con evidencia fotográfica
        $gananciasPrevias = (float) $perfilRider->ganancias_acumuladas;
        $entregasPrevias = (int) $perfilRider->total_entregas;

        $fotoFake = UploadedFile::fake()->image('evidencia_entrega.jpg', 640, 480);

        $respEntrega = $this->actingAs($rider)->post(route('repartidor.pedidos.entregar', $pedido->id), [
            'prueba_foto' => $fotoFake,
        ]);

        $respEntrega->assertRedirect(route('repartidor.dashboard'));
        $respEntrega->assertSessionHas('success');

        $pedido->refresh();
        $perfilRider->refresh();

        $this->assertEquals('entregado', $pedido->estado_pedido);
        $this->assertNotNull($pedido->entregada_en);
        $this->assertNotNull($pedido->prueba_entrega_url);
        $this->assertTrue($perfilRider->disponible);
        $this->assertEquals($entregasPrevias + 1, $perfilRider->total_entregas);
        $this->assertEquals($gananciasPrevias + 15.00, (float) $perfilRider->ganancias_acumuladas);
    }

    /**
     * Verifica la actualización de telemetría GPS del repartidor.
     */
    public function test_telemetria_gps_actualiza_coordenadas(): void
    {
        $rider = User::where('correo', 'repartidor@portalartesano.pe')->firstOrFail();

        $response = $this->actingAs($rider)->postJson(route('repartidor.gps.actualizar'), [
            'latitud' => -13.5188,
            'longitud' => -71.9752,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $perfil = Repartidor::where('user_id', $rider->id)->firstOrFail();
        $this->assertEquals(-13.5188, (float) $perfil->latitud);
        $this->assertEquals(-71.9752, (float) $perfil->longitud);
    }

    /**
     * Verifica que el panel de administración del HUB muestra las comisiones (6% HUB, 10% Repartidores, 84% Artesanos)
     * y la sección de monitoreo de flota de repartidores.
     */
    public function test_admin_hub_muestra_metricas_6_10_84_y_monitoreo_flota_repartidores(): void
    {
        $admin = User::where('rol', 'admin_hub')->firstOrFail();

        $response = $this->actingAs($admin)->get('/admin-hub');

        $response->assertStatus(200);
        $response->assertSee('Comisiones HUB (6%)');
        $response->assertSee('Comisión Repartidores (10%)');
        $response->assertSee('Retribución a Artesanos (84%)');
        $response->assertSee('Flota de Repartidores');
        $response->assertSee('Monitoreo de Flota de Repartidores (Reparto Express Cusco)');
        $response->assertSee('Repartidor');
        $response->assertSee('Vehículo / Placa');
    }

    /**
     * Verifica el cálculo del split económico 84% artesano, 6% HUB y 10% repartidor en el modelo Producto.
     */
    public function test_modelo_producto_calcula_comisiones_6_10_84(): void
    {
        $producto = \App\Models\Producto::firstOrFail();
        $producto->en_oferta = false;
        $producto->precio = 100.00;

        $this->assertEquals(84.00, $producto->precio_artesano);
        $this->assertEquals(6.00, $producto->comision_hub);
        $this->assertEquals(10.00, $producto->comision_repartidor);
        $this->assertEquals(84, $producto->porcentaje_artesano);
        $this->assertEquals(6, $producto->porcentaje_hub);
        $this->assertEquals(10, $producto->porcentaje_repartidor);
    }

    /**
     * Verifica el flujo completo de Chat en Vivo entre Cliente y Repartidor y su visibilidad en el HUB.
     */
    public function test_chat_en_vivo_entre_cliente_y_repartidor(): void
    {
        $cliente = User::where('correo', 'turista@gmail.com')->firstOrFail();
        $rider = User::where('correo', 'repartidor@portalartesano.pe')->firstOrFail();
        $admin = User::where('rol', 'admin_hub')->firstOrFail();
        $intruso = User::factory()->create(['rol' => 'cliente']);

        $pedido = Pedido::create([
            'cliente_id' => $cliente->id,
            'repartidor_id' => $rider->id,
            'cant_producto' => 1,
            'direccion_envio' => 'Av. Sol 500, Cusco',
            'pais_destino' => 'Perú',
            'tipo_envio' => 'Local Express Cusco',
            'subtotal' => 150.00,
            'comision_curaduria_hub' => 9.00,
            'costo_envio' => 15.00,
            'total' => 174.00,
            'estado_pedido' => 'en_camino',
            'pin_recojo' => '7744',
            'codigo_seguimiento' => 'REP-CHAT-TEST01',
        ]);

        // 1. Cliente inicia conversación con su repartidor
        $iniciarResp = $this->actingAs($cliente)->post(route('chat.iniciar'), [
            'repartidor_id' => $rider->id,
            'pedido_id' => $pedido->id,
        ]);

        $conv = Conversacion::where('cliente_id', $cliente->id)
            ->where('repartidor_id', $rider->id)
            ->where('pedido_id', $pedido->id)
            ->firstOrFail();

        $iniciarResp->assertRedirect(route('chat.show', $conv->id));
        $this->assertEquals('cliente_repartidor', $conv->tipo);

        // 2. Cliente envía mensaje JSON
        $msgClienteResp = $this->actingAs($cliente)->postJson(route('chat.enviar', $conv->id), [
            'mensaje' => 'Hola, te espero en la puerta principal.',
        ]);
        $msgClienteResp->assertStatus(200)->assertJsonPath('status', 'success');

        // 3. Repartidor ve su bandeja y la sala de chat, y responde por JSON
        $this->actingAs($rider)->get(route('repartidor.dashboard'))
            ->assertStatus(200)
            ->assertSee('Bandeja con Clientes');

        $this->actingAs($rider)->get(route('chat.index'))
            ->assertStatus(200)
            ->assertSee($conv->asunto);

        $this->actingAs($rider)->get(route('chat.show', $conv->id))
            ->assertStatus(200)
            ->assertSee('Hola, te espero en la puerta principal.');

        $msgRiderResp = $this->actingAs($rider)->postJson(route('chat.enviar', $conv->id), [
            'mensaje' => 'Voy llegando en 2 minutos con el paquete.',
        ]);
        $msgRiderResp->assertStatus(200)->assertJsonPath('status', 'success');

        // 4. Tercero no autorizado recibe 403
        $this->actingAs($intruso)->postJson(route('chat.enviar', $conv->id), [
            'mensaje' => 'Mensaje no autorizado',
        ])->assertStatus(403);

        // 5. Admin HUB visualiza supervisión de chats sin error
        $this->actingAs($admin)->get(route('admin.chats.resumen'))
            ->assertStatus(200)
            ->assertSee('Reparto Express Cusco');
    }
}
