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
| 13/12/2026 | **«Mis productos» son de cada usuario.** Los grupos (familia, casa) se harán más adelante y de forma genérica, para todas las funcionalidades que los necesiten (cocina, cancionero...), no solo para la cocina. |
| 13/12/2026 | Se implementan los cuatro pasos de la sección 8 (opcionales y sustitutos, sugerencias, «Mis productos» y habituales, enlaces a las tiendas y «modo súper»). |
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
- [x] «Básico de despensa» (adelantado en la fase 3; lo marca el administrador al editar el ingrediente).
- [x] «Pasillo del súper» (adelantado en la fase 4; lo pone el administrador al editar el ingrediente).
- [ ] Campos nuevos (más adelante): unidad habitual, alérgenos y temporada.

### Fase 3: Buscar recetas por ingredientes

- [x] **"Que lleve…":** recetas con *todos* los ingredientes elegidos, con opción de excluir otros. Filtros «Que lleve» y «Sin» del listado (`con[]` y `sin[]` en la URL). Los enlaces antiguos `?ingrediente=N` redirigen a `con[]=N`.
- [x] **"Tengo en casa…":** recetas ordenadas por qué parte de sus ingredientes tienes ("te faltan 2: puerro y nata"), sin contar los básicos de despensa (salvo que se pida). Servicio `QueCocino`.
- [x] Página "¿Qué cocino?" (`/receta/que-cocino`): además, límite de ingredientes que faltan, tipo de plato y tiempo máximo. Enlazada desde el menú «Cocina», el listado de recetas y el bloque de Cocina del panel. El filtro equivalente en el listado es «Que lleve / Sin».
- [x] Campo «básico de despensa» en los ingredientes. Migración `Version20261212160000`: marca Agua, AOVE, Aceite y Pimienta negra.
- [x] Tests.

### Fase 4: Menús semanales y lista de la compra

- [x] `Menu`: propietario, lunes de inicio, comensales y notas. Uno por usuario y semana; es privado (tampoco lo ve el administrador). `CocinaPlanVoter`.
- [x] Comidas del menú (`MenuComida`): día, momento (desayuno, almuerzo, comida, merienda o cena), receta o texto libre («Comer fuera») y raciones (vacío = comensales). Varias por hueco.
- [x] Cuadrícula días × momentos (`/menu/{id}`) con formulario de añadir con autocompletado de recetas (solo las que ve el usuario); el «+» de cada hueco elige su día y momento. Semana anterior y siguiente, imprimir y «Copiar la semana anterior» (sustituye las comidas).
- [x] «Menú de la semana» (`/menu/semana`): abre el de la semana actual o lleva a crearlo. «Añadir al menú» en la ficha de cada receta.
- [x] Lista de la compra generada (servicio `ListaCompraGenerador`):
  - Suma las cantidades de cada ingrediente según las raciones.
  - Junta unidades equivalentes (g y kg, ml y l).
  - Los ingredientes sin cantidad salen como "sin cantidad (lo usan: …)".
  - Agrupada por pasillo, sin básicos de despensa (se listan aparte para comprobarlos).
- [x] La lista se guarda como copia: marcar comprados (sin recargar), añadir productos manuales, quitar lo que ya hay en casa y «Quitar lo comprado». También listas vacías, sin menú.
- [x] Compartir la lista: enlace secreto (ver y marcar sin registrarse; se puede renovar o anular), impresión a dos columnas y texto para WhatsApp (solo lo pendiente).
- [x] Menú lateral («Menú de la semana», «Listas de la compra») y bloque de Cocina del panel (menú de esta semana y última lista).
- [x] Tests.

---

## 5. Registro de cambios

| Fecha | Cambio |
|---|---|
| 12/12/2026 | Análisis inicial y creación de este documento. |
| 12/12/2026 | **Fase 1 terminada.** Migración `Version20261212100047`: conserva las 53 recetas (todas pasan a *Todos*), las notas pasan a elaboración y las 163 relaciones se convierten en líneas sin cantidad, en su orden. Copia previa de las tablas en `var/backups/cocina-antes-fase1-20261212.sql`. |
| 12/12/2026 | Código común con el cancionero: `Visibilidad` (antes `TemaVisibilidad`), etiquetas (`EtiquetaInterface` y transformador genérico), `Util\YouTube` y `templates/_macros.html.twig`. |
| 12/12/2026 | **Fase 2 (ingredientes) terminada**, salvo la limpieza de datos y los campos nuevos. Servicios `IngredienteFusionador` e `IngredienteDuplicados`; menú lateral «Cocina» con Recetas, Nueva receta e Ingredientes. Tests en `tests/Cocina/IngredienteControllerTest.php` e `IngredienteDuplicadosTest.php`; suite completa: 89 tests en verde. |
| 12/12/2026 | **Fase 3 terminada.** «Que lleve / Sin» en el listado, página «¿Qué cocino?» (servicio `QueCocino`) y campo `Ingrediente::basico`. Migración `Version20261212160000` (copia previa en `var/backups/ingrediente-antes-fase3-20261212.sql`). Tests en `tests/Cocina/QueCocinoTest.php` y `RecetaControllerTest`; suite completa: 123 tests en verde. |
| 12/12/2026 | **Fase 4 terminada.** Menús semanales (`Menu`, `MenuComida`), listas de la compra (`ListaCompra`, `ListaCompraItem`, servicio `ListaCompraGenerador`) y campo `Ingrediente::pasillo`. Migración `Version20261212180000`, que propone el pasillo de los 81 ingredientes (copia previa en `var/backups/ingrediente-antes-fase4-20261212.sql`). Tests en `tests/Cocina/MenuTest.php` y `ListaCompraTest.php`; suite completa: 141 tests en verde. |
| 21/12/2026 | **Etiquetas de recetas privadas**, con «Mis etiquetas» (`/receta/etiquetas`) y enlace secreto que respeta la visibilidad de cada receta. Mismo código que el cancionero, con entidades separadas. Detalle en `doc/ETIQUETAS.md`. |
| 13/12/2026 | **Sección 8 implementada:** ingredientes opcionales y sustitutos, sugerencias al añadir a mano, «Mis productos» con habituales y envases, enlaces a las tiendas online y «modo súper». Migración `Version20261213090840` (copia previa en `var/backups/cocina-antes-seccion8-20261213.sql`). Tests en `tests/Cocina/IngredientesOpcionalesTest.php` y `ProductoTest.php`; suite completa: 152 tests en verde. Detalle en 8.5. |
| 12/12/2026 | Análisis (sin implementar) de ingredientes opcionales y sustituibles, productos no alimenticios y habituales, y enlaces con las tiendas online de los supermercados: sección 8. |
| 12/12/2026 | Tests: `tests/Cocina/RecetaControllerTest.php` (permisos, alta y edición con líneas, filtros, ordenación, cocina y JSON) y `RecetaXssTest` actualizado. Suite completa: 65 tests en verde. |

---

## 6. Ideas de futuro

- **Grupos** de usuarios (familia, casa) para compartir menús, listas y «Mis productos». Decidido (13/12/2026) que serán **genéricos**: una entidad `Grupo` común para todas las funcionalidades (cocina, grupos de música del cancionero...), que se diseñará aparte.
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
- **Mi despensa:** guardar lo que tengo en casa para no elegirlo cada vez en «¿Qué cocino?» (y descontarlo de la lista de la compra de la fase 4).
- «¿Qué cocino?» con sustitutos (si no hay nata, leche evaporada) cuando existan sinónimos o equivalencias de ingredientes.
- Menú: arrastrar comidas entre huecos de la cuadrícula y cambiar las raciones de una comida sin quitarla y volver a añadirla.
- Lista de la compra: «actualizar desde el menú» conservando lo marcado y lo añadido a mano. (Las plantillas de habituales ya están: «Añadir habituales», sección 8.)
- Elegir el sustituto y si se incluye lo opcional al poner una comida en el menú (guardarlo en `MenuComida`), en lugar de decidirlo luego en la lista.
- Con «Mi despensa», que la lista elija sola el sustituto que ya hay en casa.
- «Modo súper» también en la página compartida por enlace secreto (hoy solo lo ve el dueño).
- Precio apuntado a mano en cada producto y total estimado de la lista.
- Varios productos para un mismo ingrediente (hoy se usa el habitual o el primero por nombre): elegir cuál en la lista.
- Envases cuando la cantidad mezcla medidas («500 g + 2 latas») o cuando el envase está en otra medida (g frente a ml): hoy no se calculan.
- Proponer en «¿Qué cocino?» sustitutos generales (tabla global de equivalencias) además de los de cada receta.

---

## 7. Problemas y decisiones provisionales

| Fecha | Tema | Estado |
|---|---|---|
| 12/12/2026 | Las cantidades de las 53 recetas existentes están en texto libre en la elaboración; hay que pasarlas a mano. | Abierto |
| 12/12/2026 | Al borrar un usuario se borran sus recetas (igual que sus temas). Cuando existan menús, habrá que decidir qué pasa con las comidas de otros usuarios que usen esas recetas. | Resuelto en la fase 4: la comida se queda en el menú con el título de la receta, tachado y sin enlace, y no aporta ingredientes a la lista. Lo hace la clave foránea (SET NULL) y, si el motor no la aplica, `RecetaBorradaListener` |
| 12/12/2026 | Editar y borrar una receta es del autor y de los administradores. **El administrador lo es de toda la aplicación** (`User::esAdmin()`): ve todas las recetas, también las privadas, y puede editarlas y borrarlas. Las «Notas» privadas siguen sin mostrarse en la ficha a nadie más que al autor (aunque el administrador las ve en el formulario de edición). | Decidido |
| 12/12/2026 | La dificultad reutiliza la escala de los temas (`TemaType::DIFICULTADES`, 1 a 5 estrellas). Si las escalas divergen, moverla a un enum común. | Provisional |
| 12/12/2026 | El listado cuenta los ingredientes de cada receta cargando sus líneas (una consulta por receta). Con 53 recetas no se nota; si crece, contar en la consulta o usar `EXTRA_LAZY`. | Abierto |
| 12/12/2026 | Muchas elaboraciones empiezan con la URL de la receta original; sigue dentro del texto. Pasarlas a «Enlaces» (ver ideas de futuro). | Abierto |
| 12/12/2026 | La JSON de cada receta no incluye las notas privadas, y las cantidades se devuelven como número (`250`, `0.5`) o `null`. | Decidido |
| 12/12/2026 | Duplicados en los datos actuales según el detector: «Queso gratinar» / «Queso para gratinar» (seguro); variedades que conviene decidir: Harina / Harina de fuerza / de repostería / integral, Tomate / Tomate frito / Tomate frito casero / Tomate Cherry, Cuscús / Cuscús integral, Alubias / Alubias rojas cocidas. «AOVE» y «Aceite» son sinónimos que no detecta. Criterio propuesto: fusionar solo lo que es el mismo producto en la compra; las variedades se mantienen. | Abierto, decisión del administrador |
| 12/12/2026 | La fusión cambia las líneas con una consulta directa: no actualiza la fecha de modificación de las recetas afectadas (el contenido no cambia para el autor). Una receta puede quedar con dos líneas del mismo ingrediente; se conservan porque sus unidades pueden no ser sumables. | Decidido |
| 12/12/2026 | Los mensajes flash se pintan con el filtro `raw` en `base.html.twig`; los de ingredientes escapan el nombre en el controlador. Convendría quitar el `raw` de la plantilla base y revisar los mensajes que dependen de él. | Resuelto: `base.html.twig` escapa todos los mensajes y se quitó el escapado manual del controlador |
| 12/12/2026 | Al ser el catálogo pequeño, el listado de ingredientes filtra y ordena en PHP. Si crece a miles, pasar el recuento a la consulta y paginar. | Provisional |
| 12/12/2026 | Básicos de despensa iniciales: Agua, AOVE, Aceite y Pimienta negra (no hay «Sal» en los datos). Es una propuesta: el administrador lo cambia al editar cada ingrediente. Marcar como básico algo caro o que no siempre se tiene (el AOVE, por ejemplo) hará que «¿Qué cocino?» no avise de que falta. | Provisional, revisar |
| 12/12/2026 | «¿Qué cocino?» calcula en PHP cargando todas las recetas visibles con sus líneas (una consulta). Con cientos de recetas va bien; con miles, pasar el cálculo a SQL. | Provisional |
| 12/12/2026 | En «¿Qué cocino?» un ingrediente que salga en varias líneas de la misma receta cuenta una vez. Lo que falta se lista en el orden de la receta. Las recetas sin ingredientes no salen. | Decidido |
| 12/12/2026 | «Que lleve» admite varios ingredientes y exige todos (Y); «Sin» excluye las que lleven alguno (O). No hay «que lleve alguno de…». | Decidido |
| 12/12/2026 | Las 53 recetas actuales no tienen cantidades ni raciones, así que sus listas de la compra salen con todo «sin cantidad». Las cantidades aparecerán según se completen las recetas (ver el primer problema de esta tabla). | Abierto |
| 12/12/2026 | Redondeo de la lista: g y ml a enteros (y a kg o l desde 1000, con dos decimales); unidades, latas y paquetes hacia arriba (4,5 huevos → 5); el resto de unidades (cucharadas, tazas...) con dos decimales. Una cantidad sin unidad cuenta como unidades. | Decidido |
| 12/12/2026 | Si una receta no dice para cuántas raciones es, sus cantidades se toman tal cual (sin escalar) y se avisa al generar la lista. | Decidido |
| 12/12/2026 | Pasillos iniciales: propuesta de la migración por nombre (p. ej. huevos y levadura fresca en «Lácteos y huevos», agua en «Bebidas»). El administrador los cambia al editar cada ingrediente; los ingredientes nuevos quedan en «Otros» hasta que se les ponga pasillo. | Provisional, revisar |
| 12/12/2026 | Una receta que deja de ser visible para el dueño del menú (su autor la hace privada) sigue en el menú con su título, sin enlace, y no aporta ingredientes a la lista; se avisa al generarla. | Decidido |
| 12/12/2026 | Cada «Lista de la compra» crea una lista nueva: no se actualiza la anterior, para no perder lo marcado o añadido a mano. Las listas viejas se borran a mano. | Decidido |
| 12/12/2026 | El enlace secreto de una lista permite verla y marcar o desmarcar lo comprado a cualquiera que lo tenga, sin caducidad. Se puede renovar (el anterior deja de funcionar) o anular. | Decidido |
| 12/12/2026 | Al fusionar ingredientes, los productos de las listas guardadas pasan al que se queda; su nombre en la lista no cambia (es una copia). | Decidido |
| 13/12/2026 | Un sustituto marcado en la primera fila (o tras quitar su principal) pasa a ser principal. Al quitar una principal en el formulario, su primer sustituto se convierte en principal. Lo opcional se decide en la principal y lo heredan sus sustitutos. | Decidido |
| 13/12/2026 | Si hay varios productos míos para un ingrediente, la lista del menú usa el habitual o, entre iguales, el primero por nombre. | Provisional |
| 13/12/2026 | Los envases solo se calculan si la cantidad es de una sola medida compatible con la del envase (g o kg con g o kg; ml o l con ml o l; ud con ud). Se redondea hacia arriba. | Decidido |
| 13/12/2026 | El supermercado de un enlace se deduce de su URL. Las cadenas conocidas (Froiz, Gadis, Eroski, Mercadona...) se reconocen por su nombre en el dominio; no se ha podido confirmar el dominio exacto de las tiendas online de Froiz y Gadis, así que no se exige ninguno. Una tienda nueva sale con su dominio hasta que se añada a `Util\Supermercado`. | Provisional, revisar con enlaces reales |
| 13/12/2026 | Las sugerencias de «Añadir a mano» se cargan en la página (datalist), con un máximo de 500 elementos a mano recientes. Si el catálogo crece mucho, pasar a una búsqueda con autocompletado en el servidor. | Provisional |
| 13/12/2026 | El analizador HTML de los tests avisa de un `<div>` sin cerrar en todas las páginas: viene de la plantilla base, no de la cocina. | Abierto |

---

## 8. Opcionales, sustitutos, productos y tiendas online

Análisis del 12/12/2026; **implementado el 13/12/2026** (ver 8.5, que resume lo que se hizo y en qué se aparta del análisis). Las subsecciones 8.1 a 8.4 conservan el análisis original.

### 8.1. Ingredientes opcionales y sustituibles

**Qué falta hoy:** cada línea de receta (`RecetaIngrediente`) es obligatoria y tiene un único ingrediente. «Perejil para decorar» o «nata (o leche evaporada)» solo pueden ir en la nota de la línea, y ni «¿Qué cocino?» ni la lista de la compra lo entienden.

**Propuesta:** dos campos nuevos en `RecetaIngrediente`.

- `opcional` (sí/no): la receta sale bien sin ello. En la ficha se ve atenuado y con «(opcional)».
- `alternativaDe` (otra línea de la misma receta, o nada): la línea es un sustituto de otra. Cada alternativa es una línea completa con su cantidad y su unidad, porque no siempre se cambia uno por uno (50 g de mantequilla ≈ 40 ml de aceite). En la ficha se ve como «200 ml de nata (o 200 ml de leche evaporada)». En el formulario, un botón «o bien…» bajo la línea añade la alternativa sangrada.

Descartado: una tabla global de sustitutos por ingrediente (nata ↔ leche evaporada) como única fuente. Lo que vale como sustituto depende de la receta. Una tabla global podría servir más adelante para *sugerir* alternativas (ver «sinónimos» en ideas de futuro).

**Cómo afectaría a cada parte:**

| Parte | Comportamiento propuesto |
|---|---|
| «¿Qué cocino?» | Lo opcional no cuenta como «falta», pero se avisa («sin perejil, que es opcional»). Un ingrediente con alternativas está cubierto si se tiene cualquiera de ellas. |
| Filtro «Que lleve» | Una receta cuenta si el ingrediente aparece como principal o como alternativa. |
| Lista de la compra (primera versión) | Entra la línea principal; las alternativas no. Lo opcional entra con el detalle «opcional, para X», para quitarlo si no se quiere. |
| Lista de la compra (más adelante) | Al añadir la comida al menú, o al generar la lista, elegir la alternativa y si se incluyen los opcionales. Se guardaría en `MenuComida`. Con «Mi despensa», la lista elegiría sola la alternativa que ya hay en casa. |
| Escalado por raciones | No cambia. |
| Datos actuales | Todas las líneas quedan obligatorias y sin alternativa; no hay que migrar datos. |

### 8.2. Productos no alimenticios y habituales

**Qué hay hoy:** la lista admite productos «a mano» (texto libre, `ListaCompraItem::manual`), pero no recuerda nada: el papel higiénico hay que escribirlo cada vez.

**Por qué no reutilizar `Ingrediente`:** es un catálogo común que gestiona el administrador y sirve para escribir recetas. Meter ahí el detergente ensuciaría el selector de las recetas, y la marca o el formato que compra cada casa es personal.

**Propuesta, en dos pasos:**

1. **Paso barato, sin entidades nuevas:** autocompletar el campo «Añadir producto» con los ingredientes y con lo que el usuario ya escribió a mano en sus listas anteriores. Al elegir uno, se rellenan su pasillo y su última cantidad.
2. **Entidad `Producto` por usuario («Mis productos»):** lo que se compra de verdad, con marca y formato.

   | Campo | Contenido |
   |---|---|
   | `user` | Dueño del producto. |
   | `nombre` | Por ejemplo, «Leche entera Larsa 1 l» o «Papel higiénico». |
   | `pasillo` | Pasillo del súper. |
   | `ingrediente` | Opcional. Enlaza la leche concreta con el ingrediente «Leche». Los productos no alimenticios no tienen. |
   | `formato` | Opcional. Cantidad y unidad por envase, por ejemplo 1 l. |
   | `habitual` | Sí/no, con su cantidad de siempre. |

   En la lista habría un botón «Añadir habituales». Mostraría los productos habituales con casillas (todos marcados) para quitar lo que esa semana no hace falta y añadir el resto de una vez. Es la idea de las «plantillas» de la sección 6.

   `ListaCompraItem` tendría además `producto` (opcional), igual que ya tiene `ingrediente`.

**Qué permitiría además:**
- Al generar la lista desde el menú, el ingrediente «Leche» se mostraría como «tu» producto (Leche entera Larsa).
- Con el formato, se pasaría la cantidad a envases: 875 ml → «1 brik».
- Es el sitio natural para los enlaces del supermercado (8.3).

Cuando existan los **grupos** (familia o casa), los productos deberían ser del grupo y no de cada persona.

### 8.3. Enlazar con la tienda online del supermercado (Froiz, Gadis…)

**Enlazar es fácil y no tiene riesgo:**
- Entidad `ProductoEnlace` con `producto`, `supermercado` y `url` (la URL de la ficha del producto en esa tienda).
- El supermercado podría ser un enum o una tabla pequeña con nombre, dominio y logo.
- Se validaría que la URL sea del dominio de ese supermercado.
- Un producto puede tener enlaces a varios súper, porque se compra en uno u otro según la semana.

**Facilitar el pedido, por niveles:**

| Nivel | Qué es | Valoración |
|---|---|---|
| 1. «Modo súper» en la lista | Eliges el supermercado y cada producto muestra su enlace a la ficha de esa tienda. Lo abres, lo añades al carrito allí y lo marcas como comprado aquí. Los que no tienen enlace se señalan para buscarlos y guardar el enlace la primera vez. | Recomendado. Se hace sin depender de nadie y no se rompe si la tienda cambia su web. |
| 2. Coincidir con las listas que ya tenéis en el súper | La lista avisa de qué productos ya están en tu lista guardada de la tienda («ya está en tu lista de Gadis»). Así solo se añade a mano lo nuevo de la semana. | Útil, pero depende de marcarlo a mano: la app no puede leer esas listas. |
| 3. Llenar el carrito automáticamente | La app añadiría los productos al carrito de la tienda. No conocemos que Froiz ni Gadis tengan una API pública (habría que comprobarlo). Sin ella habría que imitar las peticiones internas de su web con la sesión del usuario. | No recomendado en el servidor: obliga a guardar las contraseñas de la tienda, se rompe con cualquier cambio de su web y puede ir contra sus condiciones de uso. Como experimento, solo una extensión del navegador o un bookmarklet que funcione en el navegador del usuario, con su propia sesión, leyendo la lista por su enlace secreto. |

**También descartado:** leer precios o fichas de las tiendas automáticamente (scraping). Si interesa el precio, se apunta a mano en el producto.

### 8.4. Orden propuesto

1. Autocompletar «Añadir producto» con lo ya escrito (8.2, paso 1). Pequeño y se nota enseguida.
2. `Producto` y habituales (8.2, paso 2).
3. Enlaces al súper y «modo súper» (8.3, niveles 1 y 2).
4. Ingredientes opcionales y alternativas (8.1). Es independiente de lo anterior y se puede hacer en cualquier momento. Aprovecharlo del todo pide decidir cómo se eligen las alternativas en el menú.

### 8.5. Lo implementado (13/12/2026)

**8.1, opcionales y sustitutos.** `RecetaIngrediente` tiene `opcional` y `alternativaDe` (clave a otra línea, SET NULL). En el formulario cada fila tiene las casillas «Opcional» y «o bien (sustituye al de arriba)»; `Receta::renumerarLineas()` enlaza cada sustituto con la principal anterior y le copia el «opcional». `Receta::getGruposLineas()` da cada principal con sus sustitutos.

| Parte | Comportamiento |
|---|---|
| Ficha y vista de cocina | «50 g Mantequilla (o 40 ml Aceite)»; lo opcional atenuado con la etiqueta «opcional». El selector de raciones escala también los sustitutos. |
| JSON de la receta | Campos `opcional` y `alternativa` (sustituye a la principal anterior). |
| «¿Qué cocino?» | Una principal con sus sustitutos cuenta como un ingrediente, cubierto con cualquiera de ellos. Lo opcional no cuenta en el total; si falta, sale en «Sin lo opcional: …». Lo que falta se dice con sus sustitutos: «Nata (o Leche evaporada)». |
| Filtro «Que lleve» | Cuenta también los sustitutos y lo opcional. |
| Filtro «Sin» | Descarta solo si el ingrediente es una línea obligatoria y principal sin ningún sustituto fuera de «Sin». |
| Lista de la compra | Entra la principal; el detalle dice «se puede cambiar por …». Lo opcional entra con «Opcional · …» (o «; opcional en X» si otra receta lo necesita). |

**8.2, paso 1, sugerencias.** El campo «Producto» de «Añadir a mano» sugiere (servicio `ListaCompraSugerencias`), por este orden: mis productos, lo que ya escribí a mano en mis listas (con la última cantidad) y los ingredientes. Al elegir uno se rellenan su pasillo y su cantidad si están vacíos. Lo añadido a mano se enlaza con mi producto o con el ingrediente si el nombre coincide, y toma su pasillo si no se eligió.

**8.2, paso 2, «Mis productos»** (`/mis-productos`, entidad `Producto`, privada de cada usuario):
- Campos: nombre (único por usuario, sin distinguir mayúsculas), pasillo, ingrediente, envase (cantidad y unidad: g, kg, ml, l o ud), habitual y cantidad de siempre.
- En la lista:
  - «Añadir habituales» enseña los habituales marcados, salvo los que ya están en la lista.
  - El botón de marcador de cada producto lo guarda en «Mis productos».
- Al generar la lista desde el menú, el ingrediente sale como mi producto (el habitual o, si hay varios, el primero por nombre). Si el envase es compatible, dice cuántos hacen falta: «1,75 l (2 × 1 l)».
- Al fusionar ingredientes, mis productos pasan al que se queda.

**8.3, enlaces y «modo súper».**
- `ProductoEnlace`: URL de la ficha y «ya está en mi lista guardada de esa tienda». No hay lista cerrada de supermercados: se deduce de la URL (`Util\Supermercado`). Las cadenas conocidas por su nombre en el dominio (tienda.froiz.com → Froiz, gadisline.com → Gadis); las demás, por su dominio. Solo un enlace por supermercado y producto.
- En la lista, «Comprar en: Froiz / Gadis…» (los supermercados de mis enlaces, `?super=`) pone en cada producto pendiente:
  - «Abrir en Gadis» (pestaña nueva, `noopener noreferrer`);
  - la etiqueta «ya en tu lista de Gadis»;
  - o «sin enlace», con un atajo para guardarlo y añadir el enlace, que vuelve a la lista en el mismo modo.
- Un resumen cuenta lo que ya está en tu lista de la tienda, lo que tiene enlace y lo que no.
- El nivel 3 (llenar el carrito automáticamente) no se hace, como se propuso.

**Migración** `Version20261213090840`, sin cambios de datos. Copia previa de `receta_ingrediente` y `lista_compra_item` en `var/backups/cocina-antes-seccion8-20261213.sql`. Se ha probado hacia atrás y hacia delante.

**Tests:**
- `tests/Cocina/IngredientesOpcionalesTest.php` (4) y `ProductoTest.php` (7).
- Además se probaron en MariaDB los sustitutos (la clave a la propia tabla, quitar la principal y borrar la receta) y el flujo producto → lista → modo súper.
- Suite completa: 152 tests en verde.
