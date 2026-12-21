# Etiquetas privadas y listas compartidas por etiqueta

Análisis del 21/12/2026. **Implementado el mismo día** lo decidido en la sección 5 (lo hecho, en la sección 6). Afecta al cancionero (temas) y a las recetas.

Las secciones 1 a 4 conservan el análisis original: describen cómo estaba todo antes del cambio.

---

## 1. Cómo estaba (antes del 21/12/2026)

- **Cada usuario tiene sus etiquetas.** `TemaEtiqueta` y `RecetaEtiqueta` tienen dueño (`user`) y un nombre único por dueño. Comparten la interfaz `EtiquetaInterface` y el transformador `EtiquetasToStringTransformer`.
- **Solo el dueño del tema etiqueta.** Las etiquetas se ponen en el formulario de edición, y se crean a nombre del propietario del contenido (también si edita el administrador). Nadie puede clasificar con sus etiquetas un tema ajeno, aunque lo vea.
- **Problema 1: las etiquetas se ven en público.** La ficha de un tema muestra sus etiquetas a cualquiera que la vea: a otros usuarios si el tema es «Usuarios registrados», y a cualquiera con el enlace si es «Todos». Una etiqueta como «Marcos» o «Boda de Ana» queda a la vista. Lo mismo pasa con las recetas.
- **Problema 2: el filtro mezcla etiquetas de todos.** El filtro del listado ofrece las etiquetas de todos los temas que el usuario puede ver (`findNombresVisiblesPara`), juntando las de distintos dueños por nombre («Rock» y «rock»). Filtrar por «Marcos» incluye temas de otros usuarios que tengan su propia etiqueta «Marcos».
- **No hay pantalla para gestionarlas:** no se pueden renombrar, fusionar, borrar ni ver cuántos temas tiene cada una.

---

## 2. Etiquetas privadas (base para todo lo demás)

**Regla:** una etiqueta es una clasificación personal. Solo la ve su dueño, salvo que él la comparta (sección 3).

- **Dónde se ven:** en la ficha, el atril y el listado solo salen las etiquetas del usuario que mira. Un visitante sin cuenta no ve ninguna. Hace falta `Tema::getEtiquetasDe(User)` y su equivalente en recetas.
- **El filtro:** el filtro «Etiqueta» ofrece solo las mías y filtra solo por las mías.
- **Etiquetar lo que veo, aunque no sea mío:** un recuadro «Mis etiquetas» en la ficha de cualquier tema visible. No hay que cambiar la base de datos: la tabla `tema_tema_etiqueta` ya une un tema con una etiqueta que tiene dueño, así que cada fila es «mi clasificación de ese tema».
  - En el formulario de edición, el campo de etiquetas pasa a tocar solo las etiquetas del usuario que edita. Así, el administrador no pone ni quita etiquetas del autor.
  - Es necesario para el caso de Marcos: el grupo de temas puede incluir temas públicos de otros usuarios.
- **«Mis etiquetas»** (pantalla nueva): cada etiqueta con su número de temas, y acciones para renombrar, fusionar (renombrar a un nombre que ya existe) y borrar (se quita de los temas; los temas no se tocan). También es el sitio para compartirla (sección 3).
- **Datos actuales:** no hay que migrar nada. Al pasar a privadas, las etiquetas que ya existen dejan de verse para quien no es su dueño.

---

## 3. Compartir el listado de una etiqueta: opciones

Caso: «Quiero pasarle a Marcos, que no tiene cuenta, un grupo de temas. Les pongo la etiqueta *Marcos* y le mando un enlace».

### Opción A: enlace secreto de la etiqueta, respetando la visibilidad de cada tema (la que se pidió)

- La etiqueta tiene un enlace secreto, como la lista de la compra: un token aleatorio que se puede crear, renovar y anular. El enlace abre una página pública con el nombre de la etiqueta y sus temas.
- Cada visitante ve solo los temas que ya podía ver:

  | Quién abre el enlace | Temas que ve |
  |---|---|
  | Sin cuenta | Los públicos («Todos») |
  | Registrado | Los públicos y los de «Usuarios registrados» |
  | El dueño | Todos |

  Cada tema enlaza a su ficha normal, que ya aplica esas mismas reglas.
- Al dueño se le avisa al compartir: «De 12 temas, quien no tenga cuenta verá 5; 4 son privados y 3 solo los ven usuarios registrados». Una vista previa «Así lo verá alguien sin cuenta» ayuda a comprobarlo.
- **A favor:** no abre nada que no estuviera ya abierto. Es sencillo y se parece a lo que ya existe (lista de la compra compartida).
- **En contra:** para que Marcos vea un tema privado, hay que hacerlo público para todo el mundo con su enlace, no solo para él.

### Opción B: el enlace da acceso a lo que contiene (como «cualquiera con el enlace» de Google Drive)

- Igual que A, pero el dueño puede marcar «quien tenga el enlace puede ver también mis temas privados y de registrados de esta etiqueta».
- Esos temas se abren por una ruta propia del enlace (`/compartido/{token}/tema/{id}`), solo si siguen teniendo la etiqueta. La ficha normal no cambia.
- **A favor:** comparte justo esos temas con Marcos, sin hacerlos públicos.
- **En contra:**
  - Un enlace filtrado expone contenido privado.
  - Quitar la etiqueta a un tema le quita el acceso, lo que es fácil de olvidar.
  - Solo tiene sentido para temas del propio usuario: nunca da acceso a temas privados de otros, aunque lleven mi etiqueta.
- **Propuesta:** como opción desmarcada por defecto, con aviso claro, y solo para los temas propios.

### Opción C: compartir con usuarios registrados concretos

- La etiqueta se comparte con personas de la aplicación, elegidas por correo o nombre. Les aparece en «Compartido conmigo» como «Marcos (de Óscar)».
- Lo que ven depende de la visibilidad de cada tema (como en A) o del permiso dado (como en B).
- **A favor:** no hay enlaces que se puedan filtrar. Es la base de los futuros **grupos genéricos**, porque compartir con un grupo es compartir con varios usuarios a la vez.
- **En contra:** Marcos tiene que registrarse.
- Se puede combinar con A: hoy un enlace y, cuando Marcos tenga cuenta, guardarse la lista compartida en la suya.

### Opción D: en vez de etiquetas, «Repertorios» (listas con orden)

- Una entidad aparte: una lista ordenada de temas con notas por tema («en Re», «la segunda, corta») que se comparte con enlace o con usuarios.
- **A favor:** sirve para un concierto o un ensayo, donde importa el orden. Las etiquetas no tienen orden.
- **En contra:** es otro concepto más que mantener.
- Puede convivir con las etiquetas: las etiquetas clasifican, y el repertorio se comparte y se toca.

### Recomendación

1. Primero, las **etiquetas privadas y «Mis etiquetas»** (sección 2). Hacen falta en todos los casos y corrigen el problema de privacidad que hay hoy.
2. Después, la **opción A** (enlace secreto respetando la visibilidad), con el aviso de cuántos temas verá cada uno y la vista previa. Cubre el caso de Marcos si los temas que se le pasan son públicos.
3. La **B**, más adelante y solo si hace falta pasar temas privados sin hacerlos públicos.
4. La **C**, cuando se diseñen los grupos genéricos.
5. La **D**, si se quiere preparar actuaciones o ensayos.

**Detalles de la opción A:**
- La página compartida no muestra el dueño ni sus otras etiquetas, y lleva `noindex`.
- Cada tema enlaza a su ficha o a su atril.
- El nombre de la etiqueta solo lo ve quien tiene el enlace.
- El enlace no caduca: se renueva o se anula a mano, como en la lista de la compra.

---

## 4. ¿Lo mismo para las recetas y otros contenidos?

Sí. `RecetaEtiqueta` ya funciona igual que `TemaEtiqueta`, con el mismo problema de privacidad, y las recetas tienen la misma visibilidad (`Visibilidad`). Hay tres maneras de reutilizarlo:

| Opción | Cómo | A favor | En contra |
|---|---|---|---|
| 1. Entidades separadas y código común | `TemaEtiqueta` y `RecetaEtiqueta` siguen igual. La gestión («Mis etiquetas»), la privacidad y el enlace secreto se escriben una vez (servicio, rasgo o trait y plantillas), con un parámetro para el tipo de contenido. | Cambio pequeño; cada catálogo sigue a lo suyo. | «Navidad» de temas y «Navidad» de recetas son dos etiquetas distintas. |
| 2. Una sola `Etiqueta` por usuario para todo | Una tabla de etiquetas, con una tabla de unión por tipo de contenido (`tema_etiqueta`, `receta_etiqueta`...). | Una misma etiqueta une contenidos distintos: un enlace «Cena de Navidad» con las recetas y los villancicos. «Mis etiquetas» es una sola pantalla con secciones. | Migración: unir las dos tablas de etiquetas actuales (por usuario y nombre). |
| 3. Etiquetado polimórfico (tipo + id) | Una única tabla de uso: `(etiqueta, tipo, id)`. | Cualquier contenido futuro sin tablas nuevas. | Sin claves foráneas reales y poco natural con Doctrine. No se recomienda. |

**Recomendación: la opción 2.** El caso de compartir un enlace con contenidos mezclados (recetas y canciones para una fiesta, o los temas y el menú de un fin de semana) es justo lo que la hace útil. Además encaja con los grupos genéricos que se diseñarán más adelante: compartir una etiqueta con un grupo valdría para todo. Si se prefiere ir poco a poco, la 1 sirve como primer paso y se puede migrar después a la 2.

---

## 5. Decisiones (21/12/2026)

| Tema | Decisión |
|---|---|
| Privacidad | **Las etiquetas pasan a ser privadas** (sección 2). |
| Etiquetar temas ajenos | **Descartado por ahora.** Queda como posibilidad futura (sección 7). Solo el dueño de un contenido le pone etiquetas. |
| Cómo compartir | **Opción A**: enlace secreto que respeta la visibilidad de cada contenido. |
| Opción B (el enlace da acceso a lo privado) | **Descartada.** |
| Opción C (compartir con usuarios concretos) | Sin grupos de usuarios por ahora; se pensará cuando la aplicación tenga más usuarios. |
| Opción D (repertorios con orden) | Interesante; **anotada para más adelante**. |
| Temas y recetas | **Cada funcionalidad tiene sus propias etiquetas** (opción 1 de la sección 4: `TemaEtiqueta` y `RecetaEtiqueta` separadas, con el código común). Se sigue separando por funcionalidad (cancionero, cocina...). |

---

## 6. Lo implementado (21/12/2026)

**Privacidad:**

- **Fichas y listados:** `Tema::getEtiquetasDe(User)` y `Receta::getEtiquetasDe(User)` dan solo las etiquetas del usuario. Las fichas y los listados de temas y recetas muestran solo esas. Sin cuenta, ninguna; el administrador tampoco ve las de otros.
- **Filtro «Etiqueta»:** ofrece solo las mías (`findNombresByUser`) y filtra solo por las mías, aunque otro usuario tenga una con el mismo nombre. Dos grafías de la misma etiqueta («Rock» y «rock») son una sola opción.
- **Formulario de edición:** si edita otra persona (el administrador), el campo «Etiquetas» no aparece (opción `con_etiquetas` de `TemaType` y `RecetaType`) y las etiquetas del dueño no se tocan.

**«Mis etiquetas»**, en `/tema/etiquetas` y `/receta/etiquetas`, con su entrada en el menú lateral y en los listados:

- **Listado:** cada etiqueta con su número de contenidos, desglosado por visibilidad, y si está compartida.
- **Ficha de cada etiqueta:**
  - lista de sus contenidos;
  - cambiar el nombre (si ya existe otra con ese nombre, se juntan);
  - borrarla (los contenidos no cambian);
  - compartirla.
- **Solo para su dueño:** a cualquier otro, también al administrador, le da 404.
- **Atajo desde el listado:** al filtrar el listado por una etiqueta mía aparece «Compartir esta lista».

**Enlace secreto** (`/tema/etiquetas/compartida/{token}`, `/receta/etiquetas/compartida/{token}`):

- **Gestión:** el enlace se crea, se renueva y se anula como el de la lista de la compra.
- **Antes de compartir:** la ficha de la etiqueta dice cuántos contenidos verá quien no tiene cuenta, cuántos quien la tiene, y cuántos son privados.
- **Qué ve cada visitante** (según `TemaVoter`/`RecetaVoter` VIEW):

  | Quién | Qué ve |
  |---|---|
  | Sin cuenta | Lo público. Si hay contenidos de «Usuarios registrados», un aviso le invita a entrar. Los privados no se mencionan. |
  | Registrado | Además, lo de «Usuarios registrados». |
  | El dueño | Todo, con la visibilidad de cada uno y el aviso de lo que verán los demás. |

- **Qué no se revela:** la página no muestra al dueño ni sus otras etiquetas, y lleva `X-Robots-Tag: noindex, nofollow`. Cada contenido enlaza a su ficha normal (y al atril, en los temas).

**Código común:**

| Pieza | Qué hace |
|---|---|
| `EtiquetaCompartibleTrait` | El token y los métodos para compartir. |
| `EtiquetaRepositoryTrait` | Consultas comunes; los dos repositorios repetían el mismo código. |
| `EtiquetaGestor` | Contenidos, recuento, renombrar o fusionar, y borrar. |
| `AbstractEtiquetaController` | Las rutas se heredan. Los hijos `TemaEtiquetaController` y `RecetaEtiquetaController` solo dan su prefijo, su repositorio y sus textos. |
| `templates/etiqueta/` | Las plantillas comunes. |

**Migración y tests:**

- **Migración** `Version20261221151946`: añade la columna `token` (única, opcional) a `tema_etiqueta` y `receta_etiqueta`. No cambia datos y se ha probado hacia atrás y hacia delante.
- **Tests:** `tests/Cancionero/EtiquetasTest.php` (6) y `tests/Cocina/RecetaEtiquetasTest.php` (1). Además, `TemaControllerTest` comprueba ahora que el administrador no ve las etiquetas del autor.

---

## 7. Ideas de futuro

- **Etiquetar contenidos ajenos visibles** («Mis etiquetas» en la ficha de un tema de otro). No hace falta cambiar la base de datos: cada etiqueta ya tiene dueño. Lo que cambia es la ficha y el formulario de edición, que debe tocar solo las etiquetas de quien edita. En el enlace compartido, esos temas saldrían igual: cada visitante ve lo que ya podía ver.
- **Repertorios (opción D):** listas ordenadas de temas, con notas por tema, para ensayos y actuaciones, compartibles por enlace.
- **Compartir con usuarios concretos o con grupos (opción C)**, cuando existan los grupos genéricos.
- Que quien recibe el enlace y tiene cuenta pueda guardarse la lista.
- Color o descripción de cada etiqueta, y descripción visible en la página compartida («Temas para el viaje con Marcos»).
- Al fusionar dos etiquetas compartidas, conservar el enlace de la que desaparece (hoy deja de funcionar, y se avisa).

## 8. Problemas y decisiones provisionales

| Fecha | Tema | Estado |
|---|---|---|
| 21/12/2026 | Las etiquetas que ya existían pasan a ser privadas sin aviso a sus dueños: no hay datos que migrar, pero quien contara con que otros vieran sus etiquetas deja de tenerlo. | Decidido |
| 21/12/2026 | El enlace de una etiqueta no caduca; se renueva o se anula a mano. Quien lo tenga puede reenviarlo, pero solo da acceso a lo que ya era público (o de registrados, para quien tenga cuenta). | Decidido |
| 21/12/2026 | La página compartida no dice quién comparte la lista. Si hiciera falta, se podría añadir una descripción escrita por el dueño (ideas de futuro). | Provisional |
| 21/12/2026 | El estado de aprendizaje también es privado (sección 9). Sigue siendo una columna del tema, así que solo existe el del propietario. | Decidido |

## 9. Estado de aprendizaje privado (21/12/2026)

El «Estado de aprendizaje» (Por aprender, Aprendiendo, Dominado) es, como las etiquetas, información personal del propietario del tema.

- **Quién lo ve:** solo el propietario, en la ficha del tema. Sin cuenta, otro usuario o el administrador no lo ven.
- **Listado general:** el mismo día se quitaron del listado de temas (`/tema`) las columnas, los filtros y la ordenación por tonalidad, dificultad y estado. Una URL antigua con `?tonalidad=`, `?dificultad=`, `?estado=` u `?orden=` de esos campos se ignora y el listado sale completo, ordenado por título. Los tres datos siguen en la ficha y en el formulario del tema. (Durante unas horas el filtro y la ordenación por estado se limitaron a los temas propios; quedó sin uso al quitarlos.)
- **Edición por el administrador:** el campo no aparece y el estado no cambia. La opción del formulario `con_etiquetas` de `TemaType` pasa a llamarse `datos_personales` y cubre los dos campos.
- **Sin cambios en la base de datos.** El panel de control ya contaba solo los temas propios, y la página compartida de una etiqueta nunca mostró el estado.
- **Tests:** `tests/Cancionero/EstadoAprendizajeTest.php`.

**Idea de futuro:** si se llega a etiquetar temas ajenos (sección 7), tendría sentido llevar también un estado de aprendizaje propio de un tema ajeno. Haría falta sacar el estado del tema a una tabla por usuario y tema.
