# Cotización «Seguro de hogar» — Prueba técnica Builder UX

Formulario de cotización reutilizable (multimarca por tokens) que guarda cada lead en una Data Extension de Marketing Cloud y genera un enlace de pago, sin perder ni duplicar leads y sin exponer credenciales ni datos personales.

Stack: **PHP 8.1+ sin dependencias** (sin Composer), HTML, CSS con variables y JavaScript sin librerías. Marketing Cloud y la pasarela de pago son la API simulada de Mockoon.

## Cómo correrlo

Requisitos: PHP 8.1 o superior con la extensión `curl` (viene en XAMPP), y Mockoon.

1. Levantar la API simulada: abrir `builder-ux-mock.json` en Mockoon e iniciar (queda en `http://localhost:3001`).
2. Configurar las variables de entorno:
   ```
   cp .env.example .env
   ```
   Completar `MC_CLIENT_ID` y `MC_CLIENT_SECRET` con las credenciales de prueba.
3. Iniciar el servidor:
   ```
   php -S localhost:8000 -t public
   ```
4. Abrir:
   - Seguros Bolívar: http://localhost:8000/?marca=seguros-bolivar
   - Jelpit: http://localhost:8000/?marca=jelpit

Con XAMPP también funciona en `http://localhost/prueba-builder-ux/public/`; el `.htaccess` de la raíz bloquea todo lo que no sea `public/`.

## Estructura

```
public/                      ← lo único expuesto en la web
  index.php                  página de ejemplo que usa el componente
  api/cotizar.php            ÚNICO endpoint que llama el navegador
  css/cotizacion.css         estilos del componente (solo usan var(--token))
  tokens/<marca>.css         tokens de cada marca
  js/cotizacion.js           validación, estados y envío
src/
  vistas/formulario-cotizacion.php   el componente (HTML)
  Validador.php              validación del servidor (lista blanca)
  McClient.php               token en caché + guardado en la DE con reintentos
  PagoClient.php             enlace de pago con tiempo máximo
  Lead.php                   referencia de la cotización y fila de la Data Extension
  Log.php                    logs sin datos personales
  Marcas.php, Catalogos.php  marcas, ciudades y tipos de documento (una sola fuente)
data/                        caché del token y logs (no se sube al repositorio)
```

## Flujo

1. El navegador valida y envía los datos a `api/cotizar.php` con un token CSRF.
2. El servidor valida de nuevo y asigna una referencia (`COT-AAAAMMDD-XXXXXXXX`).
3. Obtiene el token de Marketing Cloud (en caché, se renueva 60 s antes de vencer) y guarda la fila con `rowset`. Es un upsert por `TipoDocumento` + `NumeroDocumento`: si la misma persona cotiza otra vez, su fila se actualiza y no se duplica.
4. Si se guardó, pide el enlace de pago con la referencia y devuelve la URL para redirigir.

## Manejo de fallos

| Falla | Qué hace el sistema | Qué ve el usuario |
| --- | --- | --- |
| Token vencido (401) | Pide un token nuevo y reintenta una vez | Nada; continúa normal |
| Data Extension 503 o sin respuesta | Reintenta 2 veces (1 s y 2 s) | Nada si se recupera |
| Data Extension sigue caída | No continúa al pago; los datos siguen en el formulario | "Nuestro sistema está ocupado… inténtalo de nuevo en unos minutos" |
| Data Extension rechaza (400) | No reintenta; registra el error | Mensaje con la referencia para contactar soporte |
| Pasarela tarda (8 s) | Espera hasta 15 s | Estado "cargando" con mensaje |
| Pasarela no responde (>15 s o 5xx) | El lead ya está guardado | "Tu cotización quedó guardada… inténtalo de nuevo" |
| Pago rechazado (422) | El lead ya está guardado | "La pasarela rechazó… puedes intentarlo de nuevo" |
| La misma persona cotiza otra vez | Upsert por documento en la DE | Su fila se actualiza, sin duplicados |

## Seguridad y datos personales

- Credenciales solo en variables de entorno (`.env` fuera del repositorio). El navegador nunca recibe tokens.
- Validación por lista blanca en el servidor y salida HTML escapada.
- CSRF, verificación de origen, cookie de sesión `HttpOnly` y `SameSite=Strict`, y Content-Security-Policy.
- Logs sin cédula, teléfono ni correo (solo eventos, estados HTTP y referencia), con enmascaramiento automático como red de seguridad.
- El servidor no guarda datos personales: los envía a la DE y solo deja en disco la caché del token y los logs.
- Solo se redirige a URLs de pago del dominio de la pasarela.

## Agregar una marca

1. Copiar `public/tokens/jelpit.css` como `public/tokens/<nueva-marca>.css` y cambiar los valores (no los nombres).
2. Agregar la marca en `src/Marcas.php`.

## Probar los errores con Mockoon

Las fallas dependen del número de petición de cada ruta (reiniciar Mockoon pone el contador en 0):

- Guardar en la DE: 401 en las peticiones que terminan en 0 o 5; 503 en las que terminan en 7.
- Enlace de pago: 422 en las que terminan en 4 u 8; demora de 8 s en las que terminan en 3, 6 o 9.
- Marketing Cloud caído: detener Mockoon antes de enviar; el formulario muestra el mensaje para intentar de nuevo.

## Supuestos

- Ciudades: Bogotá, Cali y Medellín (definidas por el equipo evaluador).
- No se entregó Figma ni tokens: los valores se tomaron de piezas existentes de cada marca y se verificó el contraste de accesibilidad.
- La autorización de datos es obligatoria: se valida en el navegador y en el servidor; en la DE se registra `AutorizacionDatos` y `FechaCreacion` (hora en que se recibió la cotización).
- El componente es reutilizable para cualquier marca (ver «Agregar una marca»).
- La integración de pago solo crea el enlace; la confirmación del pago queda fuera del alcance.
