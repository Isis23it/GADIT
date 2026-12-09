# Acta de simulacro — GAD-85

**Fecha:** 08/12/2026  
**Archivo:** Gastos GOG.xlsx  
**SHA-256:** `bb71d70f13fc51413814a604d0b9e15fdeb5892dd84d07809461cca66f56d060`  
**Modo:** `gadit:importar-excel --simular`  
**Resultado:** Sin errores — no se guardaron cambios

## Cifras de control (TDD §15)

| Cifra | Esperado | Obtenido | ✓/✗ |
|---|---|---|---|
| Gastos importados | 964 partidas | 964 (905 GADIT + 59 GADIT 2) | ✓ |
| Total GADIT | $15,901,989.14 | $15,901,989.14 | ✓ |
| Total GADIT 2 | $186,233.05 | $186,233.05 | ✓ |
| Total global | $16,088,222.19 | $16,088,222.19 | ✓ |
| Rango GADIT | 31/01/2024 — 04/04/2025 | 2024-01-31 — 2025-04-04 | ✓ |
| Rango GADIT 2 | 13/03/2025 — 30/05/2025 | 2025-03-13 — 2025-05-30 | ✓ |
| Sin importe | 2 (filas 906 y 909) | 2 (filas 906 y 909) | ✓ |
| Partida sin número | 1 (fila 469) | 1 (fila 469) | ✓ |
| Grupos idénticos | 17 grupos | 17 grupos | ✓ |
| Notas responsable original | 121 | 121 | ✓ |
| Contratos | 8, $17,929,419.87 | 8, $17,929,419.87 | ✓ |
| Facturas | 12, $17,089,286.07 | 12, $17,089,286.07 | ✓ |
| Cobros | 11, $16,789,286.07 | 11, $16,789,286.07 | ✓ |
| IVA cobrado | $2,686,285.77 | $2,686,285.77 | ✓ |
| Beneficiarios (4 socios × $450,000) | 4 | 4 | ✓ |

## Autocomprobaciones IMP-19

Todas ✓ sin tolerancia:

- Suma GADIT vs TOTAL Excel: $15,901,989.14
- Suma GADIT 2 vs TOTAL Excel: $186,233.05
- Contratos CONCENTRADO: $17,929,419.87
- Subtotales facturas CONCENTRADO: $17,089,286.07
- Cobros CONCENTRADO: $16,789,286.07
- IVA cobrado CONCENTRADO: $2,686,285.77

## Observaciones para el dueño

Las siguientes 22 etiquetas de categoría no están en el mapeo de `config/importacion.php`
y sus **32 partidas** van a la categoría VARIOS con nota `[cat. original: ETIQUETA]` (IMP-09):

| Etiqueta | Partidas |
|---|---|
| UICEM | 3 |
| BAJIO | 3 |
| COMERCIAL | 3 |
| SANTIAGO | 2 |
| OVED | 2 |
| TOÑO | 2 |
| BONO | 2 |
| ALEJANDRO CASTELLANOS | 1 |
| EXTRA | 1 |
| PEDRO COLIN | 1 |
| DEUDA COLIN | 1 |
| DEPOSITO BB | 1 |
| GAS | 1 |
| CARBONES | 1 |
| ALEJANDRA | 1 |
| CM 201 | 1 |
| MALU | 1 |
| GTOS VARIOS | 1 |
| BOTELLAS | 1 |
| ALVARO | 1 |
| GUARDAGANADO | 1 |
| PRESTAMO | 1 |

Los **17 grupos de partidas idénticas** (misma fecha, importe, concepto y responsable)
suman 22 partidas de más por $27,315.69 aproximadamente. El dueño decide cuáles borrar
después de la importación real.

## Desglose por cuenta

| Cuenta | Partidas | Importe |
|---|---|---|
| Caja Alejandra | 671 | $4,738,712.23 |
| Banco del Bajío (GADIT) | 110 | $4,464,548.31 |
| Caja GPE | 152 | $1,426,047.72 |
| Alfredo (intermediario) | 31 | $5,458,913.93 |

## Desglose por grupo

| Grupo | Partidas | Importe |
|---|---|---|
| obra | 309 | $7,192,149.01 |
| comisiones | 29 | $2,858,795.73 |
| reparto_utilidad | 4 | $1,800,000.00 |
| nomina | 58 | $1,075,337.36 |
| impuestos | 46 | $923,642.17 |
| logistica | 357 | $960,391.54 |
| administracion | 93 | $553,719.65 |
| otros | 59 | $503,686.73 |
| financiamiento | 9 | $220,500.00 |
