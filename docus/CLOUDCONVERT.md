# CloudConvert: PDF idéntico al Word

Los contratos firmados (contrato, acta, pagaré y carta de instrucciones) se convierten a PDF con
[CloudConvert](https://cloudconvert.com) API v2, que usa un motor de Office/LibreOffice y respeta el diseño
del Word. Hostinger compartido no permite instalar LibreOffice, por eso se usa un servicio externo.

Sin API key (o si CloudConvert falla) el sistema genera un PDF **en formato básico** con PhpWord + TCPDF:
funciona, pero el diseño no es idéntico al Word. La tarjeta "Firma electrónica" avisa y ofrece
"Regenerar PDF".

## Activarlo

1. **Crear la cuenta** en <https://cloudconvert.com> (el registro es gratis).
2. **Generar la API key**: panel de CloudConvert > *Authorization* > *API Keys* > *Create new API key*,
   versión **v2**, con los scopes **`task.read`** y **`task.write`** (no se necesita nada más).
3. **Pegarla** en `config/app.php` (archivo local, no se sube a git):

   ```php
   define('CLOUDCONVERT_API_KEY', 'eyJ0eXAiOiJKV1Qi...');
   ```

   `config/app.example.php` trae la línea vacía como referencia. Nunca se escribe la key en los logs.
4. **Comprobar**:
   - Abra un contrato firmado con huella y use "Regenerar PDF" (si aparece el aviso amarillo) o registre
     una huella nueva. La tarjeta ya no debe mostrar "PDF en formato básico".
   - En el panel de CloudConvert, sección *Jobs*, debe aparecer el job reciente con estado *Finished*.
   - Si algo falla, el motivo queda en `error_log` de PHP (líneas que empiezan con `CloudConvert:`).

## Costos y límites

- CloudConvert ofrece un **plan gratis con un límite diario de créditos** (conversiones por día); si se
  agota, el sistema cae al PDF básico hasta que haya créditos y se pueda "Regenerar PDF".
- **Cada documento firmado consume varias conversiones**: un job convierte 4 DOCX (una conversión por
  documento) y los une (merge). Además, la vista previa sin firmas que ve el cliente antes de firmar
  también se genera por CloudConvert, pero se guarda por hash y no se repite en cada visita.
- Los documentos se envían a CloudConvert para convertirlos. Por eso el consentimiento del cliente
  incluye la transmisión a proveedores tecnológicos (Ley 1581 de 2012).

## Para pruebas locales

`CLOUDCONVERT_BASE_URL` (y opcionalmente `CLOUDCONVERT_SYNC_URL`) permiten apuntar el cliente a un servidor
simulado. No se definen en producción.
