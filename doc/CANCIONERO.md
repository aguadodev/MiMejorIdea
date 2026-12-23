# Cancionero

Notas de diseño, análisis e ideas pendientes del cancionero. Las etiquetas (privadas, compartidas por enlace) están en [ETIQUETAS.md](ETIQUETAS.md).

## 1. Análisis: navegar desde el atril (23/12/2026, sin implementar)

**Problema:** desde un listado de temas se abre la vista de atril de uno, y para volver a la lista o pasar a la canción siguiente o anterior solo queda el botón «atrás» del navegador. La barra del atril solo tiene «← Ficha».

**Cómo está hoy:**
- La ruta `/tema/{id}/atril` no sabe desde qué lista se llegó.
- Se llega al atril desde:
  - el listado del cancionero (`/tema`, con filtros y orden en la URL);
  - la ficha del tema;
  - la ficha privada de una etiqueta;
  - la página del enlace compartido de una etiqueta, ordenable con DataTables.
- En el atril, las flechas ←/→ y AvPág/RePág (también los pedales Bluetooth) pasan de hoja dentro del tema. La barra espaciadora activa el desplazamiento automático.

### Qué hace falta saber en el atril

Hay dos cosas distintas:
1. **Volver:** a qué URL volver, con sus filtros, orden y, mejor aún, a la altura de la fila del tema.
2. **Anterior / siguiente:** la lista ordenada de temas, tal como se veía. En la página compartida o con DataTables, ese orden puede ser el que eligió el visitante al pulsar columnas.

### Opción A: la lista viaja en el navegador (sessionStorage)

Al pulsar «Atril» en cualquier listado, un pequeño script guarda en `sessionStorage`:
- los ids de la tabla en el orden visible (si DataTables ha reordenado o filtrado, el suyo);
- la URL de la lista;
- el título de la lista («Cancionero · etiqueta Marcos», «Temas para Marcos»…).

El atril lo lee y, si el tema actual está en esa lista, muestra en la barra: `☰ Lista · ‹ Anterior · 3 / 12 · Siguiente ›`, con el título del siguiente tema como pista.

- **Pros:**
  - No toca el servidor ni las URL, y respeta exactamente el orden que se veía.
  - Funciona igual en el listado, en la ficha de etiqueta y en la página compartida, también para quien no tiene cuenta.
  - Los permisos no cambian: cada atril sigue pasando por `TemaVoter::VIEW`.
- **Contras:**
  - Vale solo para esa pestaña. Si se copia la URL del atril o se abre más tarde, no hay lista y la barra queda como hoy.
  - Hay que guardar los títulos (o pedirlos) para mostrar «Siguiente: Bésame mucho».

### Opción B: el contexto viaja en la URL

`/tema/12/atril?desde=etiqueta:5`, `?desde=compartida:TOKEN` o `?q=…&etiqueta=…&orden=…` (los mismos criterios del listado). El servidor rehace la consulta (`TemaRepository::buscar()`, `EtiquetaGestor::contenidos()`), busca el tema actual y calcula el anterior y el siguiente.

- **Pros:**
  - La URL del atril se puede guardar o compartir y sigue funcionando.
  - El orden y los permisos los decide el servidor.
  - Sirve de base para repertorios (opción D de ETIQUETAS.md): `?repertorio=7`.
- **Contras:**
  - Hay que validar y propagar el parámetro en todos los enlaces y en las flechas.
  - El orden elegido en DataTables, que es de cliente, no llega salvo que se envíe también.
  - Una consulta más por cada atril.
  - En la página compartida, el token iría en la URL del atril y podría acabar en historiales o reenviado. Es aceptable, porque es el mismo enlace que ya se comparte.

### Opción C: «tocar la lista» (modo sesión)

Un botón «▶ Tocar esta lista» en el listado y en la página compartida. Abre el atril del primer tema con la lista cargada, y el atril funciona como un repertorio: siguiente, anterior, índice desplegable, y al acabar el último tema, vuelta a la lista. Por debajo puede usar A o B. Es la versión pensada para ensayar o actuar.

### Detalles de uso que valen para cualquier opción

- **Volver a la lista:** a la URL exacta con filtros y orden, y con `#tema-12` (un `id` en cada fila) para que la página baje hasta el tema y lo resalte. Sin lista conocida, «Volver» lleva a `/tema` o hace `history.back()` si se llegó desde la propia aplicación.
- **Pedales y teclado:**
  - Hoy →/AvPág pasan de hoja. En la última hoja, la siguiente pulsación podría pasar al siguiente tema.
  - Para no saltar por accidente en plena canción: o pedir doble pulsación («pulsa otra vez para ir a Bésame mucho», con un aviso breve), o reservar teclas propias para cambiar de tema (N/P, o Mayús+→).
- **Desplazamiento automático:** al llegar al final, ofrecer «Siguiente: …» en vez de pararse sin más.
- **Ajustes:** cada tema conserva los suyos (letra, columnas, zoom), que ya se guardan por tema en localStorage. La pantalla completa y el fondo oscuro deberían mantenerse al pasar de un tema a otro. La pantalla completa se pierde al cambiar de página; habría que pedirla otra vez o cargar el siguiente tema sin recargar la página (más complejo).
- **Móvil o tableta:** deslizar con dos dedos o tocar los bordes de la pantalla para cambiar de tema. Opcional, porque puede chocar con el desplazamiento normal.
- **Imprimir:** los controles nuevos van en la barra, que ya no se imprime.

### Recomendación

1. **Ya:** opción A, con «☰ Lista», «‹ Anterior», «n / N», «Siguiente ›» en la barra del atril, y volver a la fila del tema. Es poco código y vale para todos los listados, también el compartido, con el orden que se ve.
2. **Teclado o pedal:** N/P para cambiar de tema, y en la última hoja, doble pulsación de →.
3. **Más adelante:** opción B o C cuando existan los repertorios, porque ahí sí interesa una URL estable («el repertorio del sábado, tema 4»).

## 2. Implementado: navegación del atril por la lista (23/12/2026)

Se implementó la opción A de la sección 1, con las teclas N/P.

- **Listas marcadas:** un contenedor con `data-atril-lista="título"`, y en cada tema `id="tema-ID"`, `data-atril-id` y `data-atril-titulo`. Están marcadas:
  - el listado del cancionero (`/tema`), con el título «Cancionero» o «Cancionero · etiqueta»;
  - la tabla del enlace compartido de una etiqueta;
  - la lista de la ficha privada de una etiqueta.
- **Script `templates/tema/_atril_lista.html.twig`,** incluido en esas páginas:
  - Al pulsar cualquier enlace de la lista (ficha, atril; también con la rueda o con Ctrl), guarda en `sessionStorage` (`mmi.atril.lista`) los temas en el orden en que se ven, la URL y el título de la lista. Por eso funciona también si se pasa por la ficha antes de ir al atril.
  - Al volver con `#tema-ID`, centra y resalta la fila.
- **Atril:** si el tema actual está en la lista guardada, la barra muestra `☰ Lista · ‹ · n / N · ›`.
  - Los botones llevan como pista el título del tema anterior o siguiente.
  - Las teclas **N** y **P** pasan al siguiente y al anterior; en los extremos no hacen nada.
  - «Lista» vuelve a la URL exacta, con filtros y orden.
  - Sin lista, o con un tema que no está en ella, la barra queda como antes.
- **Enlace compartido:** DataTables recuerda en la pestaña el orden elegido (`stateSave` con `stateDuration: -1`, en sessionStorage). Al volver del atril la tabla sigue como estaba, y anterior/siguiente siguen ese orden.
- **Seguridad:** no hay parámetros nuevos en el servidor. Cada atril sigue pasando por `TemaVoter::VIEW`, y la URL de vuelta solo se acepta si es relativa (empieza por `/`).
- **Pruebas:**
  - Marcado: `TemaControllerTest::testListadoPreparaLaNavegacionDelAtril` y `EtiquetasTest`.
  - Navegador (Edge sin ventana, datos temporales ya borrados): ordenar por año, entrar al 2.º tema («2 / 5»), N, P, P (en el primero no se mueve), volver a la lista (mismo orden, fila resaltada) y sin lista guardada (barra oculta).

**Limitaciones y pendientes:**
- La lista es de esa pestaña: si se guarda o comparte la URL del atril, o se abre en otro navegador, no hay navegación. Las opciones B y C de la sección 1 quedan para los repertorios.
- La pantalla completa se pierde al pasar de tema, porque cambia de página. Habría que volver a pulsar F, o cargar el siguiente tema sin recargar.
- No implementado (sección 1, ideas):
  - pasar de tema con →/AvPág en la última hoja (doble pulsación);
  - «Siguiente: …» al acabar el desplazamiento automático;
  - gestos en móvil.
- La página del enlace compartido recuerda también la búsqueda de DataTables en la pestaña (efecto de `stateSave`).
