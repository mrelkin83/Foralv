# Lector de huella dactilar (DigitalPersona)

El registro de huella funciona hoy con **foto de la almohadilla**. La opción
"Lector de huella" está preparada pero desactivada (`HUELLA_LECTOR = 'ninguno'`)
hasta que se compre el aparato.

> Driver escrito según la documentación del WebSDK, pendiente de prueba con el aparato real.

## Cómo activarlo

1. **Instalar el DigitalPersona Lite Client** en el PC del mostrador (el que usa el lector).
   Debe estar en ejecución; el navegador habla con él por WebSocket local.
2. **Copiar los 2 archivos JS** del SDK (vienen con el U.are.U SDK / DigitalPersona Lite Client)
   a la carpeta `assets/vendor/digitalpersona/` en la raíz del sitio (junto a `index.php`;
   se crea si no existe), de modo que queden en:
   - `assets/vendor/digitalpersona/websdk.client.bundle.min.js`
   - `assets/vendor/digitalpersona/fingerprint.sdk.min.js`

   Se sirven como archivos estáticos, no hay que registrar rutas.
3. **Cambiar la constante** en `config/app.php`:

   ```php
   define('HUELLA_LECTOR', 'digitalpersona'); // 'ninguno' | 'digitalpersona'
   ```

   (Si la constante no existe, el sistema asume `'ninguno'`.)
4. **Probar**: abrir un contrato firmado, "Registrar huella", pestaña "Lector de huella",
   "Capturar huella", colocar el dedo y guardar. Debe verse la vista previa y generarse el PDF firmado.

## Cómo funciona

- La vista `modules/firmas/views/huella.php` define `window.HuellaLector` con la interfaz
  `{ disponible(): Promise<bool>, capturar(): Promise<dataURL PNG>, cancelar() }`.
- El driver `digitalpersona` carga los 2 JS dinámicamente; si no cargan, `disponible()` devuelve `false`
  y la captura muestra un mensaje en español.
- Usa `new Fingerprint.WebApi()`, `enumerateDevices()` y
  `startAcquisition(Fingerprint.SampleFormat.PngImage, uid)`; la muestra se convierte con
  `Fingerprint.b64UrlTo64`. Timeout de 30 s.
- El servidor, para el origen `lector`, solo redimensiona a 350x450 (no aplica el tratamiento
  de contraste y transparencia que sí se aplica a las fotos).
- Para agregar otro fabricante: escribir un driver con la misma interfaz y elegirlo según
  el valor de `HUELLA_LECTOR` (hay que permitir el nuevo valor en la vista).
