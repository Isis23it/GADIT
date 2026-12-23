<?php

use App\Http\Controllers\DescargaAdjuntoController;
use App\Livewire\Auth\IniciarSesion;
use App\Livewire\Auth\MiPerfil;
use App\Livewire\Auth\OlvideMiContrasena;
use App\Livewire\Auth\RestablecerContrasena;
use App\Livewire\Catalogos\Categorias;
use App\Livewire\Catalogos\Clientes;
use App\Livewire\Catalogos\Cuentas;
use App\Livewire\Dinero\EstadoCuenta;
use App\Livewire\Catalogos\Personas;
use App\Livewire\Catalogos\Proveedores;
use App\Livewire\Catalogos\Proyectos;
use App\Livewire\Cobros\ComplementosPendientes;
use App\Livewire\Cobros\ListaCobros;
use App\Livewire\Contratos\DetalleContrato;
use App\Livewire\Contratos\FormularioContrato;
use App\Livewire\Contratos\ListaContratos;
use App\Livewire\Facturas\DetalleFactura;
use App\Livewire\Facturas\FormularioFactura;
use App\Livewire\Facturas\ListaFacturas;
use App\Livewire\Gastos\FormularioGasto;
use App\Livewire\Gastos\ListaGastos;
use App\Livewire\Tablero\Tablero;
use App\Livewire\Usuarios\Usuarios;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\Cuenta;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proveedor;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Autenticación (solo invitados)
Route::middleware('guest')->group(function () {
    Route::livewire('/iniciar-sesion', IniciarSesion::class)->name('login');
    Route::livewire('/olvide-mi-contrasena', OlvideMiContrasena::class)->name('password.request');
    Route::livewire('/restablecer-contrasena/{token}', RestablecerContrasena::class)->name('password.reset');
});

// Cierre de sesión (RF-12)
Route::post('/cerrar-sesion', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

// Raíz redirige al tablero (o al login si no está autenticado)
Route::get('/', fn () => redirect()->route('tablero'))->middleware('auth');

// Pantallas internas (requieren sesión)
Route::middleware('auth')->group(function () {
    Route::livewire('/tablero', Tablero::class)->name('tablero');
    Route::livewire('/perfil', MiPerfil::class)->name('perfil');
    Route::livewire('/clientes', Clientes::class)->name('clientes')->middleware('can:viewAny,'.Cliente::class);
    Route::livewire('/proyectos', Proyectos::class)->name('proyectos')->middleware('can:viewAny,'.Proyecto::class);
    Route::livewire('/proveedores', Proveedores::class)->name('proveedores')->middleware('can:viewAny,'.Proveedor::class);
    Route::livewire('/personas', Personas::class)->name('personas')->middleware('can:viewAny,'.Persona::class);
    Route::livewire('/categorias', Categorias::class)->name('categorias')->middleware('can:viewAny,'.Categoria::class);
    Route::livewire('/cuentas', Cuentas::class)->name('cuentas')->middleware('can:viewAny,'.Cuenta::class);
    Route::livewire('/cuentas/{cuenta}/estado', EstadoCuenta::class)->name('cuentas.estado')->middleware('can:view,cuenta');
    Route::livewire('/contratos', ListaContratos::class)->name('contratos')->middleware('can:viewAny,'.Contrato::class);
    Route::livewire('/contratos/crear', FormularioContrato::class)->name('contratos.crear')->middleware('can:create,'.Contrato::class);
    Route::livewire('/contratos/{contrato}', DetalleContrato::class)->name('contratos.ver')->middleware('can:view,contrato');
    Route::livewire('/contratos/{contrato}/editar', FormularioContrato::class)->name('contratos.editar')->middleware('can:update,contrato');
    Route::livewire('/contratos/{contrato}/adenda', FormularioContrato::class)->name('contratos.adenda')->middleware('can:create,'.Contrato::class);
    Route::livewire('/facturas', ListaFacturas::class)->name('facturas')->middleware('can:viewAny,'.Factura::class);
    Route::livewire('/facturas/crear', FormularioFactura::class)->name('facturas.crear')->middleware('can:create,'.Factura::class);
    Route::livewire('/facturas/{factura}', DetalleFactura::class)->name('facturas.ver')->middleware('can:view,factura');
    Route::livewire('/facturas/{factura}/editar', FormularioFactura::class)->name('facturas.editar')->middleware('can:update,factura');
    Route::livewire('/cobros', ListaCobros::class)->name('cobros')->middleware('can:viewAny,'.Cobro::class);
    Route::livewire('/complementos-pendientes', ComplementosPendientes::class)->name('complementos-pendientes')->middleware('can:viewAny,'.Cobro::class);
    Route::livewire('/gastos', ListaGastos::class)->name('gastos')->middleware('can:viewAny,'.Gasto::class);
    Route::livewire('/gastos/crear', FormularioGasto::class)->name('gastos.crear')->middleware('can:create,'.Gasto::class);
    Route::livewire('/gastos/{gasto}/editar', FormularioGasto::class)->name('gastos.editar')->middleware('can:update,gasto');
    Route::livewire('/usuarios', Usuarios::class)->name('usuarios')->middleware('can:viewAny,'.Usuario::class);

    // RF-34 / SEG-08: adjuntos privados servidos por controlador con política del padre
    Route::get('/adjuntos/{adjunto}', DescargaAdjuntoController::class)->name('adjuntos.descargar');
});
