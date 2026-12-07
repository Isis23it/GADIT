<?php

/*
|--------------------------------------------------------------------------
| Tablas de traducción del importador (sección 15 del TDD).
|
| Las claves `categorias` y `responsables` usan la etiqueta normalizada
| (espacios recortados/colapsados, mayúsculas, acentos intactos) como
| índice, igual que hace el importador antes de buscar (IMP-09, IMP-10).
|
| Para agregar soporte a un Excel futuro con una etiqueta nueva:
|   - Si mapea a una categoría existente: añadir clave en `categorias`.
|   - Si la categoría no existe: crear en BD + añadir en `categorias`.
|   - Si hay un responsable nuevo: añadir en `responsables`.
|--------------------------------------------------------------------------
*/

return [

    /*
    |----------------------------------------------------------------------
    | Cuenta bancaria de CONCENTRADO  (IMP-19)
    |----------------------------------------------------------------------
    */
    'cuenta_concentrado' => 'Banco del Bajío (GADIT)',

    /*
    |----------------------------------------------------------------------
    | Responsable → cuenta  (IMP-10)
    |
    | Columna G del Excel (normalizada) → nombre exacto de la cuenta en BD.
    | Las variantes SP/PRE GPE/CAJA GPE no son cuentas distintas; IMP-10
    | deja la variante original en observaciones para no perder el origen.
    |----------------------------------------------------------------------
    */
    'responsables' => [
        'ALEJANDRA' => 'Caja Alejandra',
        'SP ALEJANDRA' => 'Caja Alejandra',
        'BAJIO' => 'Banco del Bajío (GADIT)',
        'ALFREDO' => 'Alfredo (intermediario)',
        'GPE' => 'Caja GPE',
        'PRE GPE' => 'Caja GPE',
        'CAJA GPE' => 'Caja GPE',
        'SP GPE' => 'Caja GPE',
    ],

    /*
    |----------------------------------------------------------------------
    | Entregas de utilidad → beneficiario  (IMP-11)
    |
    | El concepto normalizado EMPIEZA CON la clave → nombre de persona socio.
    | «UTILIDAD ALEJANDDRA» es un error de dedo del Excel que se preserva.
    |----------------------------------------------------------------------
    */
    'socios_utilidad' => [
        'UTILIDAD ALVARO' => 'Álvaro',
        'UTILIDAD ALEJANDDRA' => 'Alejandra',
        'UTILIDAD ALEJANDRA' => 'Alejandra',
        'UTILIDAD JAVIER' => 'Javier',
        'UTILIDAD GPE' => 'GPE',
    ],

    /*
    |----------------------------------------------------------------------
    | Contratos de CONCENTRADO  (IMP-16)
    |
    | Clave = texto de columna C (recortado). La adenda referencia a su
    | padre por la misma clave que ese contrato usa como índice.
    |----------------------------------------------------------------------
    */
    'contratos' => [
        '4506816475' => [
            'cliente' => 'IBERDROLA BAJIO',
            'proyecto' => 'Pavimentación camino de acceso',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => '4506816475',
            'concepto' => 'PAVIMENTACIÓN CAMINO DE ACCESO',
        ],
        '4506813047' => [
            'cliente' => 'IBERDROLA CENTRO',
            'proyecto' => 'Caseta',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => '4506813047',
            'concepto' => 'CASETA',
        ],
        '4506893670' => [
            'cliente' => 'IBERDROLA BAJIO',
            'proyecto' => 'Renta de maquinaria',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => '4506893670',
            'concepto' => 'RENTA MAQUINARIA',
        ],
        '00494' => [
            'cliente' => 'SOLARIG',
            'proyecto' => 'Solarig',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => '00494',
            'concepto' => 'SOLARIG',
        ],
        'DC-PR-479_IN-DI-CA-PG-02-R01' => [
            'cliente' => 'EOSOL ENERGY',
            'proyecto' => 'Eosol Energy',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => 'DC-PR-479_IN-DI-CA-PG-02-R01',
            'concepto' => 'EOSOL ENERGY',
        ],
        'CAMINOS SLP' => [
            'cliente' => 'PEREN',
            'proyecto' => 'Caminos SLP',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => null,
            'concepto' => 'CAMINOS SLP (PEREN)',
        ],
        '4506816475 ADENDA' => [
            'cliente' => 'IBERDROLA BAJIO',
            'proyecto' => 'Pavimentación camino de acceso',
            'tipo' => 'adenda',
            'padre' => '4506816475',
            'pedido' => '4506816475',
            'concepto' => 'ADENDA PAVIMENTACIÓN CAMINO DE ACCESO',
        ],
        'VIAJES' => [
            'cliente' => 'SOLARIG',
            'proyecto' => 'Solarig',
            'tipo' => 'contrato',
            'padre' => null,
            'pedido' => null,
            'concepto' => 'VIAJES (SOLARIG)',
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Etiquetas del Excel → categoría del sistema  (IMP-09, Apéndice A)
    |
    | 137 etiquetas con regla explícita. Las 22 sin regla van a VARIOS
    | automáticamente (IMP-09); no aparecen aquí.
    |----------------------------------------------------------------------
    */
    'categorias' => [
        // ── obra ─────────────────────────────────────────────────────────
        'CONCRETO' => 'CONCRETO',
        'AGREGADOS CONCRETO' => 'CONCRETO',

        'MAQUINARIA' => 'MAQUINARIA',
        'MAQUINA PELADORA' => 'MAQUINARIA',
        'CORTADORA' => 'MAQUINARIA',

        'BASE' => 'MATERIALES DE OBRA',
        'GONDOLAS' => 'MATERIALES DE OBRA',
        'MALLA' => 'MATERIALES DE OBRA',
        'MONTENES' => 'MATERIALES DE OBRA',
        'PINTURA' => 'MATERIALES DE OBRA',
        'PASAJUNTAS' => 'MATERIALES DE OBRA',
        'VIELETAS' => 'MATERIALES DE OBRA',
        'CIMBRA' => 'MATERIALES DE OBRA',
        'CURACRETO' => 'MATERIALES DE OBRA',
        'SILLETAS' => 'MATERIALES DE OBRA',
        'SILLETA' => 'MATERIALES DE OBRA',
        'TUBOS' => 'MATERIALES DE OBRA',
        'EPOXINE' => 'MATERIALES DE OBRA',
        'ESMALTE' => 'MATERIALES DE OBRA',
        'DESMOLDANTE' => 'MATERIALES DE OBRA',
        'CEMENTO' => 'MATERIALES DE OBRA',
        'SIKAFLU' => 'MATERIALES DE OBRA',
        'GAVIONES' => 'MATERIALES DE OBRA',
        'BLOCK' => 'MATERIALES DE OBRA',
        'SILICONES' => 'MATERIALES DE OBRA',
        'TAPA' => 'MATERIALES DE OBRA',
        'TAPONES' => 'MATERIALES DE OBRA',
        'CANASTILLA' => 'MATERIALES DE OBRA',
        'ENCADENAMIENTO' => 'MATERIALES DE OBRA',
        'MATERIAL' => 'MATERIALES DE OBRA',
        'BOTON' => 'MATERIALES DE OBRA',
        'CUÑA' => 'MATERIALES DE OBRA',
        'VIBORERAS' => 'MATERIALES DE OBRA',
        'BIDONES' => 'MATERIALES DE OBRA',

        'FERRETERIA' => 'FERRETERIA',
        'ACCESORIOS' => 'FERRETERIA',
        'GRASA' => 'FERRETERIA',
        'BROCHAS' => 'FERRETERIA',
        'HERRAMIENTA' => 'FERRETERIA',
        'EXTENSION' => 'FERRETERIA',
        'LAMPARA' => 'FERRETERIA',
        'CARRETILLAS' => 'FERRETERIA',
        'GENERADOR' => 'FERRETERIA',
        'MOTOBOMBA' => 'FERRETERIA',
        'BOMBA' => 'FERRETERIA',
        'HIDROLAVADORA' => 'FERRETERIA',

        'LABORATORIO' => 'LABORATORIO',

        'TOPOGRAFIA' => 'TOPOGRAFIA',
        'TOPOGRAFO' => 'TOPOGRAFIA',
        'NIVEL' => 'TOPOGRAFIA',
        'PLANOS' => 'TOPOGRAFIA',

        'AGUA PIPA' => 'AGUA Y PIPAS',
        'PIPA' => 'AGUA Y PIPAS',
        'AGUA' => 'AGUA Y PIPAS',

        'FLETE' => 'FLETES Y REMOLQUES',
        'REMOLQUE' => 'FLETES Y REMOLQUES',
        'ENVIO' => 'FLETES Y REMOLQUES',
        'CAMIONES SOLARIG' => 'FLETES Y REMOLQUES',

        'EQUIPO DE SEGURIDAD' => 'EQUIPO DE SEGURIDAD',
        'EQUIPO SEGURIDAD' => 'EQUIPO DE SEGURIDAD',
        'SEGURISTA' => 'EQUIPO DE SEGURIDAD',
        'DC3' => 'EQUIPO DE SEGURIDAD',
        'ALCOHOLIMENTRO' => 'EQUIPO DE SEGURIDAD',
        'TERMOMETRO' => 'EQUIPO DE SEGURIDAD',
        'GUANTES' => 'EQUIPO DE SEGURIDAD',
        'CERTIFICADOS' => 'EQUIPO DE SEGURIDAD',

        'BAÑOS' => 'SERVICIOS DE OBRA',
        'TRABAJOS NOCTURNOS' => 'SERVICIOS DE OBRA',
        'TRAB NOC' => 'SERVICIOS DE OBRA',
        'HERRERO' => 'SERVICIOS DE OBRA',
        'HERRERIA' => 'SERVICIOS DE OBRA',
        'FONTANERO' => 'SERVICIOS DE OBRA',
        'OPERADOR' => 'SERVICIOS DE OBRA',
        'SUPERVISOR' => 'SERVICIOS DE OBRA',
        'AUXILIAR' => 'SERVICIOS DE OBRA',
        'TALACHA' => 'SERVICIOS DE OBRA',
        'PARCHAR' => 'SERVICIOS DE OBRA',
        'REPARACION' => 'SERVICIOS DE OBRA',

        // ── nomina ───────────────────────────────────────────────────────
        'NOMINA' => 'NOMINA',
        'FINIQUITO' => 'FINIQUITOS',

        // ── impuestos ─────────────────────────────────────────────────────
        'SAT' => 'SAT',
        'IMSS' => 'IMSS',
        'ISR' => 'ISR',
        'ISN' => 'ISN',
        // IVA no tiene etiquetas en el Excel (Apéndice A: 0 partidas)

        // ── comisiones ───────────────────────────────────────────────────
        'COMISION' => 'COMISIONES',
        'COMISIONES' => 'COMISIONES',
        'ALFREDO' => 'COMISION INTERMEDIARIO',

        // ── reparto_utilidad ─────────────────────────────────────────────
        'UTILIDAD' => 'UTILIDAD',

        // ── financiamiento ───────────────────────────────────────────────
        'INTERESES' => 'INTERESES',
        'TRAMITE' => 'TRAMITES Y COMISIONES DE PRESTAMO',
        'APERTURA DE CUENTA' => 'TRAMITES Y COMISIONES DE PRESTAMO',

        // ── logistica ────────────────────────────────────────────────────
        'COMBUSTIBLE' => 'COMBUSTIBLE',
        'DIESEL' => 'COMBUSTIBLE',

        'CASETA' => 'CASETAS',
        'CASETAS' => 'CASETAS',

        'VEHICULO' => 'VEHICULOS',
        'VEHICULOS' => 'VEHICULOS',
        'CAMIONETAS' => 'VEHICULOS',
        'LLANTAS' => 'VEHICULOS',
        'BALATAS' => 'VEHICULOS',
        'ACEITE' => 'VEHICULOS',
        'LUBRICANTE' => 'VEHICULOS',
        'AUTOZONE' => 'VEHICULOS',
        'LAVADO CAMIONETA' => 'VEHICULOS',
        'ESTACIONAMIENTO' => 'VEHICULOS',
        'LICENCIA' => 'VEHICULOS',

        'VIATICOS' => 'VIATICOS',
        'HOSPEDAJE' => 'VIATICOS',
        'ALIMENTOS' => 'VIATICOS',
        'COMIDAS' => 'VIATICOS',
        'DESAYUNO' => 'VIATICOS',
        'CANASTA' => 'VIATICOS',
        'SALCHICHAS' => 'VIATICOS',
        'POSADA' => 'VIATICOS',
        'TRANSPORTE' => 'VIATICOS',
        'AVIONES' => 'VIATICOS',

        // ── administracion ───────────────────────────────────────────────
        'ADMON' => 'ADMINISTRACION',
        'OFICINA' => 'ADMINISTRACION',
        'PAPELERIA' => 'ADMINISTRACION',
        'TINTAS' => 'ADMINISTRACION',
        'LIMPIEZA' => 'ADMINISTRACION',
        'SERVICIOS' => 'ADMINISTRACION',
        'FARMACIA' => 'ADMINISTRACION',

        'WEB' => 'SISTEMAS Y SERVICIOS',
        'CONTPAQ' => 'SISTEMAS Y SERVICIOS',
        'INTERNET' => 'SISTEMAS Y SERVICIOS',
        'TELEFONO' => 'SISTEMAS Y SERVICIOS',
        'TARJETAS' => 'SISTEMAS Y SERVICIOS',
        'LAP' => 'SISTEMAS Y SERVICIOS',
        'CIF' => 'SISTEMAS Y SERVICIOS',

        'FIANZA' => 'FIANZAS Y SEGUROS',
        'FIANZAS' => 'FIANZAS Y SEGUROS',
        'SEGURO' => 'FIANZAS Y SEGUROS',

        'RENTA' => 'RENTAS',
        'RENTAS' => 'RENTAS',

        // ── otros ────────────────────────────────────────────────────────
        'APOYO' => 'APOYOS',
        'VARIOS' => 'VARIOS',
    ],

    /*
    |----------------------------------------------------------------------
    | Categorías requeridas en BD  (IMP-01)
    |
    | Lista canónica de los 32 nombres que deben existir antes de importar.
    | IVA no tiene etiquetas en el Excel pero sí debe existir en catálogo.
    | Mantener sincronizado con el Apéndice A del TDD.
    |----------------------------------------------------------------------
    */
    'categorias_requeridas' => [
        // obra
        'CONCRETO',
        'MAQUINARIA',
        'MATERIALES DE OBRA',
        'FERRETERIA',
        'LABORATORIO',
        'TOPOGRAFIA',
        'AGUA Y PIPAS',
        'FLETES Y REMOLQUES',
        'EQUIPO DE SEGURIDAD',
        'SERVICIOS DE OBRA',
        // nomina
        'NOMINA',
        'FINIQUITOS',
        // impuestos
        'SAT',
        'IMSS',
        'ISR',
        'ISN',
        'IVA',
        // comisiones
        'COMISIONES',
        'COMISION INTERMEDIARIO',
        // reparto_utilidad
        'UTILIDAD',
        // financiamiento
        'INTERESES',
        'TRAMITES Y COMISIONES DE PRESTAMO',
        // logistica
        'COMBUSTIBLE',
        'CASETAS',
        'VEHICULOS',
        'VIATICOS',
        // administracion
        'ADMINISTRACION',
        'SISTEMAS Y SERVICIOS',
        'FIANZAS Y SEGUROS',
        'RENTAS',
        // otros
        'APOYOS',
        'VARIOS',
    ],

];
