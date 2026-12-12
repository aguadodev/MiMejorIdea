# Documentacion de Mi Mejor Idea

## 1. Vision general

Mi Mejor Idea es una aplicacion web didactica desarrollada con Symfony 7.3 y PHP 8.2. Permite gestionar recetas e ingredientes, perfiles personales, ubicaciones, viajes compartidos y solicitudes de pasajeros.

La interfaz usa Twig, Bootstrap, Stimulus y AssetMapper. Los datos se almacenan en MariaDB/MySQL mediante Doctrine ORM.

## 2. Requisitos

- Windows con XAMPP recomendado.
- PHP 8.2 o superior.
- Extensiones PHP necesarias para ZIP y las funcionalidades usadas por Symfony.
- Composer.
- Symfony CLI.
- MariaDB o MySQL.
- Git.
- Cuenta de correo compatible con Symfony Mailer.

## 3. Instalacion local

1. Clonar el repositorio.
2. Crear la base de datos local `mimejoridea`.
3. Configurar las variables locales de base de datos y correo.
4. Ejecutar `composer install`.
5. Ejecutar `php bin/console doctrine:migrations:migrate`.
6. Importar opcionalmente `doc/mimejoridea.sql` para disponer de datos de ejemplo.
7. Ejecutar `symfony server:start`.
8. Abrir `http://127.0.0.1:8000`.

Las credenciales reales nunca deben escribirse en archivos versionados. Usar `.env.local` o variables de entorno del servidor.

## 4. Arquitectura

### 4.1 Backend

- Controladores: `src/Controller/`
- Entidades Doctrine: `src/Entity/`
- Repositorios: `src/Repository/`
- Formularios: `src/Form/`
- Servicios: `src/Service/`
- Suscriptores de eventos: `src/EventSubscriber/`

### 4.2 Frontend

- Plantillas Twig: `templates/`
- Recursos web y archivos compilados: `public/`
- Configuracion de rutas: `config/routes.yaml` y atributos `#[Route]`
- Configuracion de seguridad: `config/packages/security.yaml`

## 5. Base de datos

El volcado incluido en `doc/mimejoridea.sql` corresponde a MariaDB 10.11 y contiene el esquema, datos de ejemplo y la historia de migraciones Doctrine.

### 5.1 Entidades principales

| Tabla | Finalidad |
|---|---|
| `user` | Usuarios, credenciales cifradas, roles, estado de activacion y verificacion |
| `perfil_personal` | Datos personales asociados a un usuario |
| `location` | Direcciones y coordenadas asociadas a usuarios |
| `receta` | Recetas creadas por usuarios |
| `ingrediente` | Catalogo de ingredientes |
| `receta_ingrediente` | Relacion muchos a muchos entre recetas e ingredientes |
| `viaje` | Viajes publicados, su conductor y sus ubicaciones |
| `viaje_solicitud` | Solicitudes de pasajeros y su token de accion |
| `reset_password_request` | Solicitudes de restablecimiento de contrasena |

### 5.2 Relaciones relevantes

- Un usuario puede tener un perfil personal.
- Un usuario puede tener varias ubicaciones.
- Un perfil puede referenciar una ubicacion habitual y otra de trabajo.
- Una receta pertenece a un usuario y puede tener varios ingredientes.
- Un viaje pertenece a un conductor y tiene origen y destino.
- Una solicitud de viaje relaciona un viaje con un pasajero.
- Las solicitudes de restablecimiento dependen del usuario.

Las claves primarias, los indices y las claves externas estan incluidos en el volcado. Se usan restricciones JSON para comprobar que `roles` contiene JSON valido y claves externas para proteger las relaciones principales.

### 5.3 Uso seguro del volcado

El fichero contiene datos personales, nombres de usuario, direcciones, coordenadas, telefonos y hashes de contrasena procedentes del entorno de demostracion. No debe publicarse como articulo descargable ni desplegarse en un servidor publico sin anonimizacion.

Antes de compartir el proyecto:

1. Sustituir el volcado por datos ficticios o anonimizados.
2. Eliminar correos, telefonos, nombres, ubicaciones y fotos reales.
3. No incluir hashes de contrasena ni tokens de solicitud.
4. Rotar cualquier credencial que haya aparecido en el repositorio.

## 6. Resumen de seguridad

Fecha de revision: 2026-12-07.

### 6.1 Hallazgos

| Hallazgo | Severidad | Ubicacion principal | Estado |
|---|---|---|---|
| Exposicion de ubicaciones por identificador sin comprobar propiedad | Alta | `LocationController::show`, `templates/location/show.html.twig` | Corregido (2026-12-07) |
| XSS almacenado en las notas de recetas por HTML sin salida segura | Alta | `templates/receta/show.html.twig`, `src/Form/RecetaType.php` | Corregido (2026-12-07) |
| Cambio de correo basado en un campo oculto manipulable | Media | `src/Controller/ProfileController.php`, `src/Form/ProfileType.php` | Pendiente |
| Nuevas cuentas sin bloqueo hasta verificar el correo | Media | `src/Controller/RegistrationController.php`, `config/packages/security.yaml` | Pendiente |
| Secretos poblados en archivos `.env` versionados | Alta | `.env`, `.env.dev` | Retirados de los ficheros versionados; pendiente rotar la contrasena de correo y limpiar el historial |
| Datos personales y hashes incluidos en el volcado SQL | Media | `doc/mimejoridea.sql` | Anonimizado (2026-12-07) |
| Acciones de aceptar/rechazar viaje guiadas por token pero sin comprobar conductor | Media | `src/Controller/ViajeSolicitudController.php` | Pendiente |
| Eliminacion de solicitudes sin comprobar el propietario | Media | `src/Controller/ViajeSolicitudController.php` | Pendiente |

### 6.2 Exposicion de ubicaciones

La ruta `GET /location/{id}` muestra ubicaciones sin exigir autenticacion ni comprobar que pertenezcan al usuario autenticado. La vista imprime direccion y coordenadas aunque el bloque destinado a privacidad no oculta los datos.

Riesgo: enumeracion de identificadores y divulgacion de domicilios, lugares de trabajo o coordenadas.

### 6.3 HTML almacenado en recetas

Las notas pueden contener HTML y se muestran con `|raw`. La opcion `sanitize_html` no representa por si sola una proteccion eficaz si no existe un sanitizador configurado como dependencia real. Un contenido malicioso podria ejecutarse en el navegador de usuarios autenticados o visitantes.

Riesgo: JavaScript almacenado, robo de sesion segun el contexto, acciones no deseadas y phishing.

### 6.4 Cambio de correo

El formulario usa un campo oculto `oldEmail` cuyo dato procede del cliente. El controlador compara el correo nuevo contra ese campo en lugar del correo persistido en base de datos.

Riesgo: manipular la direccion mantenida o evitar el flujo de confirmacion. El mismo problema debe resolverse tambien para impedir que un usuario confirme un correo que no controla.

### 6.5 Verificacion de correo

El usuario se persiste y recibe la direccion `ROLE_USER` antes de verificar el correo. La configuracion de seguridad no exige un estado verificado para acceder a rutas protegidas.

Riesgo: acceso a funciones internas con una cuenta no confirmada y reenvio o confirmacion de direcciones no controladas.

### 6.6 Secretos versionados

Los archivos `.env` y `.env.dev` estan incluidos en Git y contienen valores secretos poblados. Aunque el fichero actual pueda usarse solo en desarrollo, los valores reutilizados o conocidos deben considerarse comprometidos.

Riesgo: reutilizacion del secreto de Symfony, firma de formularios, ALTCHA o secretos de correo.

### 6.7 Acciones de viaje

Las rutas de aceptar y rechazar solicitudes comparan el token recibido con el almacenado, pero no comprueban que el usuario conectado sea el conductor. La accion puede ejecutarse por enlace o por valor de token conocido.

Riesgo: modificacion no autorizada del estado de una solicitud.

### 6.8 Correcciones aplicadas (prioridad critica, 2026-12-07)

- **Secretos**: `.env` solo contiene valores vacios o inocuos (`MAILER_DSN=null://null`). `.env.dev` se ha eliminado del repositorio: duplicaba `.env` con secretos y, al cargarse despues de `.env.local`, sobrescribia los valores locales. Se han generado nuevos `APP_SECRET` y `ALTCHA_SECRET` en `.env.local` (no versionado). **Pendiente manual**: revocar la contrasena de aplicacion de Gmail que aparece en el historial de Git y reescribir ese historial.
- **Volcado SQL**: correos, nombres, telefonos, fechas de nacimiento, fotos, hashes y tokens sustituidos por datos ficticios; las ubicaciones son lugares publicos con coordenadas redondeadas. Todos los usuarios de ejemplo usan la contrasena de demostracion `demo1234`.
- **Ubicaciones**: todo `/location` exige `ROLE_USER`. `LocationVoter` permite ver una ubicacion solo a su propietario o, si es origen o destino de un viaje, a usuarios autenticados (sin direccion completa ni coordenadas en texto). Solo el propietario puede borrarla (antes cualquiera podia borrar ubicaciones sin propietario). `redirect_to` solo admite rutas internas.
- **Notas de recetas**: sanitizador `app.receta_sanitizer` (symfony/html-sanitizer, lista blanca) aplicado al guardar desde el formulario, al mostrar (`sanitize_html` en lugar de `|raw`) y en el endpoint JSON.
- **Dependencias**: Symfony 7.3 (sin soporte, 71 avisos de seguridad, uno critico en Twig) actualizado a 7.4 LTS; `composer audit` sin avisos.

## 7. Controles ya presentes

- Las contrasenas usan el hasher de Symfony y Doctrine las almacena como hashes bcrypt/argon segun configuracion.
- Symfony dispone de proteccion CSRF para el inicio de sesion y varios formularios de eliminacion.
- Las vistas usan escape de Twig por defecto.
- Los formularios de receta, viaje y perfil aplican validaciones a nivel de entidad o formulario.
- Las rutas administrativas verifican `ROLE_ADMIN`.
- Los controladores de recetas y solicitudes incluyen varias comprobaciones de propiedad.
- Las claves externas y las restricciones de unicidad protegen relaciones basicas.
- Las claves de restablecimiento se almacenan como selector y hash de token.

### Administrador y panel de control (12/12/2026)

- **El administrador (`ROLE_ADMIN`) lo es de toda la aplicación** (`User::esAdmin()`): ve, edita y borra el contenido de cualquier usuario, también el privado (recetas, temas, localizaciones, viajes y solicitudes). Las notas privadas de recetas y temas solo las muestra la ficha a su autor.
- Los administradores se crean y gestionan en **Usuarios** (`/admin/usuarios`, menú lateral y bloque «Administración» del panel). En desarrollo existe `admin@mimejoridea.com`.
- **Primer administrador de un entorno** (p. ej. producción, donde aún nadie puede entrar a `/admin/usuarios`): `php bin/console app:crear-admin correo@dominio --username=admin` en el servidor (con `APP_ENV=prod`). Pide la contraseña dos veces sin mostrarla y la guarda cifrada; si el usuario ya existe, solo le da el rol, lo activa y verifica su correo (`--cambiar-clave` para pedir también una contraseña nueva). Cada entorno debe tener su propia contraseña.
- **Funcionalidades activadas** (`User::$funcionalidades`, enum `Funcionalidad`: cocina, cancionero, coche): cada usuario las elige en «Mis Intereses» del panel. Las activadas salen en el menú lateral y tienen su bloque en el panel; no dan ni quitan permisos. El administrador ve todas en el menú.
- **Panel de control** (`/dashboard`, servicio `PanelControl`): arriba, para el administrador, el bloque «Administración» (`_administracion.html.twig`) con las funciones propias del administrador en cada funcionalidad; después un bloque por funcionalidad activada (`templates/index/panel/_<funcionalidad>.html.twig`) y al final «Mis Datos» y «Mis Intereses».
- **Tras el login** se va al panel de control (`default_target_path: app_dashboard` en `security.yaml`), salvo que el login lo provocara una página protegida: entonces se vuelve a ella.
- **Al añadir una funcionalidad nueva:** un caso en `Funcionalidad`, su bloque en `PanelControl::bloques()` y en `templates/index/panel/`, su sección del menú con `app.user.usa('…')` y, si tiene funciones de administrador, su columna en `_administracion.html.twig`.

### Gestión de usuarios (12/12/2026)

- `UserController` en `/admin/usuarios` (todo `/admin` exige `ROLE_ADMIN` en `access_control`): listado con búsqueda por correo o nombre y filtro por estado (activos, desactivados, sin verificar, administradores); ficha con el contenido del usuario; alta y edición (`UserType`); botón de activar/desactivar.
- La contraseña se cifra siempre con el hasher (`plainPassword` no mapeado). En edición, vacía = no se cambia. Los usuarios que crea el administrador nacen con el correo verificado.
- El administrador **no puede desactivarse, quitarse el rol ni borrarse a sí mismo**: así siempre queda al menos un administrador activo.
- **Solo se borran usuarios sin contenido** (recetas, temas, viajes, solicitudes de plaza, ubicaciones; `UserRepository::contarContenido()`). Con contenido, se desactivan: el borrado en cascada de la base de datos se llevaría sus recetas y temas.
- **Cuenta desactivada o sin verificar:** `App\Security\UserChecker` impide el login con un mensaje concreto, pero solo después de comprobar la contraseña (con la contraseña mal el error es el genérico, para no revelar si el correo existe). Si se desactiva una cuenta con la sesión abierta, `CuentaDesactivadaSubscriber` la cierra en su siguiente petición.
- **Mensajes flash:** `base.html.twig` los escapa siempre (antes usaba `|raw`) y los pasa por `trans`, así que pueden ser claves de traducción. No deben llevar HTML.

## 8. Mejoras propuestas

### Prioridad critica

1. Retirar inmediatamente de Git los secretos existentes y rotarlos.
2. Reemplazar el volcado real por datos ficticios o anonimizados.
3. Restablecer el acceso privado a los datos de ubicacion.
4. Eliminar `|raw` de las notas o incorporar un sanitizador HTML con lista blanca.

### Prioridad alta

5. Comparar cambios de correo con el valor persistido en base de datos.
6. Exigir una direccion verificada mediante un control de seguridad y, si procede, `ROLE_VERIFIED`.
7. Limitar el cambio de correo a enlaces firmados con expiracion y asociados al usuario.
8. Reemplazar las acciones de viaje basadas solo en token por autorizacion basada en el conductor autenticado.
9. Comprobar propiedad en todas las operaciones de editar, ver, eliminar y aceptar.
10. ~~Bloquear cuentas desactivadas en todas las rutas protegidas.~~ Hecho (12/12/2026): `UserChecker` y `CuentaDesactivadaSubscriber`.

### Prioridad media

11. Configurar cabeceras de seguridad: CSP, HSTS, `X-Frame-Options`, `X-Content-Type-Options` y `Referrer-Policy`.
12. Revisar cookies de sesion y establecer opciones seguras en produccion.
13. Configurar politicas de reenvio y limitacion de intentos para registro, login y restablecimiento.
14. Validar el tipo real y el contenido de las fotos subidas antes de almacenarlas.
15. Limitar el nombre y la ruta resultante de los archivos subidos.
16. Añadir logs de seguridad sin datos personales innecesarios.
17. Registrar auditoria de cambios sensibles: correo, contrasena, rol, ubicacion y viaje.
18. Añadir pruebas de seguridad para propiedad y autorizacion.

### Prioridad baja

19. Separar configuracion de desarrollo y produccion.
20. Automatizar una revision de dependencias en CI.
21. Publicar una politica de divulgacion responsable.
22. Documentar y probar el procedimiento de copia de seguridad y restauracion.

## 9. Validacion recomendada

Antes de desplegar una correccion se deben ejecutar pruebas funcionales y de seguridad como minimo para:

- Acceso anonimo y autenticado a ubicaciones privadas.
- Modificacion de recetas ajenas.
- Inyeccion de HTML o JavaScript en notas.
- Cambio de correo propio y ajeno.
- Registro sin verificar.
- Cadenas firmadas expiradas o alteradas.
- Solicitudes aceptadas o rechazadas por otros usuarios.
- Eliminacion de recursos ajenos.
- Subida de archivos con extensiones o MIME manipulados.
- Restablecimiento de contrasena reutilizado o expirado.

## 10. Pruebas existentes

Pruebas funcionales PHPUnit en `tests/Security/` (acceso a ubicaciones, redirecciones y XSS en recetas). Usan una base de datos SQLite propia (`var/test.db`, ver `.env.test`) que se recrea en cada prueba, asi que no tocan la base de datos de desarrollo.

```
php bin/phpunit
```

Quedan pendientes las pruebas del resto de casos de la seccion 9.
