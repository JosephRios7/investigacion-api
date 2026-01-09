
# API – Sistema de Gestión de Publicaciones Académicas

API REST desarrollada para la gestión integral de **artículos científicos, libros, manuscritos y proyectos de investigación**,
permitiendo administrar usuarios, roles, flujos de revisión, evaluaciones, observaciones, archivos y certificaciones.

El sistema fue desarrollado como parte de un **proyecto de integración universitaria**, cubriendo el ciclo completo de las
publicaciones académicas desde el registro hasta la certificación final.

---

## Tecnologías

- PHP 8.x
- Laravel
- Autenticación basada en tokens (API Auth)
- MySQL
- Git

---

## Funcionalidades principales

- Autenticación y gestión de usuarios y roles
- Gestión de artículos científicos, libros y manuscritos
- Flujo de validación, evaluación y publicación
- Gestión de observaciones y correcciones
- Subida, descarga y reemplazo de documentos
- Generación y descarga de certificados en PDF
- Gestión de proyectos y artículos de investigación
- Sistema de notificaciones
- Control de accesos mediante middlewares

---

## Módulos del sistema

- Usuarios y roles
- Artículos científicos
- Libros académicos
- Manuscritos
- Proyectos de investigación
- Evaluaciones y observaciones
- Certificados
- Notificaciones

---

## Instalación y ejecución

1. Clonar el repositorio:
```bash
git clone https://github.com/JosephRios7/investigacion-app.git
```

2. Instalar dependencias:
```bash
composer install
```

3. Configurar el archivo `.env` (base de datos y variables de entorno)

4. Ejecutar migraciones:
```bash
php artisan migrate
```

5. Iniciar el servidor:
```bash
php artisan serve
```

---

## Notas

Proyecto desarrollado con fines académicos y de integración universitaria,
aplicando buenas prácticas de desarrollo backend, arquitectura REST y control de versiones.
