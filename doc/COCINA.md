# Cocina: recetas, ingredientes, menús y lista de la compra

Documento de trabajo del área de cocina de Mi Mejor Idea. Recoge de dónde se partió, lo que ya está hecho, lo pendiente, las ideas de futuro y los problemas que vayan surgiendo.

**Cómo mantenerlo:** al terminar cada tarea, márcala en la hoja de ruta, añade una línea al registro de cambios y apunta en la sección de problemas cualquier decisión provisional o fallo conocido.

---

## 1. Objetivo

- Guardar **recetas** propias, con ingredientes y cantidades, y compartirlas.
- Mantener un **catálogo de ingredientes** limpio y común a todos los usuarios.
- **Buscar recetas por ingredientes**: "que lleve…" y "tengo en casa…".
- Planificar **menús semanales** y obtener la **lista de la compra** de esas recetas.

---

## 2. Punto de partida (12/12/2026)

### Datos (base de datos de desarrollo)

| Elemento | Cantidad | Observaciones |
|---|---|---|
| Recetas | 53 | Todas del mismo autor; ninguna huérfana |
| Ingredientes | 82 | Catálogo común; todos se usan en alguna receta |
| Relaciones receta–ingrediente | 163 | Sin cantidades |

### Modelo inicial

- `Receta`: título, autor (`user`), notas en HTML (TinyMCE) y relación simple con `Ingrediente`.
- `Ingrediente`: nombre único y notas.
- Al guardar el formulario de receta se podían crear ingredientes nuevos escribiendo su nombre.

### Problemas detectados

1. **No hay cantidades.** La relación solo dice "lleva tomate". Las cantidades están escritas a mano en las notas ("50 g de aceite de oliva virgen extra…"), así que no se puede calcular una lista de la compra.
2. **Ingredientes casi duplicados:** "Queso gratinar" y "Queso para gratinar", "Aceite" y "AOVE", "Tomate frito" y "Tomate frito casero", "Cuscús" y "Cuscús integral"…
3. **Cualquier usuario registrado puede editar o borrar cualquier ingrediente**, y borrarlo lo quita de las recetas de todos.
4. **Los ingredientes nuevos se crean antes de validar el formulario de receta.** Si luego hay un error, quedan creados igualmente.
5. **Todo es público,** también para visitantes sin registrar: listado, ficha y JSON de cada receta. No existen recetas privadas.
6. **Pendientes menores:**
   - Falta la clave foránea de `receta.user_id`.
   - Hay un `use CalendarBundle…` que apunta a un paquete no instalado.
   - El listado usa DataTables desde un CDN y filtra en el navegador.

---

## 3. Decisiones tomadas

| Fecha | Decisión |
|---|---|
| 12/12/2026 | **Cantidades por ingrediente:** cada línea de receta tiene cantidad (opcional), unidad y una aclaración. Las 53 recetas existentes se completan a mano leyendo sus notas. |
| 12/12/2026 | **Catálogo de ingredientes común.** Cualquier usuario crea; solo los administradores editan, fusionan y borran, y solo se borra un ingrediente que no use ninguna receta. |
| 12/12/2026 | **Visibilidad de las recetas como en los temas:** Privada, Usuarios registrados o Todos. Las recetas existentes pasan a **Todos**. |
| 12/12/2026 | **Momentos del menú semanal:** desayuno, almuerzo, comida, merienda y cena. |
| 12/12/2026 | **"Elaboración" y "Notas":** las notas actuales pasan a ser la elaboración. "Notas" es un campo nuevo y privado del autor, como "Otros datos" en los temas. |

---

## 4. Hoja de ruta

### Fase 1: Recetas al estilo de los temas

- [x] Campos nuevos: raciones, tiempo de preparación, tiempo de cocción, dificultad, tipo de plato, visibilidad y fechas de alta y modificación.
- [x] Elaboración (antes "notas") y notas privadas del autor.
- [x] Etiquetas propias de cada usuario.
- [x] Enlaces: receta original, vídeo y otros (los vídeos de YouTube se ven incrustados).
- [x] Ingredientes con cantidad, unidad y aclaración. Se migran las 163 relaciones sin cantidad.
- [x] Formulario con una fila por ingrediente, con sugerencias y creación de ingredientes nuevos solo al guardar una receta válida (corrige el problema 4).
- [x] Listado con filtros y ordenación en el servidor (texto, ingrediente, etiqueta, tipo, tiempo máximo, dificultad, ámbito). Sustituye a DataTables.
- [x] Ficha con selector de raciones que recalcula las cantidades.
- [x] Vista de cocina: letra grande, la pantalla no se apaga, se puede imprimir.
- [x] Permisos con un voter (ver, editar, borrar), aplicados también al JSON.
- [x] Recetas existentes visibles para todos.
- [x] Clave foránea de `receta.user_id` y limpieza del `use CalendarBundle`.
- [x] Tests.

### Fase 2: Ingredientes

- [x] Listado con búsqueda, número de recetas que usan cada ingrediente y ordenación. Solo cuentan las recetas que ve cada usuario; los administradores ven además el total («En uso»).
- [x] Ficha con las recetas que lo usan (solo las visibles para el usuario), con la cantidad de cada una. Al administrador se le avisa si además lo usan recetas privadas de otros.
- [x] Permisos: consultar, cualquiera (también sin registrarse); crear, cualquier usuario; editar, fusionar y borrar, solo administradores (`ROLE_ADMIN`); borrar solo si no se usa.
- [x] Nombres sin duplicados por mayúsculas o espacios («tomate» = «Tomate»).
- [x] Fusionar duplicados: pasa las recetas de un ingrediente a otro (con sus cantidades) y borra el sobrante; sus notas se añaden a las del que se queda.
- [x] Página «Posibles duplicados» (solo administradores): parejas con el mismo nombre salvo acentos, plurales o «de/para», erratas y nombres contenidos en otros, con enlaces para fusionar en un sentido u otro.
- [ ] Limpiar los duplicados actuales. **Pendiente de revisión por un administrador** desde «Posibles duplicados» (ver problemas).
- [ ] Campos nuevos (más adelante): pasillo del súper, unidad habitual, "básico de despensa", alérgenos y temporada.

### Fase 3: Buscar recetas por ingredientes

- [ ] **"Que lleve…":** recetas con *todos* los ingredientes elegidos, con opción de excluir otros.
- [ ] **"Tengo en casa…":** recetas ordenadas por qué parte de sus ingredientes tienes ("te faltan 2: puerro y nata"), sin contar los básicos de despensa.
- [ ] Página "¿Qué cocino?" y filtro equivalente en el listado.

### Fase 4: Menús semanales y lista de la compra

- [ ] `Menu`: propietario, lunes de inicio, comensales y notas.
- [ ] Comidas del menú: día, momento (desayuno, almuerzo, comida, merienda o cena), receta y raciones.
- [ ] Cuadrícula días × momentos con autocompletado de recetas; "copiar la semana anterior".
- [ ] Lista de la compra generada:
  - Suma las cantidades de cada ingrediente según las raciones.
  - Junta unidades equivalentes (g y kg, ml y l).
  - Los ingredientes sin cantidad salen como "sin cantidad (lo usan: …)".
  - Agrupada por pasillo, sin básicos de despensa.
- [ ] La lista se guarda como copia: marcar comprados, añadir productos manuales, quitar lo que ya hay en casa.
- [ ] Compartir la lista: enlace secreto, impresión o texto para WhatsApp.

---

## 5. Registro de cambios

| Fecha | Cambio |
|---|---|
| 12/12/2026 | Análisis inicial y creación de este documento. |
| 12/12/2026 | **Fase 1 terminada.** Migración `Version20261212100047`: conserva las 53 recetas (todas pasan a *Todos*), las notas pasan a elaboración y las 163 relaciones se convierten en líneas sin cantidad, en su orden. Copia previa de las tablas en `var/backups/cocina-antes-fase1-20261212.sql`. |
| 12/12/2026 | Código común con el cancionero: `Visibilidad` (antes `TemaVisibilidad`), etiquetas (`EtiquetaInterface` y transformador genérico), `Util\YouTube` y `templates/_macros.html.twig`. |
| 12/12/2026 | **Fase 2 (ingredientes) terminada**, salvo la limpieza de datos y los campos nuevos. Servicios `IngredienteFusionador` e `IngredienteDuplicados`; menú lateral «Cocina» con Recetas, Nueva receta e Ingredientes. Tests en `tests/Cocina/IngredienteControllerTest.php` e `IngredienteDuplicadosTest.php`; suite completa: 89 tests en verde. |
| 12/12/2026 | Tests: `tests/Cocina/RecetaControllerTest.php` (permisos, alta y edición con líneas, filtros, ordenación, cocina y JSON) y `RecetaXssTest` actualizado. Suite completa: 65 tests en verde. |

---

## 6. Ideas de futuro

- **Grupos** de usuarios (familia, casa) para compartir menús y listas. Es el mismo concepto que los grupos de música del cancionero: una entidad `Grupo` común serviría para los dos.
- Asistente que proponga las cantidades de las recetas antiguas a partir del texto de su elaboración.
- Extraer a "Enlaces" las URL que hay al principio de muchas elaboraciones.
- Cantidades con fracciones ("1/2", "¼").
- Foto de la receta.
- Propuestas automáticas de menú (equilibrio, temporada, lo que hay en casa).
- Información nutricional y alérgenos por receta, calculados desde los ingredientes.
- Conversión de unidades más completa (cucharadas a gramos según el ingrediente).
- Copiar una receta de otro usuario al recetario propio para adaptarla.
- **Sinónimos de ingredientes:** al fusionar, guardar el nombre borrado como alias, para que escribir «AOVE» en una receta use «Aceite de oliva virgen extra».
- Lista de «falsos duplicados» descartados, para que no vuelvan a salir en la página de posibles duplicados.
- Historial de fusiones (quién, cuándo, qué), por si hay que deshacer una a mano.

---

## 7. Problemas y decisiones provisionales

| Fecha | Tema | Estado |
|---|---|---|
| 12/12/2026 | Las cantidades de las 53 recetas existentes están en texto libre en la elaboración; hay que pasarlas a mano. | Abierto |
| 12/12/2026 | Al borrar un usuario se borran sus recetas (igual que sus temas). Cuando existan menús, habrá que decidir qué pasa con las comidas de otros usuarios que usen esas recetas. | Abierto, revisar en la fase 4 |
| 12/12/2026 | Editar y borrar una receta es del autor y de los administradores. **El administrador lo es de toda la aplicación** (`User::esAdmin()`): ve todas las recetas, también las privadas, y puede editarlas y borrarlas. Las «Notas» privadas siguen sin mostrarse en la ficha a nadie más que al autor (aunque el administrador las ve en el formulario de edición). | Decidido |
| 12/12/2026 | La dificultad reutiliza la escala de los temas (`TemaType::DIFICULTADES`, 1 a 5 estrellas). Si las escalas divergen, moverla a un enum común. | Provisional |
| 12/12/2026 | El listado cuenta los ingredientes de cada receta cargando sus líneas (una consulta por receta). Con 53 recetas no se nota; si crece, contar en la consulta o usar `EXTRA_LAZY`. | Abierto |
| 12/12/2026 | Muchas elaboraciones empiezan con la URL de la receta original; sigue dentro del texto. Pasarlas a «Enlaces» (ver ideas de futuro). | Abierto |
| 12/12/2026 | La JSON de cada receta no incluye las notas privadas, y las cantidades se devuelven como número (`250`, `0.5`) o `null`. | Decidido |
| 12/12/2026 | Duplicados en los datos actuales según el detector: «Queso gratinar» / «Queso para gratinar» (seguro); variedades que conviene decidir: Harina / Harina de fuerza / de repostería / integral, Tomate / Tomate frito / Tomate frito casero / Tomate Cherry, Cuscús / Cuscús integral, Alubias / Alubias rojas cocidas. «AOVE» y «Aceite» son sinónimos que no detecta. Criterio propuesto: fusionar solo lo que es el mismo producto en la compra; las variedades se mantienen. | Abierto, decisión del administrador |
| 12/12/2026 | La fusión cambia las líneas con una consulta directa: no actualiza la fecha de modificación de las recetas afectadas (el contenido no cambia para el autor). Una receta puede quedar con dos líneas del mismo ingrediente; se conservan porque sus unidades pueden no ser sumables. | Decidido |
| 12/12/2026 | Los mensajes flash se pintan con el filtro `raw` en `base.html.twig`; los de ingredientes escapan el nombre en el controlador. Convendría quitar el `raw` de la plantilla base y revisar los mensajes que dependen de él. | Resuelto: `base.html.twig` escapa todos los mensajes y se quitó el escapado manual del controlador |
| 12/12/2026 | Al ser el catálogo pequeño, el listado de ingredientes filtra y ordena en PHP. Si crece a miles, pasar el recuento a la consulta y paginar. | Provisional |
