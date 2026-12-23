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
3. ~~**Crear desde el mapa del listado**~~: implementado el 23/12/2026 (sección 5).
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
## 5. Implementado: crear pulsando en el mapa del listado (23/12/2026)

- **Clic en un punto vacío del mapa de `/location`:** aparece un marcador provisional (morado, «+») con un globo:
  - la dirección, que se rellena sola por geocodificación inversa (Nominatim, en español) y se puede corregir a mano;
  - el nombre (opcional y privado);
  - «Guardar aquí» y «Cancelar».
- **Ajustar antes de guardar:** el marcador se puede arrastrar para afinar, y otro clic en el mapa lo mueve; en ambos casos se vuelve a buscar la dirección. «Guardar» se activa cuando hay dirección.
- **Descartar:** «Cancelar», cerrar el globo o abrir el de otra localización quitan el marcador provisional. Un clic en un marcador existente abre su globo y no crea nada.
- **Formulario del globo:** es un `LocationType` real, que el controlador crea en `index` como `nueva`. Se envía a la acción de crear de siempre (`/location/map?redirect_to=/location`), con su CSRF y validación.
- **Vuelta al listado:** con el aviso «Localización creada: …» y `#loc-ID`. El listado resalta la nueva y abre su globo. El mismo `#loc-ID` sirve al volver de editar.
- **Sin localizaciones:** el mapa se muestra igualmente (centrado en Marín) para poder crear la primera pulsando en él. Antes no había mapa.
- **Validación nueva en `Location`** (antes, una dirección vacía daba un **error 500** por la restricción NOT NULL de la base de datos):
  - dirección obligatoria (hasta 255);
  - latitud y longitud obligatorias y en rango (±90 y ±180).

  Ahora se responde 422 con el aviso, y `_form` muestra también los errores de los campos ocultos (coordenadas).
- **Pruebas** (`MapaLocalizacionesTest`): crear desde el formulario del globo (vuelta con `#loc-ID`, aviso, dueño y nombre), y sin dirección, sin coordenadas o con latitud 95 (422, no se crea).

  En navegador (admin de desarrollo, datos temporales ya borrados):
  - un clic en un marcador existente no crea;
  - un clic en un hueco rellena la dirección y las coordenadas;
  - «Cancelar» quita el marcador;
  - «Guardar aquí» vuelve con la nueva resaltada, su globo abierto, y calle y ciudad rellenas.

**Ideas:**
- ~~Botón «Mi posición» en el mapa del listado~~ (hecho, sección 6).
- Buscador de direcciones en el propio mapa.
- Al crear desde el mapa, avisar si hay otra propia muy cerca (enlaza con los duplicados, punto 4 de la sección 3).
## 6. Mi posición, vista satélite, resaltado y arrastrar para mover

**Petición:**
- botón «Mi posición» en el mapa del listado, y crear una localización ahí;
- vista satélite;
- resaltar en el listado la localización del marcador elegido;
- «¿Sería complicado arrastrar los marcadores de las que aún se pueden editar?» No lo era: está hecho.

**Mi posición:**
- **El botón:** un control propio de Leaflet (`ControlMiPosicion`, `#btn-mi-posicion`, icono de mira) bajo el zoom. Pide la posición **solo al pulsarlo**: nunca al cargar la página.
- **Al encontrarla:** el mapa centra (zoom máximo 17) y dibuja un punto azul con el círculo de precisión. El globo «Estás aquí · Precisión: unos N m» trae el botón **«Crear una localización aquí»**, que abre el mismo globo de creación que un clic en el mapa (sección 5).
- **Si falla:** se muestra un aviso en `#mensaje-mapa`. Hay un texto para el permiso denegado y otro genérico, con una pista sobre https.
- **Producción:** la geolocalización del navegador **exige https** (solo `localhost` está exento).

**Capas** (`templates/location/_capas_mapa.html.twig`):
- **Las tres capas:**
  - **Mapa:** OSM, la de siempre.
  - **Satélite:** Esri World Imagery, con cobertura mundial.
  - **Ortofoto PNOA (España):** WMTS del IGN, con más detalle en España. Su licencia es CC BY 4.0 y la atribución está puesta.
- **Dónde aparecen:** el selector está arriba a la derecha. La función común `capasMapa(mapa)` se usa en el listado y en `_form` (crear y editar).
- **Recordar la elección:** la capa elegida se guarda en `localStorage` (`mmi.mapa.capa`).
- **Pendiente para producción:** revisar las condiciones de uso de Esri World Imagery. Admite uso no comercial con atribución, pero un uso intensivo o comercial puede requerir cuenta. Si molesta, basta con dejar solo PNOA.

**Resaltado:**
- **Antes:** ya existía, pero era tan sutil que no se notaba.
- **Ahora la fila:** al abrir el globo de un marcador (clic o arrastre), la fila se pinta en azul claro con un borde izquierdo azul de 4 px y se desplaza a la vista (`scrollIntoView`).
- **Ahora el marcador:** lleva un contorno naranja.
- **Al cerrar el globo:** se quita el resaltado.
- **Detalle técnico:** el marcador se resalta cambiando una clase y no con `setIcon`, que cortaría un arrastre en curso.

**Arrastrar para mover:**
- **Qué se puede arrastrar:** solo los marcadores de localizaciones propias que **no se usan en viajes** (`movible`). Las usadas siguen bloqueadas, igual que en la edición (sección 4). Casa y trabajo sí se pueden mover.
- **Confirmación:** al soltar, un globo pregunta «¿Mover «X» aquí?» con la dirección nueva (Nominatim) y los botones «Mover» y «Cancelar». Cancelar o cerrar el globo devuelve el marcador a su sitio.
- **Guardado:** `POST /location/{id}/mover` (`app_location_mover`) recibe las coordenadas y los campos de dirección y responde en JSON:
  - pide `LOCATION_EDIT` (solo el dueño, ni siquiera el admin) y un CSRF propio `mover{id}`; si falta alguno, 403;
  - si la localización se usa en viajes, 409;
  - si los datos no son válidos, 422 y no se toca nada (`refresh`);
  - si todo va bien, `{nombre, direccion, lat, lng}`. La página actualiza el marcador, su globo y la fila sin recargar, y avisa con «Localización movida: …».
- **Dónde va el token:** en los datos del mapa, y solo en las movibles.

**Pruebas:**
- **`MoverLocalizacionTest`** (5):
  - el dueño mueve;
  - la usada en viajes no lleva token, y con uno ajeno se rechaza;
  - datos no válidos;
  - solo el dueño (intruso y admin 403, anónimo al login);
  - la página trae las capas y el control.
- **Suite completa:** 177 tests OK.
- **En navegador** (Edge sin interfaz, admin de desarrollo, datos temporales ya borrados):
  - el selector tiene tres capas, y «Satélite» carga las teselas de Esri y se recuerda;
  - un clic en un marcador resalta la fila y el icono, y al cerrar el globo se quita;
  - la usada no se puede arrastrar y la libre sí;
  - al arrastrar y cancelar, vuelve a su sitio;
  - al arrastrar y mover, se guarda en la base de datos con la dirección nueva y se actualiza la fila;
  - «Mi posición» (simulada) muestra el punto azul y el globo, y «Crear aquí» abre el formulario con la dirección rellena;
  - con el permiso denegado, sale el aviso.

**Ideas:**
- **Deshacer:** un «Deshacer» tras mover (guardando las coordenadas anteriores un rato).
- **Seguir la posición:** `watch` en «Mi posición» (seguir la posición en movimiento), útil quizá para el coche.
- **Arrastrar en el móvil:** en pantallas táctiles, arrastrar compite con mover el mapa. Si molesta, se podría exigir una pulsación larga o un botón «Mover» en el globo.
