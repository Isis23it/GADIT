<?php

return [
    'iva_default' => '16.00',
    'paginacion' => 25,
    'tolerancia_saldo' => '0.01',
    'tolerancia_iva_cobro' => '0.05',

    // PEN-12: días desde el cobro a partir de los cuales un complemento pendiente se resalta. Vacío = sin resaltar.
    'complemento_alerta_dias' => null,

    // Catálogo SAT c_FormaPago más usado (RN-04): con PPD la forma es siempre 99.
    'formas_pago' => [
        '01' => 'Efectivo',
        '02' => 'Cheque nominativo',
        '03' => 'Transferencia electrónica de fondos',
        '04' => 'Tarjeta de crédito',
        '05' => 'Monedero electrónico',
        '06' => 'Dinero electrónico',
        '08' => 'Vales de despensa',
        '12' => 'Dación en pago',
        '13' => 'Pago por subrogación',
        '14' => 'Pago por consignación',
        '15' => 'Condonación',
        '17' => 'Compensación',
        '23' => 'Novación',
        '24' => 'Confusión',
        '25' => 'Remisión de deuda',
        '26' => 'Prescripción o caducidad',
        '27' => 'A satisfacción del acreedor',
        '28' => 'Tarjeta de débito',
        '29' => 'Tarjeta de servicios',
        '30' => 'Aplicación de anticipos',
        '31' => 'Intermediario pagos',
    ],

    'adjuntos' => [
        'max_kb' => 10240,
        'mimes' => ['pdf', 'xml', 'jpg', 'jpeg', 'png'],
        'max_por_registro' => 10,
    ],
];
