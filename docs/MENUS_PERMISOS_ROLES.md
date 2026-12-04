# Menús, permisos y roles (SIAW)

Cómo se arma el acceso en este proyecto: de dónde sale cada permiso, a quién se le asigna y cómo llegan los menús al frontend.

> **GM (God Mode)** es el rol de acceso total (slug `GM`, el equivalente al clásico superusuario): tiene todos los permisos sin consultar tablas y solo otro GM puede tocarlo.

## 1. Piezas

| Tabla (`dbsiaw`) | Qué es |
|---|---|
| `siaw_sistemas` | Un sistema/aplicación (ej. `LCS`). Los menús, modelos y permisos pertenecen a un sistema. |
| `siaw_content_model` | Un **modelo registrado** (`app_label` + `app_model`, ej. `siaw` + `usuarios`). Es el "recurso" sobre el que se dan permisos. |
| `siaw_content_permisos` | Un permiso (`codename`) que cuelga de un modelo. Convención: `can_{accion}_{app_model}`. |
| `siaw_roles` | Un rol (`slug`, ej. `GM`, `isAdmin`). |
| `siaw_permiso_rol` | Qué permisos tiene cada rol. |
| `siaw_permiso_usuario` | Excepción por usuario: `permitido = 1` otorga, `permitido = 0` deniega, pase lo que pase en sus roles. |
| `siaw_rol_usuario` | Roles **adicionales** de un usuario. |
| `siaw_usuarios.rol_id` | Rol **principal** del usuario. |
| `siaw_menus` | Árbol del sidebar (`parent_id`, `ruta`, `orden`, `clave` = ruta materializada). |
| `siaw_menu_permiso` | Qué permiso(s) desbloquean un menú. |

## 2. Flujo al registrar un modelo (sin seeders)

`POST /api/siaw_content_model` con `app_label`, `app_model`, `nombre_display` y `sistema_id`:

1. Se crea el modelo (hace falta su `pkid` para colgar los permisos).
2. En la **misma transacción** se crean sus 4 permisos CRUD:
   `can_view_{app_model}`, `can_create_{app_model}`, `can_update_{app_model}`, `can_delete_{app_model}`.
   Cada permiso hereda el `sistema_id` del modelo.
3. Los 4 se asignan automáticamente a los roles super (`GM` e `isAdmin`) en `siaw_permiso_rol`.
   Es idempotente: si un codename ya existe se reutiliza y solo se completa la asignación.

Para un modelo que **no** debe llevar CRUD (p. ej. solo lectura con permisos propios) enviar `"permisos_crud": false`.
Permisos extra (ej. `can_sync_comandos`) se crean con `POST /api/siaw_content_permisos` (o `/bulk`): también se asignan solos a los roles super.

> Los seeders (`Siaw*AdminSeeder`) siguen existiendo para sembrar un proyecto nuevo, pero **el flujo normal es registrar el modelo por la API**.

## 3. Quién puede qué (roles y permisos efectivos)

Un usuario puede tener roles por **dos vías que se suman**: `siaw_usuarios.rol_id` (principal) y `siaw_rol_usuario` (adicionales, p. ej. un rol de otro sistema). Ninguna pisa a la otra.

```
roles del usuario        = rol_id  ∪  siaw_rol_usuario
permisos por rol         = ∪ siaw_permiso_rol de todos esos roles
permisos efectivos       = (permisos por rol − denegados) ∪ otorgados      ← siaw_permiso_usuario
GM              = todos los permisos, sin consultar tablas
```

Esta regla vive en un solo lugar, `App\Support\AccesoUsuario`, y la usan:

- el gate de rutas `permiso:...` (`App\Http\Middleware\RequierePermiso`), y
- el paquete de sesión (`AuthService::armarPaqueteSesion`: `/auth/me` y login), que devuelve `rol` (principal), `roles` (todos), `permisos` y `menus`.

Uso en rutas: `->middleware('permiso:can_create_x')` (codename) o `->middleware('permiso:GM,isAdmin')` (slugs de rol); se puede mezclar y basta con que cumpla **uno**.

### Superusuario protegido
Solo un GM puede tocar la cuenta, el rol `GM`, sus permisos o su asignación (`ProtegeSuperusuario`). Un administrador no puede escalarse a GM.

## 4. Menús

- Un menú raíz sin `ruta` es un **contenedor** (ej. "Parámetros del sistema"); sus hijos llevan `ruta`.
- Un menú con `ruta` se muestra solo si el usuario tiene **alguno** de los permisos vinculados en `siaw_menu_permiso` (normalmente `can_view_{app_model}`). El GM ve todos los activos.
- Un menú cuyo ancestro está inactivo no aparece.
- `clave` es la ruta materializada (`{clave_padre}-{pkid}`); la calcula `SiawMenusService` (o el seeder, si se siembra directo).
- El frontend recibe el árbol ya filtrado en `menus` del paquete de sesión: no filtra por su cuenta.

Para dar de alta una pantalla nueva: registrar el modelo (§2) → crear el menú (`POST /api/siaw_menus`) → vincularlo con `can_view_{app_model}` (`POST /api/siaw_menu_permiso`) → asignar el permiso a los roles que corresponda (`POST /api/siaw_permiso_rol/sync`).

## 5. Seeders y a quién van los permisos

`DatabaseSeeder` corre en orden y se registra en `seeders_log` (cada uno una sola vez; los marcados `RESINCRONIZABLES` se repiten si cambia su archivo):

| Seeder | Hace |
|---|---|
| `SiawRolesSeeder` | Roles base `GM` e `isAdmin`. |
| `SiawUsuarioAdminSeeder` | Usuario inicial (`SIAW_ADMIN_EMAIL_INICIAL`); rol principal **y** fila en `siaw_rol_usuario` = `GM`. |
| `SiawModelosAdminSeeder`, `SiawPermisosAdminSeeder`, `Siaw*AdminSeeder` | Registran cada modelo con sus permisos CRUD y los asignan a `GM` e `isAdmin`. |
| `SiawMenusAdminSeeder` | Árbol base del sidebar y su vínculo `menu ↔ can_view_*`. |
| `SiawParametrosCatalogosAdminSeeder` | Permisos + menús de Parámetros y Catálogos. |
| `SiawComandosModulosAdminSeeder` / `SiawComandosMenuSeeder` | Permisos (ver/crear/editar/eliminar/sincronizar/ejecutar) y menú de Comandos del sistema. |

Regla: **todo permiso nuevo va a `GM` e `isAdmin`**; el resto de roles reciben solo lo que se les asigne a propósito.

## 6. Crear un proyecto nuevo desde esta base

`bash start.sh --new` pide nombre, prefijo (ej. `rmc`), puertos y repo, copia la base renombrando `lcs`/`Lcs`/`LCS` → prefijo (conexión `db{prefijo}`, tablas `{prefijo}_*`, contenedores, k8s, workflows) y lo levanta. `dbsiaw` y `dbsincro` no cambian. Detalle en `docs/CONFIGURAR_SECRETS.md`.
