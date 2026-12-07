-- VOLCADO ANONIMIZADO para uso didáctico (2026-12-07).
-- Usuarios, correos, nombres, teléfonos, ubicaciones, fotos y tokens son ficticios.
-- Todos los usuarios de ejemplo tienen la contraseña de demostración: demo1234
-- (cámbiala o elimina estos usuarios en cualquier entorno accesible públicamente).
--
-- phpMyAdmin SQL Dump
-- version 5.2.1deb1+deb12u1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 07-12-2026 a las 09:53:22
-- Versión del servidor: 10.11.19-MariaDB-0+deb12u1
-- Versión de PHP: 8.2.35

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `mimejoridea`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `doctrine_migration_versions`
--

CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `doctrine_migration_versions`
--

INSERT INTO `doctrine_migration_versions` (`version`, `executed_at`, `execution_time`) VALUES
('DoctrineMigrations\\Version20251125215300', '2025-12-04 22:47:56', 23),
('DoctrineMigrations\\Version20251126083758', '2025-12-04 22:47:56', 12),
('DoctrineMigrations\\Version20251126091358', '2025-12-04 22:47:56', 56),
('DoctrineMigrations\\Version20251126124217', '2025-12-04 22:47:56', 17),
('DoctrineMigrations\\Version20251128122249', '2025-12-04 22:47:56', 45),
('DoctrineMigrations\\Version20251129161539', '2025-12-04 22:47:56', 12),
('DoctrineMigrations\\Version20251201223220', '2025-12-04 22:47:56', 130),
('DoctrineMigrations\\Version20251204081619', '2025-12-04 22:47:56', 50),
('DoctrineMigrations\\Version20251209235913', '2026-01-04 21:55:32', 280),
('DoctrineMigrations\\Version20251212194744', '2026-01-04 21:55:32', 79),
('DoctrineMigrations\\Version20251213225734', '2026-01-04 21:55:32', 7),
('DoctrineMigrations\\Version20251222234110', '2026-01-04 21:55:32', 12),
('DoctrineMigrations\\Version20260121181906', '2026-01-21 18:45:48', 31);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ingrediente`
--

CREATE TABLE `ingrediente` (
  `id` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `notas` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ingrediente`
--

INSERT INTO `ingrediente` (`id`, `nombre`, `notas`) VALUES
(1, 'Arroz', NULL),
(2, 'Pollo', NULL),
(3, 'Brócoli', NULL),
(4, 'Patatas', NULL),
(5, 'Huevos', NULL),
(6, 'Canelones', NULL),
(7, 'Atún en aceite de oliva', NULL),
(8, 'Tomate frito casero', NULL),
(9, 'Mantequilla', NULL),
(10, 'Harina', NULL),
(11, 'Leche', NULL),
(12, 'Pimienta negra', NULL),
(13, 'Queso para gratinar', NULL),
(14, 'Manzana', NULL),
(15, 'Limón', NULL),
(16, 'Agua', NULL),
(17, 'Canela', NULL),
(18, 'Pescado', NULL),
(19, 'Gambas', NULL),
(20, 'Cebolla', NULL),
(21, 'Ajo', NULL),
(22, 'Calabacín', NULL),
(23, 'Puerro', NULL),
(24, 'Caldo de pollo', NULL),
(25, 'Quesitos', NULL),
(26, 'AOVE', NULL),
(27, 'Guisantes congelados', NULL),
(28, 'Garbanzos cocidos', NULL),
(29, 'Pisto', NULL),
(30, 'Pimentón dulce', NULL),
(31, 'Vinagre', NULL),
(32, 'Cuscús integral', NULL),
(33, 'Zanahoria', NULL),
(34, 'Pimiento rojo', NULL),
(35, 'Calamares', NULL),
(36, 'Fideos', NULL),
(37, 'Harina de fuerza', NULL),
(38, 'Levadura fresca', NULL),
(39, 'Aceite', NULL),
(40, 'Queso de untar', NULL),
(41, 'Pimiento verde', NULL),
(42, 'Tomate', NULL),
(43, 'Costilla', NULL),
(44, 'Calabaza', NULL),
(45, 'Curry', NULL),
(46, 'Pasta', NULL),
(47, 'Salsa boloñesa', NULL),
(48, 'Queso gratinar', NULL),
(49, 'Avena', NULL),
(50, 'Pera', NULL),
(51, 'Macarrones', NULL),
(52, 'Tomate frito', NULL),
(53, 'Queso en polvo', NULL),
(54, 'Judías blancas cocidas', NULL),
(55, 'Lentejas', NULL),
(56, 'Espaguetis', NULL),
(57, 'Alcaparras', NULL),
(58, 'Verduras congeladas', NULL),
(59, 'Sésamo', NULL),
(60, 'Nachos', NULL),
(61, 'Ensalada', NULL),
(62, 'Aguacate', NULL),
(63, 'Queso semicurado', NULL),
(64, 'Arándanos deshidratados', NULL),
(65, 'Nueces', NULL),
(66, 'Pan de molde', NULL),
(67, 'Queso en lonchas', NULL),
(68, 'Jamón cocido', NULL),
(69, 'Alubias', NULL),
(70, 'Comino', NULL),
(71, 'Tomate Cherry', NULL),
(72, 'Queso Feta', NULL),
(73, 'Miel', NULL),
(74, 'Tahini', NULL),
(75, 'Dátiles', NULL),
(76, 'Levadura química', NULL),
(77, 'Harina de repostería', NULL),
(78, 'Harina integral', NULL),
(79, 'Panceta', NULL),
(80, 'Orégano', NULL),
(81, 'Alubias rojas cocidas', NULL),
(82, 'Cuscús', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `location`
--

CREATE TABLE `location` (
  `id` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `latitude` double NOT NULL,
  `longitude` double NOT NULL,
  `street` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `postcode` varchar(20) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `location`
--

INSERT INTO `location` (`id`, `address`, `latitude`, `longitude`, `street`, `city`, `state`, `postcode`, `country`, `user_id`) VALUES
(1, 'IES Chan do Monte, Rúa Chan do Monte, Marín, Pontevedra, 36911, España', 42.3895, -8.7098, 'Rúa Chan do Monte', 'Marín', 'Pontevedra', '36911', 'España', 1),
(2, 'Praza da Peregrina, Pontevedra, 36001, España', 42.4317, -8.6447, 'Praza da Peregrina', 'Pontevedra', 'Pontevedra', '36001', 'España', 1),
(6, 'Estación de autobuses, Pontevedra, 36003, España', 42.4215, -8.6339, 'Rúa da Estación', 'Pontevedra', 'Pontevedra', '36003', 'España', 1),
(7, 'Praza de España, Pontevedra, 36002, España', 42.4300, -8.6460, 'Praza de España', 'Pontevedra', 'Pontevedra', '36002', 'España', 4),
(8, 'IES Chan do Monte, Rúa Chan do Monte, Marín, Pontevedra, 36911, España', 42.3895, -8.7098, 'Rúa Chan do Monte', 'Marín', 'Pontevedra', '36911', 'España', 4),
(9, 'Praza do Concello, Poio, Pontevedra, 36994, España', 42.4460, -8.6800, 'Praza do Concello', 'Poio', 'Pontevedra', '36994', 'España', 5),
(10, 'IES Chan do Monte, Rúa Chan do Monte, Marín, Pontevedra, 36911, España', 42.3895, -8.7098, 'Rúa Chan do Monte', 'Marín', 'Pontevedra', '36911', 'España', 5),
(11, 'Porto de Panxón, Nigrán, Pontevedra, 36340, España', 42.1450, -8.8200, 'Porto de Panxón', 'Nigrán', 'Pontevedra', '36340', 'España', 1),
(12, 'Igrexa de Tomeza, Pontevedra, 36158, España', 42.4000, -8.6300, 'Lugar de Tomeza', 'Pontevedra', 'Pontevedra', '36158', 'España', 1),
(13, 'Praza Maior, Zamora, 49001, España', 41.5035, -5.7465, 'Praza Maior', 'Zamora', 'Zamora', '49001', 'España', 1),
(14, 'Plaza de Zocodover, Toledo, 45001, España', 39.8585, -4.0225, 'Plaza de Zocodover', 'Toledo', 'Toledo', '45001', 'España', 1),
(15, 'Piscinas de Campolongo, Pontevedra, 36001, España', 42.4273, -8.6440, 'Paseo de Campolongo', 'Pontevedra', 'Pontevedra', '36001', 'España', 1),
(16, 'Avenida de Vigo, Pontevedra, 36003, España', 42.4244, -8.6395, 'Avenida de Vigo', 'Pontevedra', 'Pontevedra', '36003', 'España', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `perfil_personal`
--

CREATE TABLE `perfil_personal` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `apellidos` varchar(100) DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `home_location_id` int(11) DEFAULT NULL,
  `work_location_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `perfil_personal`
--

INSERT INTO `perfil_personal` (`id`, `nombre`, `apellidos`, `fecha_nacimiento`, `telefono`, `user_id`, `home_location_id`, `work_location_id`) VALUES
(1, 'Ana', 'Ejemplo Uno', NULL, '600000001', 1, 2, 1),
(2, 'Brais', 'Ejemplo Dos', '2000-01-01', '600000002', 5, 9, 10),
(3, 'Carla', 'Ejemplo Tres', '2000-06-15', '600000003', 7, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receta`
--

CREATE TABLE `receta` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `titulo` varchar(255) NOT NULL,
  `notas` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `receta`
--

INSERT INTO `receta` (`id`, `user_id`, `titulo`, `notas`) VALUES
(3, 1, 'Garbanzos con Pisto', '<p>400g Garbanzos cocidos 400g Pisto AOVE Ajo Piment&oacute;n dulce Vinagre</p>'),
(4, 1, 'Fideos de calabacín', NULL),
(5, 1, 'Lasaña de Calabacín', 'Calabacín 2\r\nCarne picada 500 g\r\nCebolla 1\r\nChampiñones 300 g\r\nZanahoria 1\r\nSalsa de tomate 500 g\r\nPimienta negra\r\nQueso rallado\r\n\r\nNotas\r\nhttps://www.velocidad cuchara.com/bechamel-de -dieta/\r\n\r\nFuente\r\nhttps://www.pequerecetas.com/receta/lasana-de -calabacin/'),
(6, 1, 'Canelones de huevo y atún', '<p>6 raciones.</p>\r\n<p>Ingredientes:</p>\r\n<ul>\r\n<li>1 Caja 20 Placas Gallo</li>\r\n<li>3 huevos</li>\r\n<li>2 latas de at&uacute;n en aceite de oliva</li>\r\n<li>1 brick de tomate casero (Hacendado)</li>\r\n<li>Bechamel\r\n<ul>\r\n<li>40g mantequilla</li>\r\n<li>40g harina</li>\r\n<li>500ml leche</li>\r\n<li>pimienta negra</li>\r\n</ul>\r\n</li>\r\n<li>1 bolsa queso para gratinar</li>\r\n</ul>'),
(7, 1, 'Tortilla de patata', NULL),
(8, 1, 'Ensalada de brotes verdes', '<p>2 raciones 1 bolsa de brotes verdes 2 tomates 1 aguacate 1 lata de at&uacute;n Queso semicurado Pipas peladas Ar&aacute;ndanos deshidratados</p>'),
(9, 1, 'Sandwich de pavo', '<ol>\r\n<li>Pan de molde</li>\r\n<li>Queso</li>\r\n<li>Pavo o jam&oacute;n cocido</li>\r\n</ol>'),
(10, 1, 'Cuscús con verduras y pavo', '<p>Raciones: 3</p>\r\n<p>Ingredientes:</p>\r\n<ol>\r\n<li>190 gr Cusc&uacute;s integral (Planeta Huerto)</li>\r\n<li>190 gr Agua</li>\r\n<li>50 gr AOVE</li>\r\n<li>Ajo</li>\r\n<li>100 gr Zanahoria</li>\r\n<li>250 gr Calabac&iacute;n</li>\r\n<li>130 gr Pimiento rojo</li>\r\n<li>Pavo o pollo</li>\r\n</ol>\r\n<p>Preparaci&oacute;n Thermomix:</p>\r\n<ol>\r\n<li>Picar: calabac&iacute;n, zanahoria, pimiento, aceite. 8 seg., Vel 5</li>\r\n<li>Sofre&iacute;r: 8 min, 100&deg;C, Vel 1</li>\r\n<li>Cocer (Mariposa): Cusc&uacute;s, agua y sal. 4 min, 70&deg;C, Vel. 1</li>\r\n</ol>'),
(11, 1, 'Pasta con huevo cocido', NULL),
(12, 1, 'Tortilla de coliflor', NULL),
(13, 1, 'Crema de Calabaza', '<p><a href=\"https://www.google.com/amp/s/elcomidista.elpais.com/elcomidista/2015/11/17/receta/1447783054_899636.amp.html\" target=\"_blank\" rel=\"noopener\">Receta El Comidista</a></p>\r\n<ol>\r\n<li>30gr AOVE</li>\r\n<li>2-3 dientes de ajo</li>\r\n<li>80gr cebolla</li>\r\n<li>60gr puerro</li>\r\n<li>80gr pimiento rojo\r\n<ol>\r\n<li>Picar y sofre&iacute;r (15\')</li>\r\n</ol>\r\n</li>\r\n<li>150gr zanahoria</li>\r\n<li>670gr Calabaza</li>\r\n<li>1 Manzana</li>\r\n<li>Especias: piment&oacute;n dulce, curry\r\n<ol>\r\n<li>Picar y rehogar (15\')</li>\r\n</ol>\r\n</li>\r\n<li>Agua hasta cubrir\r\n<ol>\r\n<li>Cocer (20\')</li>\r\n<li>Triturar</li>\r\n</ol>\r\n</li>\r\n</ol>'),
(14, 1, 'Arroz con Pollo', NULL),
(15, 1, 'Pescado a la plancha', '<ul>\r\n<li>Pescado (Lubina, ....)</li>\r\n</ul>'),
(16, 1, 'Nuggets de verdura', NULL),
(17, 1, 'Pizza casera', '<p>Harina fuerza</p>\r\n<p>Harina</p>\r\n<p>Aceite</p>\r\n<p>Levadura fresca</p>'),
(18, 1, 'Arroz con leche', '<p><a href=\"https://www.google.com/amp/s/www.velocidadcuchara.com/arroz-con-leche-de-libro/amp/\" target=\"_blank\" rel=\"noopener\">Receta Thermomix</a></p>'),
(19, 1, 'Brócoli con patatas y huevos', '<p><a href=\"https://www.velocidadcuchara.com/brocoli-con-patatas-y-huevos-al-varoma/\" target=\"_blank\" rel=\"noopener\">Receta Thermomix</a></p>'),
(20, 1, 'Lomo merluza al vapor', '<p><a href=\"https://www.velocidadcuchara.com/merluza-al-limon-en-el-varoma-thermomix/\">https://www.velocidadcuchara.com/merluza-al-limon-en-el-varoma-thermomix/</a></p>\r\n<p>&nbsp;</p>'),
(21, 1, 'Compota de Manzana', '<p><a href=\"https://www.recetasderechupete.com/compota-de-manzana-casera/12509/\">Receta en recetasderechupete.com</a></p>'),
(22, 1, 'Arroz amarillo', '<p><a href=\"https://www.aplicandoblw.com/2017/07/28/receta-de-arroz-con-pollo-adaptada-para-bebes/\">https://www.aplicandoblw.com/2017/07/28/receta-de-arroz-con-pollo-adaptada-para-bebes/</a></p>'),
(23, 1, 'Tortilla de calabacín y patata', '<p><a href=\"https://elfogondelatlantico.es/tortilla-de-calabacin-thermomix/\">https://elfogondelatlantico.es/tortilla-de-calabacin-thermomix/</a></p>\r\n<p>&nbsp;</p>\r\n<p>450g de calabac&iacute;n y patata</p>\r\n<p>60g de Aove</p>\r\n<p>5 huevos</p>\r\n<p>&nbsp;</p>\r\n<p>Receta adaptada:</p>\r\n<p>Echar el aceite, el calabac&iacute;n y la patata en la TMX.&nbsp;</p>\r\n<p>Triturar 10seg Velocidad 4</p>\r\n<p>Sofreir 20min aprox, 120&deg;C, giro inverso cuchara (mejor velocidad 1).</p>\r\n<p>Comprobar que est&aacute; pochado.&nbsp;</p>\r\n<p>A&ntilde;adir los huevos y pasar a sart&eacute;n vuelta y vuelta.&nbsp;</p>'),
(24, 1, 'Albóndigas de pescado', '<p><a href=\"https://www.google.com/amp/s/www.velocidadcuchara.com/albondigas-de-pescado-en-salsa/amp/\">https://www.google.com/amp/s/www.velocidadcuchara.com/albondigas-de-pescado-en-salsa/amp/</a></p>'),
(25, 1, 'Espaguetis  salsa boloñesa', NULL),
(26, 1, 'Burguer', NULL),
(27, 1, 'Crema de judías blancas y verduras', '<p>Dificultad</p>\r\n<p>f&aacute;cil</p>\r\n<p>Tiempo de preparaci&oacute;n</p>\r\n<p>5min</p>\r\n<p>Tiempo total</p>\r\n<p>30min</p>\r\n<p>Raciones</p>\r\n<p>6 raciones</p>\r\n<p>Ingredientes</p>\r\n<p>100 g de zanahoria en trozos</p>\r\n<p>200 g de puerro en rodajas</p>\r\n<p>100 g de cebolla en cuartos</p>\r\n<p>250 g de patata en trozos</p>\r\n<p>1000 g de agua</p>\r\n<p>400 g de jud&iacute;as blancas cocidas (en conserva) (lavadas y escurridas)</p>\r\n<p>20 g de aceite de oliva virgen extra (y un chorrito m&aacute;s para servir)</p>'),
(28, 1, 'Crema de Guisantes', '<p><a href=\"https://www.velocidadcuchara.com/crema-de-guisantes/\" target=\"_blank\" rel=\"noopener\">https://www.velocidadcuchara.com/crema-de-guisantes/</a></p>\r\n<p>Ingredientes</p>\r\n<ol>\r\n<li>50 g de aceite de oliva virgen extra</li>\r\n<li>300 g de puerro o mezcla de puerro y cebolla</li>\r\n<li>600 g de guisantes congelados</li>\r\n<li>650 g de caldo de jam&oacute;n, verduras o ave -o agua y pastilla de caldo</li>\r\n<li>2 cucharadas de queso de untar o quesitos.</li>\r\n</ol>\r\n<p>El puerro se puede cambiar por cebolla, el queso de untar por quesitos.</p>\r\n<p><strong>Preparaci&oacute;n:</strong></p>\r\n<ol>\r\n<li>Pon en el vaso el puerro y el aceite y trocea 4 segundos en velocidad 4. Cocina 12 minutos, 120&ordm;C o Varoma, velocidad 2.</li>\r\n<li>Incorpora los guisantes y reh&oacute;galos durante 8 minutos, 120&ordm;C o Varoma, velocidad 2.</li>\r\n<li>A&ntilde;ade el caldo y programa 7 minutos, Varoma, velocidad 3.</li>\r\n<li>Acabado el tiempo rectifica el punto de sal, incorpora las 2 cucharadas de queso ARLA&reg; deja que baje un poco la temperatura y tritura 2-3 minutos en velocidad 7 para que te quede una crema perfecta.</li>\r\n</ol>\r\n<p>Notas:</p>\r\n<p>Decora al gusto, con picatostes, puerro frito o alfalfa y otros brotes</p>\r\n<p>&nbsp;</p>\r\n<p>Variante:</p>\r\n<ul>\r\n<li>Zanahoria o alguna otra verdura en el primer paso.</li>\r\n<li>400g de guisantes</li>\r\n<li>500ml de caldo (de pollo o verdura)</li>\r\n<li>Jam&oacute;n serrano o bacon crujiente para acompa&ntilde;ar</li>\r\n</ul>'),
(29, 1, 'Pescado vapor', NULL),
(30, 1, 'Lentejas', NULL),
(31, 1, 'Cordón Bleu', NULL),
(32, 1, 'Guiso ternera', NULL),
(33, 1, 'Nuggets de pavo', '<p>Nuggets de pavo con arroz</p>'),
(34, 1, 'Pasta con atún', NULL),
(35, 1, 'Muslos de pollo guisado con patata', NULL),
(36, 1, 'Arroz blanco', NULL),
(37, 1, 'Pescado a la gallega', '<p>Salsa gallega:</p>\r\n<p>&nbsp;</p>\r\n<p><a href=\"https://www.google.com/amp/s/estoyhechouncocinillas.com/2019/08/ajada.html/amp\">https://www.google.com/amp/s/estoyhechouncocinillas.com/2019/08/ajada.html/amp</a></p>\r\n<p>&nbsp;</p>'),
(38, 1, 'Fideos', '<p>&nbsp;</p>\r\n<p>Preparaci&oacute;n TM6:</p>\r\n<ol>\r\n<li>Vaso: 50ml AOVE, 1 cebolla peque&ntilde;a, 2 dientes de ajo, 80gr de pimiento rojo, 80gr pimiento verde.</li>\r\n<li>Triturar: 5s/v4</li>\r\n<li>Sofre&iacute;r: 8m/120&ordm;/vCuchara</li>\r\n<li>Agregar 500g costilla.</li>\r\n<li>Mariposa: 8m/120&ordm;/vReversoCuchara</li>\r\n<li>Agregar 500ml caldo, 2-3 tomates pelados en trozos, pimienta negra, (sal)</li>\r\n<li>30m/100&ordm;/vReversoCuchara</li>\r\n<li>Agregar 250g fideos n&ordm;2</li>\r\n<li>Cocer: 6m/100&ordm;/vReversoCuchara</li>\r\n</ol>'),
(39, 1, 'Revuelto', NULL),
(40, 1, 'Crema de Calabacín', '<p><a href=\"https://www.velocidadcuchara.com/crema-de-calabacin/\">https://www.velocidadcuchara.com/crema-de-calabacin/</a></p>'),
(41, 1, 'Hummus', '<ul>\r\n<li>1 o 2 ajos</li>\r\n<li>Bote de garbanzos (escurrir un poco)</li>\r\n<li>60 g. agua</li>\r\n<li>30 g. Zumo lim&oacute;n</li>\r\n<li>40 g. S&eacute;samo</li>\r\n<li>70 g. Aceite Oliva Virgen Extra</li>\r\n<li>Opcional: una pizca de sal</li>\r\n</ul>\r\n<p>Preparaci&oacute;n Thermomix:R</p>\r\n<ol>\r\n<li>Triturar v10</li>\r\n<li>Bajar con la esp&aacute;tula</li>\r\n<li>Triturar v10</li>\r\n</ol>\r\n<p>Servir con unas gotas de aceite, piment&oacute;n dulce y nachos o palitos.</p>\r\n<p>&nbsp;</p>'),
(42, 1, 'Calamares', NULL),
(44, 1, 'Macarrones con carne gratinados', NULL),
(45, 1, 'Nuggets pescado', NULL),
(46, 1, 'Avena con fruta', '<p>Preparaci&oacute;n en Thermomix:</p>\r\n<ol>\r\n<li>Pela y pica una pera u otra fruta (2s/v5)</li>\r\n<li>A&ntilde;ade 40gr de avena y 300gr de leche</li>\r\n<li>Cocina en Thermomix: 13m/90&deg;/v2Reverso</li>\r\n<li>Servir con canela opcional</li>\r\n</ol>'),
(47, 1, 'Macarrones con atún', NULL),
(48, 1, 'Carne', NULL),
(49, 1, 'Pollo', NULL),
(50, 1, 'Pasta boloñesa', NULL),
(52, 1, 'Ensalada de Lentejas', '<p><a href=\"https://www.instagram.com/reel/CfUXaVzouNn/\" target=\"_blank\" rel=\"noopener\">https://www.instagram.com/reel/CfUXaVzouNn/</a></p>'),
(53, 1, 'Revuelto de verduras', NULL),
(54, 1, 'Ensalada de alubias', '<p><a href=\"https://www.lavanguardia.com/comer/recetas/20230830/9192745/ensalada-alubias-receta-gipsy-chef.html\">https://www.lavanguardia.com/comer/recetas/20230830/9192745/ensalada-alubias-receta-gipsy-chef.html</a></p>\r\n<p>Opcional:</p>\r\n<ul>\r\n<li>Alubias roja</li>\r\n<li>Ma&iacute;z&nbsp;</li>\r\n</ul>\r\n<p><a href=\"https://www.elespanol.com/cocinillas/recetas/ensaladas/20210222/ensalada-alubias-rojas-receta-ligera-toque-mexicano/1002243825598_30.html\">https://www.elespanol.com/cocinillas/recetas/ensaladas/20210222/ensalada-alubias-rojas-receta-ligera-toque-mexicano/1002243825598_30.html</a></p>\r\n<p>&nbsp;</p>'),
(55, 1, 'Bizcocho G.', '<ul>\r\n<li>3-4 d&aacute;tiles + 110g. leche</li>\r\n<li>2 min/60&deg;c/Vel 2</li>\r\n</ul>\r\n<p>TRITURAR</p>\r\n<ul>\r\n<li>70 g. aceite de oliva</li>\r\n<li>1 huevo</li>\r\n<li>1 sobre levadura qu&iacute;mica</li>\r\n<li>100 g. harina reposter&iacute;a</li>\r\n<li>50g harina integral</li>\r\n<li>Rayadura de lim&oacute;n</li>\r\n</ul>\r\n<p>(Por orden)</p>\r\n<p>TRITURAR 1min/Vel 5</p>\r\n<p>HORNO 180&deg;C &iquest;30 min?</p>'),
(56, 1, 'Alubias con tomate y cuscús', '<p>Ingredientes para 4 personas:</p>\r\n<ul>\r\n<li>AOVE</li>\r\n<li>Ajo 2-3 dientes</li>\r\n<li>Cebolla 100-150g</li>\r\n<li>Pimiento rojo 100g</li>\r\n<li>Panceta (u otra carne) (Paquete 200g de panceta sin corteza La Selva de Mercadona)</li>\r\n<li>Especias: Or&eacute;gano, Pimienta negra</li>\r\n<li>Tomate frito casero 400g&nbsp;(Hacendado o Hida)&nbsp;</li>\r\n<li>Alubias rojas cocidas 400g</li>\r\n<li>Cusc&uacute;s 100g</li>\r\n</ul>\r\n<p>Preparaci&oacute;n:&nbsp;</p>\r\n<ol>\r\n<li>Se hace un Sofrito de ajo, cebolla y pimiento rojo con aceite de oliva</li>\r\n<li>A&ntilde;adir Panceta (u otra carne) en trozos peque&ntilde;os.</li>\r\n<li>Especias al gusto: Or&eacute;gano, Pimienta negra</li>\r\n<li>Cuando el sofrito est&eacute; listo y la carne cocinada se a&ntilde;aden las Alubias rojas cocidas y se remueve bien</li>\r\n<li>A&ntilde;adir Tomate frito casero</li>\r\n<li>A&ntilde;adir Cusc&uacute;s preparado aparte en un plato hondo echando agua hirviendo y dejando reposar seg&uacute;n instrucciones.</li>\r\n<li>Remover todo y servir.</li>\r\n</ol>\r\n<p>Inspirada en: <a href=\"https://www.directoalpaladar.com/recetas-de-legumbres-y-verduras/alubias-al-horno-con-salsa-de-tomate-cuscus-y-queso-feta-receta\">https://www.directoalpaladar.com/recetas-de-legumbres-y-verduras/alubias-al-horno-con-salsa-de-tomate-cuscus-y-queso-feta-receta</a></p>'),
(57, 1, 'Tarta de Zanahoria', '<p><a href=\"https://www.pequerecetas.com/receta/tarta-de-zanahoria-carrot-cake-thermomix/\" target=\"_blank\" rel=\"noopener\">Pequerecetas.com. Tarta de Zanahoria</a></p>');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `receta_ingrediente`
--

CREATE TABLE `receta_ingrediente` (
  `receta_id` int(11) NOT NULL,
  `ingrediente_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `receta_ingrediente`
--

INSERT INTO `receta_ingrediente` (`receta_id`, `ingrediente_id`) VALUES
(3, 21),
(3, 26),
(3, 28),
(3, 29),
(3, 30),
(3, 31),
(4, 22),
(6, 5),
(6, 6),
(6, 7),
(6, 8),
(6, 9),
(6, 10),
(6, 11),
(6, 12),
(6, 13),
(7, 4),
(7, 5),
(7, 26),
(8, 7),
(8, 42),
(8, 61),
(8, 62),
(8, 63),
(8, 64),
(8, 65),
(9, 66),
(9, 67),
(9, 68),
(10, 2),
(10, 16),
(10, 21),
(10, 22),
(10, 26),
(10, 32),
(10, 33),
(10, 34),
(13, 14),
(13, 20),
(13, 21),
(13, 23),
(13, 26),
(13, 30),
(13, 33),
(13, 34),
(13, 44),
(13, 45),
(14, 1),
(14, 2),
(17, 10),
(17, 37),
(17, 38),
(17, 39),
(18, 1),
(18, 11),
(18, 17),
(19, 3),
(19, 4),
(19, 5),
(21, 14),
(21, 15),
(21, 16),
(21, 17),
(22, 1),
(23, 4),
(23, 5),
(23, 22),
(23, 26),
(24, 18),
(24, 19),
(24, 20),
(27, 4),
(27, 20),
(27, 23),
(27, 24),
(27, 26),
(27, 33),
(27, 54),
(28, 23),
(28, 24),
(28, 26),
(28, 27),
(28, 40),
(29, 4),
(29, 18),
(34, 7),
(34, 21),
(34, 52),
(34, 53),
(34, 56),
(34, 57),
(36, 1),
(36, 16),
(36, 21),
(38, 12),
(38, 20),
(38, 21),
(38, 24),
(38, 26),
(38, 34),
(38, 36),
(38, 41),
(38, 42),
(38, 43),
(40, 4),
(40, 20),
(40, 22),
(40, 23),
(40, 24),
(40, 25),
(40, 26),
(41, 15),
(41, 16),
(41, 21),
(41, 26),
(41, 28),
(41, 59),
(41, 60),
(42, 35),
(44, 46),
(44, 47),
(44, 48),
(46, 11),
(46, 17),
(46, 49),
(46, 50),
(47, 7),
(47, 21),
(47, 26),
(47, 51),
(47, 52),
(47, 53),
(52, 55),
(53, 5),
(53, 21),
(53, 26),
(53, 58),
(54, 12),
(54, 15),
(54, 26),
(54, 69),
(54, 70),
(54, 71),
(54, 72),
(54, 73),
(54, 74),
(55, 5),
(55, 15),
(55, 39),
(55, 75),
(55, 76),
(55, 77),
(55, 78),
(56, 8),
(56, 12),
(56, 20),
(56, 21),
(56, 26),
(56, 34),
(56, 79),
(56, 80),
(56, 81),
(56, 82);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reset_password_request`
--

CREATE TABLE `reset_password_request` (
  `id` int(11) NOT NULL,
  `selector` varchar(20) NOT NULL,
  `hashed_token` varchar(100) NOT NULL,
  `requested_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `email` varchar(180) NOT NULL,
  `roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`roles`)),
  `password` varchar(255) NOT NULL,
  `is_verified` tinyint(1) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `enabled` tinyint(1) NOT NULL,
  `photo_filename` varchar(255) DEFAULT NULL,
  `new_email` varchar(180) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `user`
--

INSERT INTO `user` (`id`, `email`, `roles`, `password`, `is_verified`, `username`, `created_at`, `updated_at`, `last_login`, `enabled`, `photo_filename`, `new_email`) VALUES
(1, 'usuario1@example.com', '[]', '$2y$13$5zXXnQzdbeyEjeHpwQeNb.98Pd.b.wBq0WiaDLPQtWwM7WaEHBrQG', 1, 'usuario1', '2025-12-04 23:22:54', NULL, NULL, 1, NULL, NULL),
(2, 'usuario2@example.com', '[]', '$2y$13$5zXXnQzdbeyEjeHpwQeNb.98Pd.b.wBq0WiaDLPQtWwM7WaEHBrQG', 1, NULL, '2026-01-05 21:35:04', NULL, NULL, 1, NULL, NULL),
(3, 'usuario3@example.com', '[]', '$2y$13$5zXXnQzdbeyEjeHpwQeNb.98Pd.b.wBq0WiaDLPQtWwM7WaEHBrQG', 1, 'usuario3', '2026-01-08 23:06:25', NULL, NULL, 1, NULL, NULL),
(4, 'usuario4@example.com', '[]', '$2y$13$5zXXnQzdbeyEjeHpwQeNb.98Pd.b.wBq0WiaDLPQtWwM7WaEHBrQG', 1, 'usuario4', '2026-01-20 18:25:37', NULL, NULL, 1, NULL, NULL),
(5, 'usuario5@example.com', '[]', '$2y$13$5zXXnQzdbeyEjeHpwQeNb.98Pd.b.wBq0WiaDLPQtWwM7WaEHBrQG', 1, NULL, '2026-02-02 11:46:36', NULL, NULL, 1, NULL, NULL),
(7, 'usuario7@example.com', '[]', '$2y$13$5zXXnQzdbeyEjeHpwQeNb.98Pd.b.wBq0WiaDLPQtWwM7WaEHBrQG', 1, NULL, '2026-02-02 11:47:12', NULL, NULL, 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `viaje`
--

CREATE TABLE `viaje` (
  `id` int(11) NOT NULL,
  `fecha_hora` datetime NOT NULL,
  `plazas` smallint(6) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `start_location_id` int(11) NOT NULL,
  `end_location_id` int(11) NOT NULL,
  `conductor_id` int(11) NOT NULL,
  `estado` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `viaje`
--

INSERT INTO `viaje` (`id`, `fecha_hora`, `plazas`, `created_at`, `updated_at`, `start_location_id`, `end_location_id`, `conductor_id`, `estado`) VALUES
(7, '2026-01-21 10:20:00', 2, '2026-01-20 15:36:55', NULL, 6, 1, 1, 'Finalizado'),
(9, '2026-01-21 19:47:00', 2, '2026-01-21 18:48:08', '2026-01-21 18:54:31', 1, 6, 1, 'Cancelado'),
(10, '2026-01-28 10:20:00', 2, '2026-01-28 07:23:58', '2026-01-28 07:24:42', 7, 8, 4, 'Publicado'),
(13, '2026-02-06 14:30:00', 2, '2026-02-06 13:16:02', NULL, 11, 1, 1, 'Publicado'),
(14, '2026-09-10 16:24:00', 2, '2026-09-10 15:25:10', NULL, 15, 1, 1, 'Publicado'),
(15, '2026-11-20 10:07:00', 2, '2026-11-20 09:07:40', NULL, 2, 1, 1, 'Publicado');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `viaje_solicitud`
--

CREATE TABLE `viaje_solicitud` (
  `id` int(11) NOT NULL,
  `created_at` datetime NOT NULL,
  `viaje_id` int(11) NOT NULL,
  `pasajero_id` int(11) NOT NULL,
  `estado` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `viaje_solicitud`
--

INSERT INTO `viaje_solicitud` (`id`, `created_at`, `viaje_id`, `pasajero_id`, `estado`, `token`) VALUES
(3, '2026-01-20 18:28:34', 7, 4, 'Aceptada', 'b6fc525643c132a9505bc04f6bc9911dfb6872535b92c0cd0552046706c7ff94'),
(6, '2026-01-21 18:49:03', 9, 4, 'Cancelada por Conductor', '35d997acf54320e19466cf29178d373b7a83531c3edd4d66c28df056badccf16');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `doctrine_migration_versions`
--
ALTER TABLE `doctrine_migration_versions`
  ADD PRIMARY KEY (`version`);

--
-- Indices de la tabla `ingrediente`
--
ALTER TABLE `ingrediente`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_BFB4A41E3A909126` (`nombre`);

--
-- Indices de la tabla `location`
--
ALTER TABLE `location`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_5E9E89CBA76ED395` (`user_id`);

--
-- Indices de la tabla `perfil_personal`
--
ALTER TABLE `perfil_personal`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_1D374821A76ED395` (`user_id`),
  ADD UNIQUE KEY `UNIQ_1D374821BB811CC3` (`home_location_id`),
  ADD KEY `IDX_1D374821198CC14D` (`work_location_id`);

--
-- Indices de la tabla `receta`
--
ALTER TABLE `receta`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_B093494EA76ED395` (`user_id`);

--
-- Indices de la tabla `receta_ingrediente`
--
ALTER TABLE `receta_ingrediente`
  ADD PRIMARY KEY (`receta_id`,`ingrediente_id`),
  ADD KEY `IDX_F7A6A61354F853F8` (`receta_id`),
  ADD KEY `IDX_F7A6A613769E458D` (`ingrediente_id`);

--
-- Indices de la tabla `reset_password_request`
--
ALTER TABLE `reset_password_request`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_7CE748AA76ED395` (`user_id`);

--
-- Indices de la tabla `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `UNIQ_IDENTIFIER_EMAIL` (`email`),
  ADD UNIQUE KEY `UNIQ_8D93D649F85E0677` (`username`);

--
-- Indices de la tabla `viaje`
--
ALTER TABLE `viaje`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_1D41ED165C3A313A` (`start_location_id`),
  ADD KEY `IDX_1D41ED16C43C7F1` (`end_location_id`),
  ADD KEY `IDX_1D41ED16A49DECF0` (`conductor_id`);

--
-- Indices de la tabla `viaje_solicitud`
--
ALTER TABLE `viaje_solicitud`
  ADD PRIMARY KEY (`id`),
  ADD KEY `IDX_D9B975B394E1E648` (`viaje_id`),
  ADD KEY `IDX_D9B975B3704716FE` (`pasajero_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ingrediente`
--
ALTER TABLE `ingrediente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT de la tabla `location`
--
ALTER TABLE `location`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `perfil_personal`
--
ALTER TABLE `perfil_personal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `receta`
--
ALTER TABLE `receta`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT de la tabla `reset_password_request`
--
ALTER TABLE `reset_password_request`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1014;

--
-- AUTO_INCREMENT de la tabla `viaje`
--
ALTER TABLE `viaje`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `viaje_solicitud`
--
ALTER TABLE `viaje_solicitud`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `location`
--
ALTER TABLE `location`
  ADD CONSTRAINT `FK_5E9E89CBA76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`);

--
-- Filtros para la tabla `perfil_personal`
--
ALTER TABLE `perfil_personal`
  ADD CONSTRAINT `FK_1D374821198CC14D` FOREIGN KEY (`work_location_id`) REFERENCES `location` (`id`),
  ADD CONSTRAINT `FK_1D374821A76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`),
  ADD CONSTRAINT `FK_1D374821BB811CC3` FOREIGN KEY (`home_location_id`) REFERENCES `location` (`id`);

--
-- Filtros para la tabla `receta_ingrediente`
--
ALTER TABLE `receta_ingrediente`
  ADD CONSTRAINT `FK_F7A6A61354F853F8` FOREIGN KEY (`receta_id`) REFERENCES `receta` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `FK_F7A6A613769E458D` FOREIGN KEY (`ingrediente_id`) REFERENCES `ingrediente` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reset_password_request`
--
ALTER TABLE `reset_password_request`
  ADD CONSTRAINT `FK_7CE748AA76ED395` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `viaje`
--
ALTER TABLE `viaje`
  ADD CONSTRAINT `FK_1D41ED165C3A313A` FOREIGN KEY (`start_location_id`) REFERENCES `location` (`id`),
  ADD CONSTRAINT `FK_1D41ED16A49DECF0` FOREIGN KEY (`conductor_id`) REFERENCES `user` (`id`),
  ADD CONSTRAINT `FK_1D41ED16C43C7F1` FOREIGN KEY (`end_location_id`) REFERENCES `location` (`id`);

--
-- Filtros para la tabla `viaje_solicitud`
--
ALTER TABLE `viaje_solicitud`
  ADD CONSTRAINT `FK_D9B975B3704716FE` FOREIGN KEY (`pasajero_id`) REFERENCES `user` (`id`),
  ADD CONSTRAINT `FK_D9B975B394E1E648` FOREIGN KEY (`viaje_id`) REFERENCES `viaje` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
