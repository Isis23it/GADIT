# Criterios de aceptación — Hito 2

Generado para GAD-108 (2.0.1). Cada historia usa el formato de `plantilla-criterios-de-aceptacion.md`.

**Regla para el texto de los mensajes:** solo se citan entre «» los que el TDD sección 7 escribe
explícitamente. Los marcados _(pendiente TDD)_ deben añadirse al TDD antes de que la historia
pase a «Listo para desarrollo».

**Alerta de inconsistencia — tolerancia RN-16/RN-17:**
La regla dice «tolerancia de 0.01» (igual que RN-05, donde +0.01 se acepta) y la tarea 2.2.6
dice «exceso de 0.01 aceptado y de 0.02 rechazado». Sin embargo, el Apéndice B6 muestra un
pago de 8,000.01 con saldo 8,000.00 como **rechazado**. Resolver antes de empezar 2.2.3.
La misma ambigüedad aplica a RN-17 (préstamos, B11).

---

## 2.1.3 · Pantalla de Proveedores (GAD-116, RF-23)

**Como** capturista **quiero** dar de alta proveedores con sus días de crédito  
**para** registrar sus compras y saber cuánto se les debe.

**Referencias del TDD:** RF-23, RF-02, RN-24, sección 6, sección 10 (Puntos finos 2)

### Criterios de aceptación

- [ ] **Dado** admin o captura en `/proveedores` **cuando** creo un proveedor con nombre único
  **entonces** aparece en el listado con saldo por pagar en $0.00 y el aviso «Guardado».
- [ ] **Dado** capturista **cuando** intenta crear un proveedor cuyo nombre ya existe
  **entonces** aparece «Ya existe un registro con ese nombre» y no se guarda.
- [ ] **Dado** admin **cuando** intenta desactivar un proveedor con cuentas por pagar con saldo
  **entonces** el sistema no lo desactiva y muestra el motivo (RN-24).
  _(Texto exacto del mensaje pendiente de definir en TDD)_
- [ ] **Dado** usuario con rol consulta **cuando** entra a `/proveedores`
  **entonces** ve el listado pero no ve los botones de crear ni editar.
- [ ] **Dado** capturista **cuando** intenta crear un proveedor con días de crédito fuera del rango 0–365
  **entonces** el campo muestra el error. _(Texto pendiente de definir en TDD)_
- [ ] Funciona a 360 px y a 1,280 px, con teclado y foco visible.
- [ ] Rendimiento: no aplica (catálogo pequeño, < 500 registros esperados).
- [ ] Hay pruebas `it('RN-24: ...')` en `tests/Feature/Acciones` que verifican nombre único y
  el bloqueo de desactivación con saldo, y la suite completa pasa.

### Fuera de alcance

- Datos bancarios del proveedor (es 2.1.4).
- Cuentas por pagar (es 2.2.x).

### Evidencia al cerrar

- PR: #__
- Capturas (360 px y 1,280 px): _pendiente_
- QA hecho por: Alondra

---

## 2.1.4 · Datos bancarios (GAD-117, RF-24)

**Como** capturista **quiero** copiar la CLABE de un proveedor desde el sistema  
**para** pagarle sin volver a pedírsela.

**Referencias del TDD:** RF-24, RN-22, SEG-07, sección 6, sección 10 (Puntos finos 2), Apéndice D

### Criterios de aceptación

- [ ] **Dado** admin o captura en el detalle de un proveedor **cuando** ingreso una CLABE con
  dígito verificador válido (ejemplos del Apéndice D) y un banco de hasta 50 caracteres
  **entonces** se guarda cifrada y en la tabla aparece enmascarada (••••••••••••••1234).
- [ ] **Dado** capturista **cuando** ingresa una CLABE con dígito verificador inválido o con largo ≠ 18
  (ejemplos inválidos del Apéndice D, con espacios y guiones)
  **entonces** aparece el error bajo el campo y no se guarda.
  _(Texto exacto del mensaje pendiente de definir en TDD)_
- [ ] **Dado** capturista **cuando** ingresa un banco de 51 caracteres
  **entonces** el campo muestra el error. _(Texto pendiente de definir en TDD)_
- [ ] **Dado** admin o captura **cuando** hace clic en «Mostrar»
  **entonces** ve la CLABE completa y la aplicación registra en el log quién la mostró y cuándo,
  sin el valor (SEG-07).
- [ ] **Dado** usuario con rol consulta **cuando** ve el detalle de un proveedor
  **entonces** la CLABE siempre aparece enmascarada y no ve los botones «Mostrar» ni «Copiar».
- [ ] **Dado** capturista **cuando** marca una segunda CLABE del mismo proveedor como principal
  **entonces** la anterior pierde la marca en la misma transacción (RN-22).
- [ ] **Dado** capturista **cuando** intenta asociar la misma CLABE a un proveedor y a una persona
  **entonces** el sistema rechaza la operación (RN-22).
  _(Texto pendiente de definir en TDD)_
- [ ] **Dado** capturista en el campo `clabe_ultimos4`
  **entonces** solo contiene los 4 últimos dígitos; el valor guardado en la base no contiene los 18 dígitos completos.
- [ ] Funciona a 360 px y a 1,280 px. Los botones «Mostrar» y «Copiar» tienen foco visible.
- [ ] Rendimiento: no aplica.
- [ ] Hay pruebas `it('RN-22: ...')` y `it('SEG-07: ...')` que validan las CLABE del Apéndice D,
  el enmascarado y la escritura en log.

### Fuera de alcance

- Datos bancarios de Personas: mismo componente, misma historia.

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.2.4 · Cuentas por pagar: listado, formulario y detalle (GAD-122, RF-50)

**Como** dueño **quiero** ver cuánto le debo a cada proveedor y qué está vencido  
**para** decidir qué pagar primero.

**Referencias del TDD:** RF-50, RF-02, RF-08, RF-21, RN-16, RN-20, RN-24, sección 6

### Criterios de aceptación

- [ ] **Dado** admin en `/cuentas-por-pagar` **cuando** hay cuentas con saldo
  **entonces** el listado muestra las columnas de RF-50, el filtro «solo con saldo» está activo
  por defecto y el pie suma total, pagado y saldo de lo filtrado.
- [ ] **Dado** admin **cuando** crea una cuenta por pagar para un proveedor con 30 días de crédito
  y fecha de hoy **entonces** el vencimiento propuesto es hoy + 30 días y el IVA propuesto
  es el de `gadit.iva_default`.
- [ ] **Dado** admin **cuando** intenta cancelar una cuenta por pagar que ya tiene pagos activos
  **entonces** el sistema rechaza la acción (RN-16).
  _(Texto exacto del mensaje pendiente de definir en TDD)_
- [ ] **Dado** admin **cuando** intenta borrar una cuenta por pagar con pagos activos
  **entonces** el sistema rechaza el borrado (RN-20).
  _(Texto pendiente de definir en TDD)_
- [ ] **Dado** capturista **cuando** entra al detalle de una cuenta por pagar
  **entonces** ve totales, pagos y adjuntos (RF-08) pero no ve los botones de cancelar ni borrar.
- [ ] **Dado** pestaña «Cuentas por pagar» en el detalle del proyecto
  **entonces** muestra el listado filtrado por ese proyecto.
- [ ] **Dado** usuario con rol consulta **cuando** entra a `/cuentas-por-pagar`
  **entonces** ve el listado pero no ve botones de crear, editar ni cancelar.
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-01): el listado responde en 1 s o menos con 100,000 registros en la base.
- [ ] Hay pruebas `it('RN-16: ...')` y `it('RN-20: ...')` que verifican cancelación y borrado
  con pagos activos.

### Fuera de alcance

- «Registrar pago» y «Ver datos bancarios» desde el detalle (es 2.2.5).
- Historial de cambios (hito 3).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.2.5 · «Registrar pago» y «Ver datos bancarios» desde la cuenta por pagar (GAD-123, RF-50)

**Como** capturista **quiero** registrar el pago de una compra a crédito desde la propia cuenta  
**para** no capturar dos veces proveedor, proyecto e importe.

**Referencias del TDD:** RF-50, RF-30, RF-24, RF-86, RN-16, B6, sección 6

### Criterios de aceptación

- [ ] **Dado** admin o captura en el detalle de una cuenta con saldo **cuando** hace clic en
  «Registrar pago» **entonces** se abre el formulario de RF-30 con cuenta por pagar, proveedor,
  proyecto, importe igual al saldo y concepto «Pago a {proveedor}: {concepto}» ya completados.
- [ ] **Dado** capturista en el formulario de pago con saldo $8,000.00 (B6)
  **cuando** ingresa $8,000.02 (exceso de 0.02 sobre el saldo)
  **entonces** aparece «El pago excede el saldo de la cuenta por pagar ($8,000.00)» y no se guarda.
- [ ] **Dado** capturista en el mismo escenario B6 **cuando** ingresa $7,999.99 (saldo resultante 0.01 ≤ tolerancia)
  **entonces** el pago se acepta y la cuenta queda con situación «pagada».
- [ ] _(Alerta: definir en el TDD si un pago de exactamente saldo + 0.01 se acepta o se rechaza,
  ver inconsistencia entre RN-16, B6 y tarea 2.2.6 al inicio del documento)_
- [ ] **Dado** admin o captura en el detalle **cuando** hace clic en «Ver datos bancarios»
  **entonces** ve banco, titular y CLABE sin salir de la pantalla; consulta ve la CLABE enmascarada (RF-24).
- [ ] **Dado** capturista en el formulario de RF-30 **cuando** el gasto no tiene un proveedor que
  la requiera **entonces** el campo «Pago de cuenta por pagar» no aparece (RF-86).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento: no aplica (pantalla de detalle).
- [ ] Hay prueba `it('RN-16: ...')` que cubre el rechazo de B6 y la tolerancia con el texto exacto.

### Fuera de alcance

- Validaciones del formulario de gasto en general (ya cubiertas en 1.4.x).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.3.3 · Préstamos: listado y formulario (GAD-127, RF-51)

**Como** dueño **quiero** registrar el dinero que me prestan con su tasa y su vencimiento  
**para** saber cuánto debo.

**Referencias del TDD:** RF-51, RF-02, RN-17, PEN-04, sección 6

### Criterios de aceptación

- [ ] **Dado** admin en `/prestamos` **cuando** creo un préstamo con monto, acreedor, cuenta y fecha de vencimiento
  **entonces** aparece en el listado con capital pagado $0.00, saldo igual al monto y situación «vigente».
- [ ] **Dado** admin **cuando** crea un préstamo sin indicar el periodo de la tasa
  **entonces** `tasa_periodo` se propone «mensual» por defecto (PEN-04).
- [ ] **Dado** capturista **cuando** intenta entrar a `/prestamos`
  **entonces** recibe 403 (solo admin y consulta ven el menú, sección 6).
- [ ] **Dado** usuario con rol consulta **cuando** entra a `/prestamos`
  **entonces** ve el listado pero no ve botones de crear ni editar.
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-01): el listado responde en 1 s o menos.
- [ ] La suite pasa con pruebas `it('RN-17: ...')` en `tests/Feature/Acciones`.

### Fuera de alcance

- Pagos de capital e intereses (es 2.3.4).
- Aparición del préstamo en el estado de cuenta de su cuenta (se prueba en 2.3.5 con B11).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.3.4 · Detalle del préstamo: pagos de capital e intereses (GAD-128, RF-51)

**Como** administrador **quiero** registrar los abonos y los intereses de un préstamo en su detalle  
**para** ver el saldo real al momento.

**Referencias del TDD:** RF-51, RF-30, RF-86, RF-08, RN-17, B11

### Criterios de aceptación

- [ ] **Dado** admin en el detalle de un préstamo de $100,000.00 (B11)
  **cuando** registra pagos de capital de $40,000.00 y $25,000.00
  **entonces** capital pagado = $65,000.00, saldo de capital = $35,000.00.
- [ ] **Dado** admin **cuando** intenta registrar un pago de capital de $35,000.01 con saldo $35,000.00 (B11)
  **entonces** el pago se rechaza (RN-17).
  _(Texto exacto del mensaje pendiente de definir en TDD; ver alerta de tolerancia al inicio)_
- [ ] **Dado** admin **cuando** registra intereses de $3,000.00 y $2,000.00 (B11)
  **entonces** intereses pagados = $5,000.00 y el saldo de capital **no** cambia.
- [ ] **Dado** admin en el modal «Registrar interés o comisión» **cuando** abre el formulario de RF-30
  **entonces** el préstamo ya viene puesto y la categoría es del grupo `financiamiento` (RN-17).
- [ ] **Dado** admin en el formulario de gasto **cuando** la categoría NO es del grupo `financiamiento`
  **entonces** el campo «Préstamo» no aparece (RF-86).
- [ ] **Dado** admin en el detalle del préstamo
  **entonces** ve la sección de adjuntos (RF-08).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento: no aplica (detalle de un registro).
- [ ] Hay prueba `it('RN-17: ...')` que reproduce el escenario de B11.

### Fuera de alcance

- Aparición del préstamo en el estado de cuenta de su cuenta (se prueba en 2.3.5).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.4.3 · Traspasos: listado y modal (GAD-132, RF-52)

**Como** administrador **quiero** registrar cuando paso dinero de una cuenta a otra  
**para** que los saldos de las dos cuadren.

**Referencias del TDD:** RF-52, RF-02, RN-15, sección 6, B9

### Criterios de aceptación

- [ ] **Dado** admin **cuando** registra un traspaso de $100,000.00 con comisión de 2.5 % (B9)
  **entonces** se crea en la misma transacción un gasto de $2,500.00 de categoría
  `COMISION INTERMEDIARIO` ligado al traspaso, en la cuenta de tipo `intermediario`.
- [ ] **Dado** admin **cuando** intenta crear un traspaso con origen igual a destino
  **entonces** el sistema rechaza la operación (RN-15).
  _(Texto exacto del mensaje pendiente de definir en TDD)_
- [ ] **Dado** admin **cuando** intenta crear un traspaso con monto $0.00
  **entonces** el sistema lo rechaza (RN-15).
  _(Texto pendiente de definir en TDD)_
- [ ] **Dado** admin **cuando** borra el traspaso de B9
  **entonces** el gasto de comisión se borra en la misma transacción (RN-15).
- [ ] **Dado** admin en el modal **cuando** la comisión es 0
  **entonces** la casilla «Registrar comisión como gasto» aparece desmarcada y no se crea gasto.
- [ ] **Dado** capturista **cuando** intenta entrar a `/traspasos`
  **entonces** recibe 403 (sección 6).
- [ ] **Dado** consulta **cuando** entra a `/traspasos`
  **entonces** ve el listado pero no ve el botón de crear.
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-01): el listado responde en 1 s o menos.
- [ ] Hay prueba `it('RN-15: ...')` que reproduce B9 (cuenta del gasto con destino intermediario,
  con ambas cuentas y con ninguna) y verifica que editar/borrar el traspaso propaga el cambio al gasto.

### Fuera de alcance

- Estado de cuenta (es 2.4.4 y 2.4.5).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.4.5 · Pantalla del estado de cuenta (GAD-134, RF-53)

**Como** dueño **quiero** ver los movimientos de cada cuenta con su saldo acumulado  
**para** saber dónde está el dinero y conciliar con el banco.

**Referencias del TDD:** RF-53, RF-62, RN-14, sección 6, B5

### Criterios de aceptación

- [ ] **Dado** una cuenta con saldo inicial de $100,000.00 al 31/03/2025 y los movimientos de B5
  **cuando** abro su estado de cuenta sin filtro de fecha
  **entonces** el saldo acumulado final es $105,199.50 (B5: entradas 23,200.00, salidas 18,000.50).
- [ ] **Dado** el mismo escenario de B5 **cuando** el gasto del 31/03/2025 (misma fecha del saldo inicial)
  **entonces** ese movimiento **no** suma al saldo (solo suman los posteriores a `fecha_saldo_inicial`, RN-14).
- [ ] **Dado** una cuenta cuyo saldo acumulado cae por debajo de cero
  **entonces** la fila del saldo negativo se muestra en rojo (RN-14) y aparece en la alerta del tablero.
- [ ] **Dado** admin en el encabezado **cuando** cambia el saldo inicial
  **entonces** aparece el aviso de confirmación «Cambiar el saldo inicial o su fecha cambia el
  saldo actual de esta cuenta, que hoy es $X. ¿Continuar?» con los botones «Volver» y
  «Sí, cambiar el saldo y guardar» (RF-26, punto fino 3).
- [ ] **Dado** capturista **cuando** intenta entrar a `/cuentas/{id}/estado`
  **entonces** recibe 403 (solo admin y consulta, sección 6).
- [ ] **Dado** admin en el estado de cuenta **cuando** hace clic en «Exportar»
  **entonces** descarga el archivo en XLSX, CSV o PDF con los movimientos del periodo filtrado (RF-62).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-01): el estado de cuenta responde en 1 s o menos con 100,000 gastos en la base.
- [ ] Hay prueba `it('RN-14: ...')` que reproduce B5 y verifica que el movimiento de la fecha de corte no suma.

### Fuera de alcance

- Generación del PDF (depende de 2.7.4).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.5.4 · Pantalla de reparto: resumen, por socio y entregas (GAD-139, RF-54)

**Como** dueño **quiero** ver cuánto le toca a cada socio y cuánto ya recibió  
**para** saber cuánto falta entregar.

**Referencias del TDD:** RF-54, RN-18, RN-19, DEC-15, sección 6, B7, B8

### Criterios de aceptación

- [ ] **Dado** admin en `/reparto` **cuando** la importación de prueba está cargada (B8)
  **entonces** la tabla por socio muestra: Alejandra le corresponde $1,556,204.90 y por entregar $1,106,204.90;
  utilidad de caja $3,387,349.65 y utilidad antes del reparto $5,187,349.65 (B7, B8).
- [ ] **Dado** cualquier usuario en `/reparto`
  **entonces** siempre es visible el aviso «Utilidad de caja: no sustituye a la contabilidad» (DEC-15).
- [ ] **Dado** un socio al que se le ha entregado más de lo que le corresponde
  **entonces** la columna «Por entregar» muestra «Entregado de más» (RN-19).
- [ ] **Dado** admin **cuando** registra una entrega en el modal (socio, fecha, importe, cuenta, observaciones)
  **entonces** se crea un gasto de categoría `UTILIDAD` con el socio como beneficiario, sin proyecto (RN-19).
- [ ] **Dado** capturista **cuando** intenta entrar a `/reparto`
  **entonces** recibe 403 (sección 6).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-02): el tablero completo responde en 2 s o menos con 20 consultas o menos.
- [ ] Hay prueba `it('RN-19: ...')` que reproduce B8 y verifica «Entregado de más».

### Fuera de alcance

- Gestión de esquemas de reparto (es 2.5.5).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.5.5 · Esquemas de reparto con la suma en vivo (GAD-140, RF-54)

**Como** administrador **quiero** registrar un esquema nuevo de porcentajes y activarlo  
**para** que el reparto refleje el acuerdo de los socios.

**Referencias del TDD:** RF-54, RN-19, sección 6

### Criterios de aceptación

- [ ] **Dado** admin **cuando** ingresa un esquema cuyos porcentajes suman exactamente 100.00
  **entonces** puede guardarlo; la suma se muestra en vivo mientras escribe.
- [ ] **Dado** admin **cuando** ingresa un esquema con porcentajes que suman 99.99 o 100.01
  **entonces** el sistema rechaza la operación (RN-19).
  _(Texto exacto del mensaje pendiente de definir en TDD)_
- [ ] **Dado** admin **cuando** ingresa un porcentaje de 0 para un socio
  **entonces** el sistema rechaza la operación (RN-19).
  _(Texto pendiente de definir en TDD)_
- [ ] **Dado** admin **cuando** ingresa la misma persona dos veces en el mismo esquema
  **entonces** el sistema rechaza la operación (RN-19).
  _(Texto pendiente de definir en TDD)_
- [ ] **Dado** admin **cuando** activa un esquema nuevo
  **entonces** aparece el diálogo de confirmación «Cambiará lo que le corresponde a cada socio»
  y el esquema anterior se desactiva en la misma transacción (RN-19).
- [ ] **Dado** admin **cuando** edita los porcentajes del esquema vigente
  **entonces** aparece el mismo diálogo de confirmación y el cambio queda en la bitácora.
- [ ] **Dado** admin en la lista de esquemas
  **entonces** no hay botón de borrar, solo de desactivar (RN-19).
- [ ] **Dado** capturista **cuando** intenta entrar a `/reparto/esquemas`
  **entonces** recibe 403 (sección 6).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento: no aplica (catálogo muy pequeño).
- [ ] Hay pruebas `it('RN-19: ...')` que cubren esquemas de 99.99 y 100.01, porcentaje 0 y persona repetida.

### Fuera de alcance

- Esquemas por proyecto (no se usan en v1, RN-19).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.6.2 · Tarjetas y tablas de la versión completa del tablero (GAD-143, RF-60)

**Como** dueño **quiero** ver en una sola pantalla la utilidad, lo que debo y dónde está el dinero  
**para** dejar de abrir CONCENTRADO.

**Referencias del TDD:** RF-60, RF-81, RF-86, RN-14, RN-18, sección 6, sección 14, B7, B8

### Criterios de aceptación

- [ ] **Dado** admin en el tablero con la importación de prueba cargada
  **entonces** utilidad de caja = $3,387,349.65 y utilidad antes del reparto = $5,187,349.65 (B7, B8).
- [ ] **Dado** admin **cuando** hace clic en la tarjeta «Utilidad de caja»
  **entonces** abre el listado que explica la cifra.
- [ ] **Dado** admin **cuando** la tabla «Dónde está el dinero» muestra una cuenta con saldo negativo
  **entonces** la fila se muestra en rojo (RN-14).
- [ ] **Dado** capturista **cuando** intenta acceder directamente a la versión completa del tablero
  **entonces** recibe 403 (solo admin y consulta, sección 6, PEN-05).
- [ ] **Dado** capturista **cuando** usa el tablero
  **entonces** solo ve las tarjetas y tablas de la versión operativa (sección 14, RF-60).
- [ ] **Dado** admin en móvil (360 px) **cuando** abre el tablero completo
  **entonces** las tarjetas se muestran en una columna (RF-81).
- [ ] Rendimiento (RNF-02): el tablero completo responde en 2 s o menos con 20 consultas o menos.
- [ ] Hay prueba `it('RF-60: ...')` que verifica que captura recibe 403 en la versión completa y
  que la suite pasa.

### Fuera de alcance

- Alertas del tablero (es 2.6.3).
- Generación del PDF del tablero (depende de 2.7.4).

### Evidencia al cerrar

- PR: #__
- Capturas (360 px y 1,280 px): _pendiente_
- QA hecho por: Alondra

---

## 2.6.3 · Alertas completas del tablero (GAD-144, RF-60)

**Como** dueño **quiero** que el tablero me avise de cuentas en negativo, préstamos con saldo y pagos por vencer  
**para** actuar a tiempo.

**Referencias del TDD:** RF-60, RN-14, sección 14 (Alertas)

### Criterios de aceptación

- [ ] **Dado** admin en el tablero **cuando** hay cuentas por pagar vencidas
  **entonces** la alerta muestra el contador con enlace al listado filtrado.
- [ ] **Dado** admin **cuando** hay cuentas por pagar que vencen en los próximos 7 días
  **entonces** la alerta aparece también en la versión operativa (ambas versiones).
- [ ] **Dado** admin **cuando** no hay vencimientos ni negativos ni préstamos
  **entonces** todos los contadores de alerta se muestran en gris con valor 0.
- [ ] **Dado** admin **cuando** una cuenta tiene saldo negativo (calculado con RN-14)
  **entonces** la alerta «Cuentas con saldo negativo» muestra el contador en la versión completa.
- [ ] **Dado** admin **cuando** hay préstamos con saldo de capital > 0
  **entonces** la alerta «Préstamos con saldo» muestra el contador en la versión completa.
- [ ] **Dado** capturista **cuando** usa el tablero
  **entonces** solo ve las alertas de la versión operativa (vencidas y por vencer en 7 días).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-02): las alertas se calculan dentro del mismo límite de 2 s / 20 consultas.
- [ ] Hay prueba `it('RF-60: ...')` que verifica que los contadores se muestran en gris cuando valen 0.

### Fuera de alcance

- Alertas de gastos sin proyecto y sin comprobante (ya cubiertas en 1.6.x).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## 2.7.5 · Pantalla de reportes con filtros y exportación (GAD-150, RF-61)

**Como** dueño **quiero** sacar los reportes de gasto, antigüedad y rentabilidad con filtros  
**para** revisarlos con el contador.

**Referencias del TDD:** RF-61, RF-62, RF-01, RN-14, sección 6

### Criterios de aceptación

- [ ] **Dado** admin en `/reportes` **cuando** abre la pantalla
  **entonces** ve los diez reportes de RF-61, cada uno con sus filtros de URL y su botón «Exportar».
- [ ] **Dado** admin en la tabla de antigüedad de cuentas por pagar
  **entonces** la tabla muestra el subtotal por cubeta (Corriente, 1–30, 31–60, 61–90, >90 días).
- [ ] **Dado** admin en el reporte de rentabilidad
  **entonces** la tabla incluye la fila «sin proyecto / gasto general» (RIE-01).
- [ ] **Dado** capturista **cuando** solicita un reporte marcado como «Completo» (no «Op.») o su exportación
  **entonces** recibe 403 (sección 6).
- [ ] **Dado** admin **cuando** hace clic en «Exportar» en un reporte
  **entonces** descarga el archivo en XLSX, CSV o PDF con los datos filtrados (RF-62).
- [ ] Funciona a 360 px y a 1,280 px.
- [ ] Rendimiento (RNF-02): tablero y reportes responden en 2 s o menos con 20 consultas o menos;
  exportaciones de 20,000 filas en 30 s y máximo 256 MB.
- [ ] Hay prueba `it('RF-61: ...')` que verifica que captura recibe 403 en los reportes no operativos.

### Fuera de alcance

- Generación del PDF del estado de cuenta (depende de 2.7.4).
- Reporte de complementos pendientes (ya cubre 1.x).

### Evidencia al cerrar

- PR: #__
- Capturas: _pendiente_
- QA hecho por: Alondra

---

## Mensajes del TDD sección 7 citados en este documento

| Mensaje | Regla | Historia |
|---|---|---|
| «El pago excede el saldo de la cuenta por pagar ($X)» | RN-16 | 2.2.5 |
| «Entregado de más» | RN-19 | 2.5.4 |
| «Cambiará lo que le corresponde a cada socio» | RN-19 | 2.5.5 |
| «Ya existe un registro con ese nombre» | RN-24 | 2.1.3 |
| «Cambiar el saldo inicial o su fecha cambia el saldo actual de esta cuenta, que hoy es $X. ¿Continuar?» | RF-26 | 2.4.5 |
| «Utilidad de caja: no sustituye a la contabilidad» | DEC-15 | 2.5.4 |

## Mensajes pendientes de definir en el TDD

Deben añadirse a la sección 7 del TDD antes de que la historia pase a «Listo para desarrollo»:

| Historia | Regla | Situación que genera el mensaje |
|---|---|---|
| 2.1.3 | RN-24 | Proveedor con cuentas por pagar con saldo — desactivar bloqueado |
| 2.1.4 | RN-22 | CLABE con dígito verificador inválido |
| 2.1.4 | RN-22 | Banco de más de 50 caracteres |
| 2.1.4 | RN-22 | CLABE asociada a dos terceros |
| 2.2.4 | RN-16 | Cancelar cuenta con pagos activos |
| 2.2.4 | RN-20 | Borrar cuenta con pagos activos |
| 2.3.3 | RN-17 | Pago de capital que excede el saldo |
| 2.4.3 | RN-15 | Traspaso con origen igual a destino |
| 2.4.3 | RN-15 | Traspaso con monto $0.00 |
| 2.5.5 | RN-19 | Porcentajes que no suman 100.00 |
| 2.5.5 | RN-19 | Porcentaje igual a 0 |
| 2.5.5 | RN-19 | Persona repetida en el esquema |
