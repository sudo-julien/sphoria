# Inventario de Páginas Visuales - Sphoria

## Resumen
Este documento lista todas las páginas visuales (views) del proyecto que requieren actualización de estilo visual para el rebrand de Sphoria.

**Total de páginas visuales: 28**

---

## 🏠 **Páginas Principales**

### Home/Landing
- `/app/views/home/index.php` - Página principal (✅ **YA ACTUALIZADA CON SPHORIA**)
- `/app/views/home/fallback.php` - Página de respaldo
- `/app/views/home/index_coinsphere.php` - Versión antigua CoinSphere (backup)
- `/app/views/home/index_new.php` - Versión de prueba

---

## 🔐 **Autenticación**
- `/app/views/auth/login.php` - Página de inicio de sesión
- `/app/views/auth/register.php` - Página de registro

---

## 👥 **Comunidades**
- `/app/views/communities/list.php` - Lista de comunidades
- `/app/views/communities/show.php` - Ver comunidad específica
- `/app/views/communities/create.php` - Crear nueva comunidad
- `/app/views/communities/admin.php` - Panel admin de comunidad

---

## 📝 **Posts/Contenido**
- `/app/views/posts/list.php` - Lista de posts
- `/app/views/posts/show.php` - Ver post específico
- `/app/views/posts/create.php` - Crear nuevo post

---

## 🗳️ **Encuestas/Polls**
- `/app/views/polls/list.php` - Lista de encuestas
- `/app/views/polls/show.php` - Ver encuesta específica
- `/app/views/polls/create.php` - Crear nueva encuesta

---

## 💬 **Mensajes**
- `/app/views/messages/inbox.php` - Bandeja de entrada
- `/app/views/messages/thread.php` - Hilo de conversación

---

## 🎨 **Creadores**
- `/app/views/creator/apply.php` - Solicitud para ser creador
- `/app/views/creator/review.php` - Revisión de solicitudes

---

## 👤 **Perfil de Usuario**
- `/app/views/profile/dashboard.php` - Panel del usuario
- `/app/views/profile/show.php` - Ver perfil público
- `/app/views/profile/edit.php` - Editar perfil

---

## 💎 **Membresías**
- `/app/views/membership/index.php` - Página de membresías

---

## 🛡️ **Administración**
- `/app/views/admin/dashboard.php` - Panel admin principal
- `/app/views/admin/users.php` - Gestión de usuarios
- `/app/views/admin/reports.php` - Reportes y moderación
- `/app/views/admin/strikes.php` - Gestión de strikes/sanciones
- `/app/views/admin/ads.php` - Gestión de anuncios
- `/app/views/admin/polls.php` - Gestión de encuestas admin
- `/app/views/admin/promotions.php` - Gestión de promociones
- `/app/views/admin/creators.php` - Gestión de creadores

---

## 🧩 **Componentes/Layouts**
- `/app/views/layouts/app.php` - Layout principal de la aplicación
- `/app/views/layouts/main.php` - Layout alternativo
- `/app/views/partials/header.php` - Header/navegación
- `/app/views/partials/footer.php` - Footer
- `/app/views/partials/modals.php` - Modales reutilizables
- `/app/views/partials/toasts.php` - Notificaciones toast

---

## ❌ **Páginas de Error**
- `/app/views/errors/404.php` - Error 404
- `/app/views/errors/405.php` - Error 405
- `/app/views/errors/500.php` - Error 500

---

## 📋 **Prioridad de Actualización**

### ✅ **COMPLETADO**
1. **Home** - Ya actualizada con diseño Sphoria y OrbitSlots

### 🔥 **ALTA PRIORIDAD** (Páginas principales del flujo de usuario)
2. **Layouts** (`app.php`, `main.php`) - Base para todas las páginas
3. **Header/Footer** - Componentes compartidos
4. **Auth** (login, register) - Primera experiencia del usuario
5. **Communities** (list, show) - Funcionalidad core
6. **Posts** (list, show) - Contenido principal

### 🟡 **MEDIA PRIORIDAD**
7. **Profile** (dashboard, show, edit)
8. **Memberships** - Monetización
9. **Polls** (list, show)
10. **Messages** (inbox, thread)

### 🟢 **BAJA PRIORIDAD**
11. **Admin panels** - Solo para administradores
12. **Creator tools** - Funcionalidad específica
13. **Error pages** - Páginas de respaldo
14. **Modals/Toasts** - Componentes secundarios

---

## 🎨 **Notas de Diseño**

### Elementos Sphoria a Implementar:
- **OrbitSlot components** con data-size y data-shape
- **Solana color palette** (purple, cyan, emerald gradients)
- **Responsive design** mobile-first
- **Dark theme** como base
- **Placeholders SVG** en /OrbitImages/

### Pendientes de Remover:
- Referencias a "CoinSphere"
- Colores y branding antiguos
- Botones "crear post/encuesta" del navbar (por petición del usuario)

---

**Fecha de creación:** Septiembre 24, 2025
**Estado:** Inventario completo - Listo para comenzar actualización sistemática