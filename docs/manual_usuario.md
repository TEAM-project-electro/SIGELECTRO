# Manual de Usuario — SIG Electrocentro S. A.

## Actualización operativa del 04/11/2026

El Administrador dispone de **Usuarios** y **Objetivos** en la navegación. Puede crear/editar usuarios, sus perfiles y credenciales; la clave nueva es opcional al editar. Desactivar exige una justificación de 5 a 200 caracteres. No se permite desactivar ni degradar al último Administrador activo. El usuario desactivado pierde acceso en su siguiente petición.

La edición de proyecto, hito y corte conserva la revisión que estaba abierta. Si otra operación la cambia, se rechaza el guardado: vuelva a cargar y revise los datos antes de reenviar. Nunca se sobrescribe el cambio ajeno silenciosamente. La revisión es global; puede ser necesario recargar aunque el cambio afecte otro proyecto.

El origen **DW** respeta los mismos filtros y fechas que el operativo. En corte común, carecer de un corte financiero exacto excluye solo las finanzas, sin ocultar el proyecto ni sus hitos. En último reporte se utiliza el máximo reporte de cada proyecto que no supera la fecha límite. Revise la advertencia de DW desactualizado y ejecute ETL con perfil Administrador antes de comparar.

Power BI sigue preparado parcialmente; las cifras SQL esperadas no son evidencia de ejecución DAX.

**Sistema de Información Gerencial para el Seguimiento de la Cartera de Gobierno Digital**  
**Organización:** Electrocentro S. A. (Cartera PGD 2023–2026, 19 proyectos por S/ 10,819,550.00)  
**Fecha de Publicación:** 4 de noviembre de 2026  
**Versión:** 1.0 (Entrega Académica - Gate G4)

---

## 1. Introducción y Propósito del Sistema

El **SIG Electrocentro** es una plataforma web gerencial diseñada para supervisar, controlar y analizar el progreso físico y presupuestal de la cartera de proyectos del Plan de Gobierno Digital (PGD) de Electrocentro S. A.

El sistema garantiza:
1. **Trazabilidad inmutable:** Todo cambio en fechas, montos o estados queda registrado en una bitácora auditada con actor técnico y motivo obligatorio.
2. **Consistencia de negocio:** Reglas estrictas en base de datos impiden gastos mayores al presupuesto adjudicado (R1), retrocesos en gasto devengado (R2) y cierres de proyectos con hitos pendientes (R3).
3. **Visión temporal dual:** Permite evaluar la cartera a una fecha de corte común para comités directivos (`CORTE_COMUN`) o mediante el estado más reciente de cada proyecto para supervisión operativa (`ULTIMO_REPORTE_POR_PROYECTO`).
4. **Analítica y Exportación Segura:** Tablero interactivo con conmutación en caliente entre base relacional y Data Warehouse, reportes imprimibles en A4 y exportaciones CSV neutralizadas contra inyecciones maliciosas.

### Cómo moverse en las pantallas (30/12/2026)

- **Ventanas:** crear y editar proyectos, hitos, cortes, riesgos, objetivos y usuarios se hace en una ventana sobre la misma página. Si falta un dato, la ventana no se cierra y marca el campo por corregir.
- **Iconos de acción:** en cada tabla, el ojo muestra la ficha, el lápiz edita y el tacho elimina. Al pasar el cursor aparece el nombre de la acción.
- **Confirmaciones:** antes de eliminar, cerrar, anular o desactivar, el sistema pregunta si está seguro. **Cancelar** no cambia nada.
- **Asistente:** el botón redondo de la esquina inferior derecha abre el chat en cualquier página.
- **Celular y tableta:** en el celular las tablas se muestran como tarjetas. En la tableta los iconos de acción quedan fijos a la derecha.

---

## 2. Perfiles de Usuario y Credenciales Iniciales

El acceso al sistema está controlado por roles y políticas estrictas a nivel de servidor:

| Perfil | Usuario | Acceso | Rol y Responsabilidad Principal |
| :--- | :--- | :--- | :--- |
| **Administrador** | `msalas` | `Clave privada asignada localmente` | Gestión global de cartera, reapertura de proyectos, auditoría y ejecución ETL. |
| **Responsable Titular** | `aquispe` | `Clave privada asignada localmente` | Registro de avances presupuestales y cierre de hitos en sus proyectos asignados. |
| **Responsable Delegado** | `lrojas` | `Clave privada asignada localmente` | Actualización técnica de proyectos alternos bajo su jefatura. |
| **Perfil Consulta** | `cgarcia` | `Clave privada asignada localmente` | Visualización ejecutiva, tablero gerencial, exportación CSV e impresión. |

> [!NOTE]
> Las contraseñas se almacenan mediante algoritmos `bcrypt` seguros en MariaDB 10.11. El sistema aplica bloqueo temporal por fuerza bruta tras 5 intentos fallidos consecutivos.

---

### Ingreso y recuperación de contraseña

- El icono del ojo muestra u oculta la contraseña escrita.
- Si olvidó su contraseña, pulse **¿Olvidó su contraseña?** y escriba su usuario. El Administrador ve el pedido en **Usuarios**, confirma quién lo pide y genera un enlace. El enlace vence en 60 minutos y sirve una sola vez; con él, la persona elige su nueva contraseña.
- El sistema no envía correos, porque las cuentas no guardan una dirección. El Administrador entrega el enlace por el medio que ambos usen.
- Si el único Administrador olvida su contraseña, el operador del servidor ejecuta `php artisan sig:cambiar-clave msalas`.

---

## 3. Guía Operativa por Perfil

### 3.1 Perfil Consulta (Auditoría y Directivos)
El perfil de Consulta tiene acceso de solo lectura orientado a la supervisión estratégica:

1. **Catálogo de Cartera (`/proyectos`):**
   - Visualice la lista completa de los 19 proyectos de la cartera del PGD.
   - Aplique filtros rápidos por estado (`En curso`, `Pendiente`, `Cerrado`) o por área responsable.
   - Pulse el nombre del proyecto o el icono del ojo para abrir su ficha. Las pestañas separan cronograma, presupuesto, valor ganado, riesgos, compras, beneficios, documentos e historial.

2. **Tablero Gerencial de Control (`/tablero`):**
   - **4 Tarjetas de KPIs Principales:**
     - *Avance Físico Ponderado de Cartera:* Porcentaje promedio de hitos de línea base concluidos.
     - *Presupuesto Planificado vs Gasto Acumulado:* Comparativa consolidada de importes ejecutados.
     - *Desviación Presupuestal Global:* Diferencia porcentual entre lo planificado y lo gastado.
     - *Proyectos con Retraso:* Cantidad y porcentaje de proyectos activos con hitos vencidos.
   - **Filtros:** fecha de corte, estado, objetivo y responsable. Se aplican solos al elegirlos.
   - **Opciones de cálculo:** no filtran proyectos, definen cómo se calculan los indicadores.
     - *Fecha común:* Todos los proyectos en la misma fecha (ej. 30/06/2024).
     - *Último reporte:* Toma el corte más reciente de cada proyecto individualmente.
     - *Base operativa:* Datos registrados en este momento (`seguimiento_gd`).
     - *Data Mart:* Copia para análisis (`dw_seguimiento_gd`), según su última carga.
   - **Gráficos interactivos:** avance de hitos, proyectos por estado, plan y gasto por proyecto, evolución e inversión por objetivo. Al pulsar un estado o un objetivo se filtra todo el tablero.
   - **Panel de Alertas de Cronograma (RF08):**
     - Semáforo de advertencia para hitos vencidos no cerrados y proyectos con sobregasto.

3. **Exportación de Reportes (`/reportes`):**
   - Antes de generar se eligen los proyectos, el contenido (indicadores, objetivos, detalle, hitos vencidos, riesgos), el título, las observaciones y el formato.
   - **Vista Imprimible / Guardar PDF (`/reportes/imprimir`):** Documento A4, horizontal o vertical, en blanco y negro o a color, con ficha de datos, indicadores, cartera por estado, tablas numeradas con totales y número de página. El título, el contenido y las observaciones se eligen antes de generarlo.
   - **Descarga CSV (`/reportes/csv`):** Archivo delimitado por comas con codificación UTF-8 y marca BOM para compatibilidad directa con Microsoft Excel en español.

---

### 3.2 Perfil Responsable de Proyecto (`aquispe`, `lrojas`)
El responsable tiene autorización de edición exclusiva sobre los proyectos asignados a su persona:

1. **Actualización de Hitos de Proyecto:**
   - Ingrese a la ficha de su proyecto asignado (ej. `010 - Servicio Software Factory (FONAFE 5)`).
   - En la pestaña **Cronograma**, pulse el lápiz del hito.
   - Para concluir un hito:
     - Ingrese la **Fecha de Cierre** real y la referencia documental de evidencia (ej. `Acta de Conformidad N° 014-2024-TIC`).
   - Para modificar la **Línea Base** (fecha prevista o inclusión):
     - El sistema exigirá obligatoriamente un **Motivo Justificado**. Si no se provee motivo, la transacción será rechazada por el servidor.

2. **Registro de Cortes Presupuestales (`/proyectos/{id}/avances/crear`):**
   - Seleccione la fecha del nuevo corte de seguimiento.
   - Ingrese el *Presupuesto Planificado Acumulado* y el *Gasto Devengado Acumulado*.
   - **Reglas Validadas en Base de Datos:**
     - *Regla R1:* Ningún corte puede superar el monto adjudicado total de cada proyecto (la cartera completa suma S/ 10,819,550.00).
     - *Regla R2:* El gasto acumulado no puede ser menor al del corte cronológico anterior (monotonicidad devengada).
     - El sistema detectará intentos de crear dos cortes en la misma fecha para el mismo proyecto.

3. **Restricción de Acceso Cruzado:**
   - Si un responsable intenta editar o agregar avances a un proyecto asignado a otro titular (ej. Luis Rojas intentando editar un proyecto de Ana Quispe), el servidor responderá automáticamente con `403 Forbidden`.

---

### 3.3 Perfil Administrador (`msalas`)
El administrador posee privilegios gerenciales ampliados para la gobernanza del sistema:

1. **Gestión de Cartera:**
   - Alta de nuevos proyectos en la cartera y reasignación de responsables titulares.
   - **Cierre de Proyecto (Regla R3):**
     - Un proyecto solo puede marcarse como `Cerrado` si cuenta con hitos de línea base y **todos ellos se encuentran concluidos**. El intento de cerrar con hitos abiertos es bloqueado a nivel de base de datos.
   - **Reapertura de Proyecto Cerrado:**
     - El administrador puede reabrir un proyecto cerrado siempre que ingrese un **Motivo de Reapertura** formal. La acción queda registrada en `bitacora_motivo`.

2. **Registro de cambios (`/auditoria`):**
   - Registro cronológico inmutable de todas las mutaciones realizadas en la cartera.
   - Filtros de auditoría por:
     - Actor o responsable.
     - Tabla auditada (`proyecto`, `hito`, `avance_presupuestal`).
     - Tipo de cambio (creación, modificación o eliminación).
     - Rango de fechas.
   - Inspección detallada del valor anterior (`valor_anterior`) versus el nuevo valor (`valor_nuevo`).
   - La bitácora tiene privilegios de `SELECT` e `INSERT` únicamente; cualquier intento de `UPDATE` o `DELETE` es abortado por el motor MariaDB.

3. **Administración del Data Warehouse y ETL:**
   - Desde el Tablero Gerencial o mediante el comando de consola `php artisan etl:cargar`, el administrador puede refrescar las tablas dimensionales.
   - El panel muestra la fecha del último refresco, la cantidad de filas cargadas y el tiempo de respuesta.

4. **Compras de Odoo (`/abastecimiento/importar`):**
   - Se abre desde **Proyectos → Compras de Odoo**, o desde la pestaña Compras de un proyecto.
   - **Sincronizar con Odoo** lee las órdenes confirmadas y muestra cuáles son nuevas, cuáles cambiaron y cuáles hay que corregir. Nada se guarda hasta pulsar **Guardar**.
   - Cada compra se une a su proyecto por el código `PROYGD-005`, escrito en Odoo en la descripción de la línea, en el documento de origen o en la referencia del proveedor. Si falta, la línea se aparta con el aviso y las demás sí se pueden guardar.
   - La pestaña **Compras** del proyecto muestra la condición de pago, el porcentaje recibido, la entrega prevista y cada documento de recepción de Inventario (por ejemplo `WH/IN/00001`), con las entregas parciales y devoluciones. Una compra con saldo y fecha vencida aparece como **Entrega atrasada**.
   - Una orden cancelada o borrada en Odoo se avisa, pero no se borra del SIG. Un importe en otra moneda no se guarda, porque el SIG trabaja en soles.
   - **Probar conexión** indica qué falla: Odoo apagado, clave incorrecta, base inexistente o falta de permiso.
   - Si Odoo no responde, la carga por CSV sigue disponible en **Respaldo**.

---

## 4. Interpretación Correcta de los KPIs Gerenciales

Para una evaluación analítica rigurosa, el personal gerencial debe aplicar los siguientes criterios de interpretación:

### 4.1 Avance Físico Ponderado
- **Cálculo:** Proporción de hitos de la línea base completados sobre el total de hitos programados en línea base.
- **Criterio de borde:** Si un hito vence exactamente el mismo día del corte, **no** se considera retrasado. Solo se marca con retraso a partir del día calendario siguiente sin cierre.

### 4.2 Desviación Presupuestal
$$\text{Desviación (\%)} = \frac{\text{Gasto Acumulado} - \text{Presupuesto Planificado}}{\text{Presupuesto Planificado}} \times 100$$

> [!WARNING]
> **Advertencia de Negocio sobre Desviación Negativa:**  
> Cuando el gasto acumulado es menor al planificado ($\text{Desviación} < 0$), **no debe asumirse como un ahorro económico consolidado**. En la gestión pública y de gobierno digital, una desviación negativa suele representar un **desfase temporal en el devengado**, atrasos en los procesos de contratación o demoras en la emisión de actas de conformidad de proveedores.

### 4.3 Modalidades Temporales del Tablero
1. **Modalidad `CORTE_COMUN`:**
   - Aplica un filtro de corte unificado a toda la cartera (ejemplo: corte trimestral al 30 de junio de 2024).
   - Proporciona una imagen estricta y comparable para comités directivos.
   - Si un proyecto no registró avance a dicha fecha, se presenta como *Sin datos a la fecha*.

2. **Modalidad `ULTIMO_REPORTE_POR_PROYECTO`:**
   - Toma el último corte reportado de cada proyecto de forma independiente.
   - Refleja el estado operativo más fresco disponible, ideal para el seguimiento diario de la oficina de proyectos (PMO).

---

## 5. Prevención de Errores y Mensajes del Sistema

- **«Error de Concurrencia Optimista»:** Ocurre cuando dos usuarios intentan modificar el mismo proyecto simultáneamente. El sistema protege la integridad de los datos solicitando recargar la página para revisar los cambios más recientes.
- **«Regla R1 / R2 Violada»:** Indica que el importe ingresado no respeta el presupuesto total adjudicado o que se intentó registrar un gasto menor al del período anterior.
- **«Motivo Obligatorio»:** Recuerda que la modificación de líneas base y reapertura de proyectos exige una justificación escrita para fines de auditoría.


### Acceso privado desde la corrección de seguridad (06/11/2026)
En una instalación nueva, `scripts/instalar.ps1` ejecuta `php artisan sig:inicializar` después de migrar. El comando solicita dos veces una contraseña privada para `msalas`, sin mostrarla ni guardarla en archivos o argumentos. Debe tener entre 12 y 72 bytes. No hay contraseñas predeterminadas públicas. El administrador asigna contraseñas privadas a las demás cuentas desde **Usuarios** antes de entregarlas.

Repetir la inicialización o la siembra conserva las cuentas existentes, incluidas claves, perfil, estado y datos editados. Las claves públicas anteriores quedan rechazadas en el login y no pueden volver a asignarse desde Usuarios. En una instalación anterior, el operador debe ejecutar desde `sistema/`: `php artisan sig:cambiar-clave msalas` (y repetir con los demás usuarios que necesiten renovación). El comando pide la contraseña sin mostrarla; conserva perfil/estado y audita el cambio. No escriba contraseñas en argumentos o en el repositorio. Ejecutar `db:seed` directamente en una base nueva genera claves aleatorias no entregadas; utilice el flujo de inicialización interactiva para disponer del acceso administrador.

La sonda pública `/salud` devuelve únicamente `estado` y HTTP 200/503. Los detalles de errores quedan en el registro del servidor.
