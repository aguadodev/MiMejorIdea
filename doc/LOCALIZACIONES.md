# Localizaciones

Notas de diseño, lo implementado e ideas pendientes de las localizaciones del usuario (entidad `Location`).

## 1. Cómo están (23/12/2026)

- **`Location`:** dirección completa (`address`), latitud y longitud, y calle, ciudad, provincia, código postal y país, que se rellenan con Nominatim al crearla. Tiene dueño (`user`), que puede ser nulo en datos antiguos.
- **Dónde se usan:**
  - casa (`homeLocation`) y trabajo (`workLocation`) del perfil personal;
  - origen y destino de los viajes del coche compartido.
- **Privacidad (`LocationVoter`):** solo el dueño ve la dirección completa y las coordenadas. Los usuarios de un viaje ven calle, ciudad y demás de su origen y destino. Solo el dueño borra, y una localización en uso no se puede borrar (claves ajenas).
- **Pantallas:**
  - `/location/map`: crear, con mapa, buscador y geolocalización;
  - `/location/{id}`: ficha con mapa;
  - `/location/ruta/{a}/{b}`: ruta;
  - `/location`: listado.
- No hay edición; está comentada en el controlador.

## 2. Implementado: mapa de «Mis localizaciones» (23/12/2026)

Primer paso para gestionar mejor las localizaciones: verlas todas en un mapa.

- **`/location`:** a la izquierda, un mapa (Leaflet 1.9.4 + teselas de OpenStreetMap) con todas las localizaciones del usuario; a la derecha, la lista. En móvil, una debajo de otra.
  - **Encuadre automático:** todas a la vista; si solo hay una, con zoom de calle.
  - **Icono según el uso:** casa (verde), trabajo (azul) u otra (rojo), con leyenda.
  - **Mapa y lista enlazados:** al pulsar una de la lista (o Intro), el mapa vuela a ella y abre su globo (nombre, dirección y «Ver la ficha»). Al pulsar un marcador, se resalta en la lista.
  - **Uso de cada una en la lista:** «Casa», «Trabajo», «N viajes».
  - **Borrar:** solo las que no están en uso. En las demás, el botón aparece desactivado con la explicación, en vez del error de antes al intentarlo.
  - **Orden:** por el nombre que se muestra («Calle, Ciudad»), en orden alfabético español (`Collator`).
  - **Sin localizaciones:** un aviso con enlace para crear la primera, y no se carga el mapa.
  - **«Nueva localización»:** vuelve al listado al guardar (`redirect_to`).
- **`LocationRepository::usos(User)`:** casa y trabajo del perfil, y número de viajes (como origen o destino) de cada localización, con tres consultas en total.
- **`Location::__toString()` corregido:** con calle vacía devolvía «, Ciudad». Ahora une lo que haya, o da la dirección completa. Afecta también a los desplegables de perfil y viajes.
- **Seguridad y privacidad:**
  - Solo se envían al mapa las localizaciones del usuario.
  - El contenido de los globos se crea con `textContent`, no como HTML.
  - Leaflet se carga con integridad SRI, con hashes comprobados contra unpkg.
- **Limpieza:** el listado ya no carga jQuery ni DataTables 2 desde CDN; la base ya carga jQuery.
- **Pruebas:**
  - `tests/Localizaciones/MapaLocalizacionesTest.php`: usos, qué se puede borrar, datos del mapa solo propios, tipo de icono, sin localizaciones y `__toString`.
  - Navegador (Edge sin ventana, admin de desarrollo, datos temporales ya borrados): 4 marcadores (casa, trabajo, 2 otras), teselas cargadas, clic en la lista abre el globo y resalta, clic en un marcador resalta en la lista.

## 3. Ideas para seguir gestionándolas

Pendientes de decidir, en orden de utilidad aproximado:

1. ~~**Nombre propio**~~ y 2. ~~**Editar**~~: implementados el 23/12/2026 (sección 4).
3. **Crear desde el mapa del listado:** clic en el mapa, «Guardar aquí», con geocodificación inversa como en `/location/map`.
4. **Duplicados (anotado para el futuro, 23/12/2026: no interesa por ahora):** avisar si se crea una a menos de unos 50 m de otra propia, y fusionar dos (moviendo perfil y viajes a la que queda), como se hizo con los ingredientes.
5. **Usos clicables:** «3 viajes» lleva a esos viajes; casa y trabajo, al perfil.
6. **Más tipos de icono o categorías** (deporte, familia, estudios…), o color elegido por el usuario.
7. **Usarlas en más sitios:** puntos de recogida habituales en los viajes, y la ruta casa-trabajo desde el propio mapa.
8. **Privacidad de las teselas:** hoy se piden a OpenStreetMap, que ve la IP y la zona que se mira, igual que en el resto de mapas de la aplicación. Si se quisiera evitar, habría que usar un proveedor propio o un proxy de teselas.
9. **Localizaciones sin dueño** (datos antiguos): hay una en desarrollo. Decidir si se asignan o se borran.

## 4. Implementado: nombre propio y edición (23/12/2026)

### Nombre propio, privado

- **Columna `location.nombre`:** nullable, hasta 80 caracteres (migración `Version20261223103215`). Se normalizan los espacios, y un nombre vacío vuelve a «sin nombre».
- **Solo lo ve el dueño, a través de `Location::etiquetaPara(?User)`:** devuelve el nombre si quien mira es el dueño y le ha puesto uno; si no, «Calle, Ciudad».
- **`__toString()` no lleva el nombre:** es lo que ven los pasajeros en los viajes y lo que va en los correos de solicitudes.
- **El dueño ve sus nombres en:**
  - el listado y el mapa (también para ordenar);
  - la ficha (título y fila «Nombre», marcada como privada);
  - el perfil personal;
  - los viajes (listados, ficha, panel de control).
- **Desplegables de perfil y viaje:** muestran «Nombre — dirección» (`Location::etiquetaOpcion`). Solo ofrecen localizaciones del propio usuario, o sin dueño.
- **Quién no lo ve:**
  - pasajeros y otros usuarios (ficha de la localización, viaje, listados, panel);
  - el administrador;
  - los correos.

### Edición (`/location/{id}/edit`, `LocationVoter::EDIT`)

- **Quién:** solo el dueño, tampoco el administrador, porque son datos personales. El administrador sigue pudiendo ver la ficha (sin nombre ni dirección completa) y borrar, como antes.
- **El nombre** siempre se puede cambiar.
- **La ubicación** (dirección, punto, calle, ciudad…) se cambia en el mismo mapa que al crear: escribir la dirección, pulsar en el mapa o arrastrar el marcador. Al abrir, el mapa parte del punto guardado y no reescribe la dirección hasta que se mueve algo.
- **Bloqueo de la ubicación** (pregunta del usuario: «¿no se debería poder editar la ubicación de una localización ya utilizada?"):
  - **Usada en algún viaje** (origen o destino, de cualquier estado): la ubicación queda **bloqueada** y solo se cambia el nombre. Otros usuarios la han visto en ese viaje y forma parte del historial; moverla cambiaría viajes pasados. El formulario no incluye esos campos (`LocationType` con `con_ubicacion: false`), así que aunque se envíen a mano no se aplican. Se explica en pantalla y se sugiere crear otra.
  - **Solo casa o trabajo del perfil:** se **puede mover** (por ejemplo, una mudanza). Es un dato solo del usuario, sin historial compartido, y el perfil apunta a la misma localización, así que se actualiza solo.
- **Plantillas:**
  - `location/_form.html.twig`: formulario común de crear y editar, con el mapa.
  - `new.html.twig` y `edit.html.twig`: solo lo incluyen.
  - Se quitaron el `_form` y el `edit` del scaffolding, y la edición antigua comentada del controlador.
- **Retoques al crear:**
  - Nombre opcional también al crear.
  - Si la geolocalización falla, se parte de Marín, como antes.
  - La ciudad se toma también de `village` o `municipality` de Nominatim (en Marín venía vacía).
- **Pruebas** (`tests/Localizaciones/EditarLocalizacionTest.php`):
  - poner nombre y mover;
  - nombre vacío;
  - usada en viajes: solo nombre, ni a mano;
  - casa del perfil: se puede mover;
  - privacidad del nombre ante pasajero, administrador y desplegables;
  - otro usuario o anónimo no editan;
  - `etiquetaPara` y `etiquetaOpcion`.

  En navegador, con datos temporales ya borrados:
  - al editar, el mapa parte del punto guardado sin tocar la dirección;
  - un clic en el mapa actualiza dirección y coordenadas;
  - al guardar, vuelve al listado con el nombre;
  - la usada en un viaje aparece bloqueada;
  - «Nueva localización» sigue funcionando.

**Ideas relacionadas:**
- Si hiciera falta mover una localización usada en viajes, lo correcto sería crear una nueva y cambiar a ella los viajes futuros, no los pasados.
- Que el pasajero pueda poner su propio nombre a una localización ajena (como las etiquetas de temas ajenos, ETIQUETAS.md sección 7).