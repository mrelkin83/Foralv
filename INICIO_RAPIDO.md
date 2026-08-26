# 🚀 INICIO RÁPIDO - FORALV

## ⚡ Instalación en 5 Pasos (10 minutos)

### PASO 1: Instalar Dependencias PHP
```bash
cd C:\FORALV
composer install
```

Esto descarga:
- `tecnickcom/tcpdf` → Generador de PDFs
- `setasign/fpdi` → Fusión de PDFs (100% PHP, sin Python)
- `phpoffice/phpword` → Manipulación de Word

### PASO 2: Crear Base de Datos

**En phpMyAdmin** (`http://localhost/phpmyadmin`):

1. Crear base de datos: `foralv_db`
2. Seleccionar la BD y hacer clic en "Importar"
3. Importar en este orden:
   - `database/migrations.sql` (estructura)
   - `database/seeds.sql` (datos iniciales)

### PASO 3: Configurar Conexión a BD

Editar `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'foralv_db');
define('DB_USER', 'root');      // ← Tu usuario MySQL
define('DB_PASS', '');           // ← Tu contraseña MySQL
```

### PASO 4: Configurar URL del Proyecto

**Si accedes via `http://localhost/foralv`:**

a) Editar `config/app.php`:
```php
define('APP_URL', 'http://localhost/foralv');
```

b) Editar `.htaccess` (línea 8):
```apache
RewriteBase /foralv/
```

**Si accedes via `http://localhost` (raíz):**

a) Editar `config/app.php`:
```php
define('APP_URL', 'http://localhost');
```

b) Editar `.htaccess` (línea 8):
```apache
RewriteBase /
```

### PASO 5: Dar Permisos a `storage/`

**En Windows (CMD como administrador):**
```cmd
cd C:\FORALV
icacls storage /grant Everyone:(OI)(CI)F /T
```

**En Linux/Mac:**
```bash
chmod -R 775 storage
```

---

## 🎉 ¡LISTO! Acceder al Sistema

URL: `http://localhost/foralv` (o la que configuraste)

**Acceso de administrador:** usa el email y la contraseña que hayas asignado al usuario administrador durante la instalación (ver sección de seeds/creación de usuario).

---

## 📋 Verificación Post-Instalación

Verifica que TODO esté funcionando:

✅ **Inicio de Sesión**
- Ingresa con las credenciales por defecto
- Deberías ver el Dashboard con métricas

✅ **Dashboard**
- Verifica que muestra:
  - 0 contratos activos
  - 23 equipos disponibles (del catálogo)
  - 0 cuentas pendientes
  - Accesos rápidos funcionando

✅ **Módulo Equipos**
- Ir a "Equipos" en el sidebar
- Deberías ver 23 equipos del catálogo FORALV
- Probar búsqueda y filtros

✅ **Módulo Clientes**
- Ir a "Clientes"
- Deberías ver 3 clientes de ejemplo
- Crear un cliente nuevo
- Ver detalle del cliente

✅ **Módulo Cuentas de Cobro** ⭐
- Ir a "Cuentas de Cobro"
- Clic en "Nueva Cuenta de Cobro"
- Agregar items con el botón "+"
- Guardar y generar PDF
- Verificar que el PDF se abre en el navegador

---

## 🔧 Solución de Problemas Comunes

### ❌ Error: "No se pudo conectar a la base de datos"

**Causa:** Credenciales incorrectas en `config/database.php`

**Solución:**
1. Verificar que MySQL esté corriendo
2. Verificar usuario y contraseña en `config/database.php`
3. Verificar que la BD `foralv_db` exista en phpMyAdmin

---

### ❌ Error 404 en todas las rutas (solo funciona `/login`)

**Causa:** `RewriteBase` incorrecto en `.htaccess` o `APP_URL` incorrecto

**Solución:**
1. Verificar `.htaccess` línea 8:
   - Si está en `C:\xampp\htdocs\foralv`: `RewriteBase /foralv/`
   - Si está en `C:\xampp\htdocs`: `RewriteBase /`

2. Verificar `config/app.php`:
   - Debe coincidir con la URL real de acceso

---

### ❌ Error: "Class 'TCPDF' not found"

**Causa:** No se instalaron las dependencias de Composer

**Solución:**
```bash
cd C:\FORALV
composer install
```

Verificar que exista la carpeta `vendor/` con archivos dentro.

---

### ❌ El PDF no se genera o da error

**Causas posibles:**
1. No hay permisos de escritura en `storage/documentos/`
2. Falta el archivo `docus/ADJUNTOS.pdf`
3. No está instalado FPDI

**Soluciones:**
1. Dar permisos a `storage/`:
   ```cmd
   icacls storage /grant Everyone:(OI)(CI)F /T
   ```

2. Crear archivo dummy `docus/ADJUNTOS.pdf`:
   - Crear cualquier PDF simple
   - Guardarlo como `C:\FORALV\docus\ADJUNTOS.pdf`

3. Reinstalar dependencias:
   ```bash
   composer install
   ```

---

## 📦 Estado de los Módulos

### ✅ COMPLETOS Y FUNCIONALES:
- ✅ **Autenticación** - Login/Logout
- ✅ **Dashboard** - Métricas y estadísticas
- ✅ **Equipos** - CRUD completo
- ✅ **Clientes** - CRUD completo con codeudor
- ✅ **Cuentas de Cobro** - Formulario + Generación PDF fusionado

### ⚠️ PENDIENTES (requieren implementación):
- ⚠️ **Contratos** - Falta implementar el CRUD completo
- ⚠️ **Documentos** - Falta generador de DOCX (contratos, pagarés, actas)

---

## 🎯 Próximos Pasos Recomendados

1. **Cambiar contraseña del administrador** (seguridad)
2. **Agregar usuarios operadores** (si es necesario)
3. **Personalizar datos del negocio** en `config/app.php`
4. **Crear plantilla ADJUNTOS.pdf** con documentos reales
5. **Implementar módulo Contratos** (si necesitas contratos)
6. **Implementar módulo Documentos** (si necesitas generar Word)

---

## 📞 ¿Necesitas Ayuda?

Revisa la documentación completa en:
- `README.md` - Documentación completa
- `INSTALACION.md` - Guía de instalación detallada
- `database/migrations.sql` - Estructura de la BD
- `database/seeds.sql` - Datos de ejemplo

---

## 🛠️ Comandos Útiles

```bash
# Reinstalar dependencias
composer install

# Limpiar caché (si es necesario)
rm -rf storage/logs/*

# Ver logs de errores
tail -f storage/logs/database_errors.log
```

---

**Sistema FORALV v1.0**
**Desarrollado con Claude Code**
**Marzo 2026**
