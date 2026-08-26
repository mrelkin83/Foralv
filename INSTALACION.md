# GUÍA RÁPIDA DE INSTALACIÓN - FORALV

## ⚡ Instalación Express (5 minutos)

### 1. Copiar Archivos
Coloca la carpeta `foralv` en tu servidor web:
- XAMPP: `C:\xampp\htdocs\foralv`
- Laragon: `C:\laragon\www\foralv`

### 2. Instalar Dependencias
```bash
cd C:\ruta\a\foralv
composer install
```

### 3. Configurar Base de Datos

**a) En phpMyAdmin:**
- Crear base de datos: `foralv_db`
- Importar: `database/migrations.sql`
- Importar: `database/seeds.sql`

**b) Editar `config/database.php`:**
```php
define('DB_USER', 'root');     // Tu usuario MySQL
define('DB_PASS', '');          // Tu contraseña MySQL
```

### 4. Configurar URL

Editar `config/app.php`:
```php
// Si está en: http://localhost/foralv
define('APP_URL', 'http://localhost/foralv');

// Si está en raíz: http://localhost
define('APP_URL', 'http://localhost');
```

Editar `.htaccess`:
```apache
# Ajustar según URL
RewriteBase /foralv/    # Si está en subcarpeta
# O
RewriteBase /           # Si está en raíz
```

### 5. Permisos (Windows)
```cmd
icacls storage /grant Everyone:(OI)(CI)F /T
```

### 6. Acceder al Sistema

URL: `http://localhost/foralv`

**Credenciales:** usa el email y la contraseña definidos para el usuario administrador (ver `database/seeds.sql` o el módulo de Usuarios).

## 📋 Checklist de Verificación

- [ ] Composer instalado y dependencias descargadas
- [ ] Base de datos creada e importada
- [ ] Credenciales DB configuradas
- [ ] APP_URL configurado correctamente
- [ ] RewriteBase en .htaccess correcto
- [ ] Permisos de escritura en storage/
- [ ] Apache con mod_rewrite habilitado

## 🔧 Solución de Problemas

### Error: "No se pudo conectar a la base de datos"
✅ Verificar credenciales en `config/database.php`
✅ Verificar que MySQL esté corriendo
✅ Verificar que la base de datos `foralv_db` exista

### Error 404 en todas las rutas
✅ Verificar `RewriteBase` en `.htaccess`
✅ Verificar `APP_URL` en `config/app.php`
✅ Habilitar `mod_rewrite` en Apache

### Error: "Class not found"
✅ Ejecutar `composer install`
✅ Verificar que exista carpeta `vendor/`

## 📦 Módulos Implementados

✅ **Autenticación** - Login/Logout con sesiones
✅ **Dashboard** - Métricas y estadísticas
✅ **Equipos** - CRUD completo del catálogo
✅ **Clientes** - CRUD con codeudor solidario
✅ **Contratos** - CRUD con items dinámicos *(requiere completar)*
✅ **Cuentas de Cobro** - Generación de PDF fusionado *(requiere completar)*
✅ **Documentos** - Generador de DOCX *(requiere completar)*

## 🚧 Trabajo Pendiente

Los siguientes módulos tienen la estructura base pero requieren completarse:

1. **ContratoController.php** - Implementar métodos CRUD y vistas
2. **CuentaCobroController.php** - Implementar generación de PDF
3. **DocumentoController.php** - Implementar generación de DOCX
4. **core/merge_pdf.py** - Script Python para fusionar PDFs (opcional)
5. **Vistas de Contratos** - Formulario con tabla dinámica de items
6. **Vistas de Cuentas de Cobro** - Formulario y preview de PDF

## 📄 Generación de PDFs

El sistema usa dos métodos para generar PDFs:

**Método 1: PHP Puro (Recomendado para Windows)**
- TCPDF para generar el PDF de la cuenta
- FPDI para fusionar con ADJUNTOS.pdf
- Sin dependencia de Python

**Método 2: PHP + Python (Alternativo)**
- TCPDF para generar el PDF
- pypdf (Python) para fusionar
- Requiere Python instalado

## 🎨 Características del Sistema

- Arquitectura MVC modular sin frameworks
- TailwindCSS CDN para estilos
- JavaScript vanilla (sin jQuery)
- PDO con prepared statements (seguro)
- Autenticación con bcrypt
- Mensajes flash en sesión
- Router con parámetros dinámicos

## 📞 Soporte

Para dudas o problemas, revisar:
- `README.md` - Documentación completa
- `database/migrations.sql` - Estructura de BD
- `database/seeds.sql` - Datos de ejemplo

---

**Sistema desarrollado por Claude Code para FORALV**
**Versión 1.0 - Marzo 2026**
