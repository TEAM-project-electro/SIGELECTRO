# Inventario y Trazabilidad de los Datos Iniciales

**Proyecto:** Sistema de Información Gerencial (SIG) - Electrocentro S. A.  
**Versión de los Datos:** Carga inicial 2023–2026 (19 proyectos del PGD)  
**Fecha de Validación:** 2026-11-03  
**Motor de Verificación:** MariaDB 10.11.11 (`seguimiento_gd`)  

---

**Origen de los datos:** los proyectos, montos y años provienen del PGD. Los hitos, cortes presupuestales, responsables, riesgos, calificaciones, compromisos, beneficios y compras fueron preparados por el equipo del proyecto para el curso. No son registros oficiales de Electrocentro S. A.

## 1. Resumen Ejecutivo de Datos Sembrados

| Entidad | Registros Sembrados | Verificación Canónica | Estado / Observación |
| :--- | :---: | :---: | :--- |
| **Objetivos GD (`objetivo_gd`)** | 6 | 6 objetivos PGD | Códigos `OGD 01` al `OGD 06` |
| **Responsables (`responsable`)** | 4 | 4 perfiles clave | 1 Administrador, 2 Responsables TIC, 1 Consulta |
| **Proyectos (`proyecto`)** | 19 | 19 proyectos PGD | Monto total: **S/ 10,819,550.00** exacto |
| **Hitos (`hito`)** | 26 | 25 LB + 1 Fuera LB | Permite validar oráculo de cálculo con hitos imprevistos |
| **Avances Presupuestales (`avance_presupuestal`)** | 24 | 24 cortes trimestrales | Verificación R1 y R2 cumplidas en cada corte |

---

## 2. Objetivos de Gobierno Digital (`objetivo_gd`)

| ID | Código | Descripción |
| :---: | :---: | :--- |
| 1 | `OGD 01` | Reforzar la cultura organizacional, con desarrollo de competencias en transformación/gobierno digital y de calidad de servicio, orientados a la mejora de la experiencia del ciudadano |
| 2 | `OGD 02` | Optimizar procesos, establecer políticas, procedimientos, metodologías y estándares |
| 3 | `OGD 03` | Fortalecer y modernizar la infraestructura tecnológica |
| 4 | `OGD 04` | Mejora continua del Sistema de Seguridad de la Información |
| 5 | `OGD 05` | Sistemas de información con datos de calidad para decidir |
| 6 | `OGD 06` | Implementar servicios digitales que permitan una experiencia satisfactoria en las interacciones con los ciudadanos y los grupos de interés |

---

## 3. Cuentas de Responsables y Credenciales Iniciales

> [!NOTE]
> Las contraseñas se almacenan mediante hashing seguro **bcrypt** (`Hash::make()` en Laravel). Prohibido el uso de SHA2 o contraseñas en texto plano.

| ID | Nombre Completo | Área | Perfil | Usuario | Acceso | Activo |
| :---: | :--- | :--- | :--- | :--- | :--- | :---: |
| 1 | Marta Salas | Planeamiento | `Administrador` | `msalas` | `Clave privada asignada localmente` | 1 |
| 2 | Ana Quispe | TIC | `Responsable` | `aquispe` | `Clave privada asignada localmente` | 1 |
| 3 | Luis Rojas | TIC | `Responsable` | `lrojas` | `Clave privada asignada localmente` | 1 |
| 4 | Carlos García | Comité de GD | `Consulta` | `cgarcia` | `Clave privada asignada localmente` | 1 |

---

## 4. Cartera de Proyectos PGD (`proyecto`)

| N.º | PGD | Nombre del Proyecto | Monto (S/) | Años | Estado | Objetivo | Responsable |
| :---: | :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| 1 | `001` | Remodelación de Data Center | S/ 200,000.00 | 2023–2024 | Pendiente | OGD 03 | Luis Rojas |
| 2 | `002` | Red de acceso Wifi Corporativo | S/ 250,000.00 | 2023–2024 | Pendiente | OGD 03 | Luis Rojas |
| 3 | `004` | Implementación Sistema Grabación de voz y gestión de incidencias | S/ 100,000.00 | 2023–2024 | Pendiente | OGD 05 | Ana Quispe |
| 4 | `005` | Equipos de ciberseguridad | S/ 500,000.00 | 2023–2024 | En curso | OGD 04 | Ana Quispe |
| 5 | `007` | Switches LAN e industriales para oficinas y subestaciones | S/ 450,000.00 | 2023–2024 | Pendiente | OGD 03 | Luis Rojas |
| 6 | `008` | Consola de gestión de equipos informáticos - Server | S/ 100,000.00 | 2023–2024 | Pendiente | OGD 04 | Luis Rojas |
| 7 | `010` | Servicio Software Factory (FONAFE 5) | S/ 2,383,550.00 | 2023–2026 | En curso | OGD 05 | Ana Quispe |
| 8 | `011` | Enlaces de fibra óptica en subestaciones | S/ 2,500,000.00 | 2023–2025 | En curso | OGD 03 | Luis Rojas |
| 9 | `013` | Implementación de SAP S/4 HANA | S/ 2,000,000.00 | 2023–2026 | En curso | OGD 06 | Luis Rojas |
| 10 | `014` | Actualización del marco de gobierno e incorporación del Comité de Gobierno Digital | S/ 120,000.00 | 2023–2023 | **Cerrado** | OGD 02 | Ana Quispe |
| 11 | `017` | Fortalecimiento de las competencias digitales del personal | S/ 300,000.00 | 2023–2026 | En curso | OGD 01 | Ana Quispe |
| 12 | `018` | Lanzar la estrategia digital de la entidad con los servidores públicos internos y medios externos | S/ 150,000.00 | 2023–2023 | Pendiente | OGD 01 | Ana Quispe |
| 13 | `019` | Implementar la página web DISTRILUZ en la Plataforma Digital Única del Estado Peruano GOB.PE | S/ 150,000.00 | 2023–2023 | Pendiente | OGD 05 | Ana Quispe |
| 14 | `020` | Transición al protocolo IPv6 | S/ 400,000.00 | 2023–2025 | En curso | OGD 03 | Luis Rojas |
| 15 | `021` | Incorporación de información geográfica de infraestructura eléctrica a la Plataforma Georreferenciada | S/ 96,000.00 | 2023–2023 | Pendiente | OGD 05 | Ana Quispe |
| 16 | `022` | Publicación de datos abiertos en la Plataforma Nacional de Datos Abiertos | S/ 108,000.00 | 2023–2023 | **Cerrado** | OGD 05 | Ana Quispe |
| 17 | `023` | Implementación y certificación del sistema de gestión de seguridad de la información (NTP ISO/IEC 27001:2014) | S/ 212,000.00 | 2023–2023 | **Cerrado** | OGD 04 | Ana Quispe |
| 18 | `024` | Mesa de partes digital integrada al sistema de gestión documental | S/ 100,000.00 | 2023–2023 | En curso | OGD 05 | Ana Quispe |
| 19 | `029` | Video vigilancia con tecnología IP y analítica para oficinas y subestaciones | S/ 700,000.00 | 2023–2024 | Pendiente | OGD 05 | Luis Rojas |
| **TOTAL** | — | **19 Proyectos de Cartera PGD** | **S/ 10,819,550.00** | — | **3 Cerrados / 7 En curso / 9 Pendientes** | — | — |

Los códigos, objetivos, montos y años se contrastaron el 30/12/2026 con el portafolio del Plan de Gobierno Digital 2023–2026 (p. 28). Los 9 proyectos pendientes (001, 002, 004, 007, 008, 018, 019, 021 y 029) no tienen hitos ni cortes registrados, porque el PGD no los publica y no se inventan. Por eso no intervienen en los porcentajes de avance, retraso y desviación.

---

## 5. Distribución de Hitos (`hito`)

- **Total:** 26 hitos.
- **En Línea Base (`en_linea_base = 1`):** 25 hitos procedentes de los planes operativos.
- **Hito Fuera de Línea Base (`en_linea_base = 0`):** 1 hito no previsto asignado a `005` (*"Atención extraordinaria por contingencia en datacenter"*), con fecha cierre 2024-05-15, evidenciando que el oráculo de avance calcula exclusivamente sobre hitos de línea base.
- **Hitos de Proyectos Cerrados (`014`, `022`, `023`):** Todos sus hitos de línea base están debidamente cerrados con fecha y evidencia, respetando la regla R3.

---

## 6. Cortes de Avance Presupuestal (`avance_presupuestal`)

- **Total de Cortes:** 24 registros trimestrales.
- **Consistencia Temporal:**
  - Los proyectos concluidos en 2023 (`014`, `022`, `023`) registran cortes a 2023-06-30 y 2023-12-31.
  - El proyecto `024` tiene su último corte registrado al 2024-06-30 para someter a prueba la comparación de modos (`CORTE_COMUN` vs `ULTIMO_REPORTE_POR_PROYECTO`).
  - Los restantes proyectos en curso (`005`, `010`, `011`, `013`, `017`, `020`) cuentan con corte consolidado al **2024-09-30**.
- **Reglas Validadas en Carga:**
  - `gasto_acumulado <= monto` (Regla R1).
  - `presupuesto_planificado <= monto` (Regla R1).
  - `gasto_acumulado(t) >= gasto_acumulado(t-1)` (Regla R2 de no decrecimiento cronológico).

---

## 7. Verificación de la Vista de Indicadores (`v_indicadores_proyecto`)

Ejecución directa sobre MariaDB 10.11:

```text
PGD  | Estado     | Últ. Reporte | Hitos LB | Vencidos | Presup. Plan   | Gasto Acum     | Desv. % | Retraso
005  | En curso   | 2024-09-30   | 1/3      | 2        | S/ 480,000.00  | S/ 450,000.00  |  -6.3%  | 1 (Sí)
010  | En curso   | 2024-09-30   | 2/3      | 0        | S/ 1,500,000.00| S/ 1,375,000.00|  -8.3%  | 0 (No)
011  | En curso   | 2024-09-30   | 1/1      | 0        | S/ 1,900,000.00| S/ 1,750,000.00|  -7.9%  | 0 (No)
013  | En curso   | 2024-09-30   | 2/4      | 1        | S/ 1,200,000.00| S/ 1,180,000.00|  -1.7%  | 1 (Sí)
014  | Cerrado    | 2023-12-31   | 2/2      | 0        | S/ 120,000.00  | S/ 112,000.00  |  -6.7%  | 0 (No)
017  | En curso   | 2024-09-30   | 2/3      | 0        | S/ 210,000.00  | S/ 196,000.00  |  -6.7%  | 0 (No)
020  | En curso   | 2024-09-30   | 2/3      | 0        | S/ 280,000.00  | S/ 254,500.00  |  -9.1%  | 0 (No)
022  | Cerrado    | 2023-12-31   | 2/2      | 0        | S/ 108,000.00  | S/ 102,000.00  |  -5.6%  | 0 (No)
023  | Cerrado    | 2023-12-31   | 2/2      | 0        | S/ 212,000.00  | S/ 205,000.00  |  -3.3%  | 0 (No)
024  | En curso   | 2024-06-30   | 1/2      | 1        | S/ 80,000.00   | S/ 76,000.00   |  -5.0%  | 1 (Sí)
```


### Acceso privado desde la corrección de seguridad (06/11/2026)
En una instalación nueva, `scripts/instalar.ps1` ejecuta `php artisan sig:inicializar` después de migrar. El comando solicita dos veces una contraseña privada para `msalas`, sin mostrarla ni guardarla en archivos o argumentos. Debe tener entre 12 y 72 bytes. No hay contraseñas predeterminadas públicas. El administrador asigna contraseñas privadas a las demás cuentas desde **Usuarios** antes de entregarlas.

Repetir la inicialización o la siembra conserva las cuentas existentes, incluidas claves, perfil, estado y datos editados. Las claves públicas anteriores quedan rechazadas en el login y no pueden volver a asignarse desde Usuarios. En una instalación anterior, el operador debe ejecutar desde `sistema/`: `php artisan sig:cambiar-clave msalas` (y repetir con los demás usuarios que necesiten renovación). El comando pide la contraseña sin mostrarla; conserva perfil/estado y audita el cambio. No escriba contraseñas en argumentos o en el repositorio. Ejecutar `db:seed` directamente en una base nueva genera claves aleatorias no entregadas; utilice el flujo de inicialización interactiva para disponer del acceso administrador.

La sonda pública `/salud` devuelve únicamente `estado` y HTTP 200/503. Los detalles de errores quedan en el registro del servidor.
