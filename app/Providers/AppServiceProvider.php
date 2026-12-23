<?php

namespace App\Providers;

use App\Models\Adjunto;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cobro;
use App\Models\Contrato;
use App\Models\ContratoAjuste;
use App\Models\Cuenta;
use App\Models\DatoBancario;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Persona;
use App\Models\Proveedor;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Policies\AdjuntoPolicy;
use App\Policies\CategoriaPolicy;
use App\Policies\ClientePolicy;
use App\Policies\CobroPolicy;
use App\Policies\ContratoAjustePolicy;
use App\Policies\ContratoPolicy;
use App\Policies\CuentaPolicy;
use App\Policies\DatoBancarioPolicy;
use App\Policies\FacturaPolicy;
use App\Policies\GastoPolicy;
use App\Policies\PersonaPolicy;
use App\Policies\ProveedorPolicy;
use App\Policies\ProyectoPolicy;
use App\Policies\UsuarioPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // RF-01 y RNF-01: sin consultas N+1; fuera de producción una carga perezosa lanza excepción.
        Model::preventLazyLoading(! $this->app->isProduction());

        // SEG-08: morph map estricto para adjuntos; lanza excepción si se usa una clave no registrada.
        // shortcut: solo modelos implementados; cada PR que añada entidad debe registrar su clave aquí.
        Relation::enforceMorphMap([
            'gasto' => Gasto::class,
            'factura' => Factura::class,
            'contrato' => Contrato::class,
        ]);

        Gate::policy(Usuario::class, UsuarioPolicy::class);
        Gate::policy(Gasto::class, GastoPolicy::class);
        Gate::policy(Adjunto::class, AdjuntoPolicy::class);
        Gate::policy(Cliente::class, ClientePolicy::class);
        Gate::policy(Proyecto::class, ProyectoPolicy::class);
        Gate::policy(Persona::class, PersonaPolicy::class);
        Gate::policy(Proveedor::class, ProveedorPolicy::class);
        Gate::policy(Categoria::class, CategoriaPolicy::class);
        Gate::policy(Cuenta::class, CuentaPolicy::class);
        Gate::policy(Contrato::class, ContratoPolicy::class);
        Gate::policy(ContratoAjuste::class, ContratoAjustePolicy::class);
        Gate::policy(Factura::class, FacturaPolicy::class);
        Gate::policy(Cobro::class, CobroPolicy::class);
        Gate::policy(Proveedor::class, ProveedorPolicy::class);
        Gate::policy(DatoBancario::class, DatoBancarioPolicy::class);
    }
}
