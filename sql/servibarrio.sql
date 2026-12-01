-- ============================================================
-- ServiBarrio · Esquema completo + datos de demostración
-- Motor: MySQL / MariaDB (XAMPP)
-- Codificación: utf8mb4
-- Contraseña de todos los usuarios demo: Demo1234
-- ============================================================

DROP DATABASE IF EXISTS servibarrio;
CREATE DATABASE servibarrio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE servibarrio;

-- ------------------------------------------------------------
-- 1. USUARIOS
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  nombre             VARCHAR(120) NOT NULL,
  email              VARCHAR(150) NOT NULL UNIQUE,
  telefono           VARCHAR(25)  NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,
  rol                ENUM('vecino','profesional','admin') NOT NULL DEFAULT 'vecino',
  email_confirmado   TINYINT(1) NOT NULL DEFAULT 0,
  token_confirmacion CHAR(64) DEFAULT NULL,
  acepta_terminos_en DATETIME DEFAULT NULL,
  mayor_de_edad      TINYINT(1) NOT NULL DEFAULT 0,
  activo             TINYINT(1) NOT NULL DEFAULT 1,
  creado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. CATEGORÍAS DE SERVICIO
-- ------------------------------------------------------------
CREATE TABLE categorias (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  activa TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. PROFESIONALES (perfil + nivel de verificación 0-4)
-- ------------------------------------------------------------
CREATE TABLE profesionales (
  id                   INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id           INT NOT NULL UNIQUE,
  categoria_id         INT NOT NULL,
  zona                 VARCHAR(120) NOT NULL,
  descripcion          TEXT NOT NULL,
  anios_experiencia    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  nivel                TINYINT NOT NULL DEFAULT 0,
  nivel_actualizado_en DATE DEFAULT NULL,
  acepta_solicitudes   TINYINT(1) NOT NULL DEFAULT 1,
  estado               ENUM('publicado','suspendido','retirado') NOT NULL DEFAULT 'publicado',
  creado_en            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id)   REFERENCES usuarios(id)   ON DELETE CASCADE,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. SERVICIOS OFRECIDOS
-- ------------------------------------------------------------
CREATE TABLE servicios (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  profesional_id INT NOT NULL,
  titulo         VARCHAR(120) NOT NULL,
  descripcion    TEXT,
  precio         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  activo         TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (profesional_id) REFERENCES profesionales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. SOLICITUDES (proceso principal)
-- ------------------------------------------------------------
CREATE TABLE solicitudes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id     INT NOT NULL,
  profesional_id INT NOT NULL,
  descripcion    TEXT NOT NULL,
  metodo_pago    ENUM('efectivo','tarjeta','yappy','transferencia') NOT NULL DEFAULT 'efectivo',
  monto_acordado DECIMAL(10,2) DEFAULT NULL,
  estado         ENUM('pendiente','aceptada','completada','cancelada') NOT NULL DEFAULT 'pendiente',
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id)     REFERENCES usuarios(id)      ON DELETE CASCADE,
  FOREIGN KEY (profesional_id) REFERENCES profesionales(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. RESEÑAS (una por solicitud)
-- ------------------------------------------------------------
CREATE TABLE resenas (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  solicitud_id   INT NOT NULL UNIQUE,
  profesional_id INT NOT NULL,
  calificacion   TINYINT NOT NULL,
  comentario     TEXT,
  estado         ENUM('pendiente','publicada','oculta') NOT NULL DEFAULT 'pendiente',
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (solicitud_id)   REFERENCES solicitudes(id)   ON DELETE CASCADE,
  FOREIGN KEY (profesional_id) REFERENCES profesionales(id) ON DELETE CASCADE,
  CHECK (calificacion BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. RECLAMOS 
-- ------------------------------------------------------------
CREATE TABLE reclamos (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  orden_id   INT NOT NULL,
  usuario_id INT NOT NULL,
  motivo     TEXT NOT NULL,
  estado     ENUM('abierto','en_revision','resuelto','rechazado') NOT NULL DEFAULT 'abierto',
  resolucion TEXT DEFAULT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (orden_id)   REFERENCES ordenes_pago(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)     ON DELETE CASCADE
) ENGINE=InnoDB;


-- ------------------------------------------------------------
-- 8. ASCENSOS DE NIVEL
-- ------------------------------------------------------------
CREATE TABLE ascensos (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  profesional_id   INT NOT NULL,
  nivel_solicitado TINYINT NOT NULL,
  justificacion    TEXT NOT NULL,
  estado           ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  revisado_por     INT DEFAULT NULL,
  revisado_en      DATETIME DEFAULT NULL,
  nota_admin       VARCHAR(255) DEFAULT NULL,
  creado_en        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (profesional_id) REFERENCES profesionales(id) ON DELETE CASCADE,
  FOREIGN KEY (revisado_por)   REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. CAMBIOS DE CONTACTO (confirmación por código)
-- ------------------------------------------------------------
CREATE TABLE cambios_contacto (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id  INT NOT NULL,
  campo       ENUM('email','telefono') NOT NULL,
  valor_nuevo VARCHAR(150) NOT NULL,
  codigo_hash CHAR(64) NOT NULL,
  expira_en   DATETIME NOT NULL,
  usado       TINYINT(1) NOT NULL DEFAULT 0,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. AUDITORÍA DE CUENTA
-- ------------------------------------------------------------
CREATE TABLE auditoria_cuenta (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  accion     VARCHAR(60) NOT NULL,
  detalle    VARCHAR(255) DEFAULT NULL,
  ip         VARCHAR(45) DEFAULT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. MÉTODOS DE PAGO
-- ------------------------------------------------------------
CREATE TABLE metodos_pago (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id     INT NOT NULL,
  tipo           ENUM('efectivo','tarjeta','yappy','transferencia') NOT NULL,
  etiqueta       VARCHAR(60) DEFAULT NULL,
  ultimos4       CHAR(4) DEFAULT NULL,
  predeterminado TINYINT(1) NOT NULL DEFAULT 0,
  activo         TINYINT(1) NOT NULL DEFAULT 1,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 12. ÓRDENES DE PAGO (retención / liberación)
-- ------------------------------------------------------------
CREATE TABLE ordenes_pago (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  solicitud_id INT NOT NULL,
  referencia   CHAR(12) NOT NULL UNIQUE,
  monto        DECIMAL(10,2) NOT NULL,
  comision     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  moneda       CHAR(3) NOT NULL DEFAULT 'USD',
  metodo       ENUM('efectivo','tarjeta','yappy','transferencia') NOT NULL,
  estado       ENUM('pendiente','retenido','liberado','reembolsado','cancelado') NOT NULL DEFAULT 'pendiente',
  pasarela     VARCHAR(30) DEFAULT NULL,
  pasarela_id  VARCHAR(120) DEFAULT NULL,
  retenido_en  DATETIME DEFAULT NULL,
  liberado_en  DATETIME DEFAULT NULL,
  creado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13. MOVIMIENTOS DE PAGO
-- ------------------------------------------------------------
CREATE TABLE movimientos_pago (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  orden_id  INT NOT NULL,
  tipo      ENUM('cargo','retencion','liberacion','reembolso','comision') NOT NULL,
  monto     DECIMAL(10,2) NOT NULL,
  nota      VARCHAR(255) DEFAULT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (orden_id) REFERENCES ordenes_pago(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 14. TOKENS DE API
-- ------------------------------------------------------------
CREATE TABLE api_tokens (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expira_en  DATETIME NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- DATOS DE DEMOSTRACIÓN
-- ============================================================

INSERT INTO usuarios (nombre,email,telefono,password_hash,rol,email_confirmado,mayor_de_edad,acepta_terminos_en) VALUES
('Josephine Martínez','vecina@demo.pa','6000-1111','$2y$10$0nZ9o7jT0Q3mQ8hVgKJ0w.2b4cQx1sY5uH6zL9pR3tW8vN4mB7dF0','vecino',1,1,NOW()),
('Carlos Beitia','tecnico@demo.pa','6000-2222','$2y$10$0nZ9o7jT0Q3mQ8hVgKJ0w.2b4cQx1sY5uH6zL9pR3tW8vN4mB7dF0','profesional',1,1,NOW()),
('Ana Ríos','estudiante@demo.pa','6000-3333','$2y$10$0nZ9o7jT0Q3mQ8hVgKJ0w.2b4cQx1sY5uH6zL9pR3tW8vN4mB7dF0','profesional',1,1,NOW()),
('Admin ServiBarrio','admin@demo.pa','6000-0000','$2y$10$0nZ9o7jT0Q3mQ8hVgKJ0w.2b4cQx1sY5uH6zL9pR3tW8vN4mB7dF0','admin',1,1,NOW());


INSERT INTO categorias (nombre) VALUES
('Electricidad'),('Plomería'),('Carpintería'),('Pintura'),
('Aires acondicionados'),('Clases particulares'),('Jardinería'),('Mudanzas');

INSERT INTO profesionales (usuario_id,categoria_id,zona,descripcion,anios_experiencia,nivel,acepta_solicitudes) VALUES
(2,1,'Arraiján, Veracruz y Burunga','Instalaciones eléctricas residenciales, tableros y tomacorrientes. Trabajo con material propio y garantía escrita de 30 días.',12,3,1),
(3,6,'Ciudad de Panamá, vía virtual','Clases de matemáticas y programación básica para secundaria y universidad. Estudiante de Ingeniería de Sistemas, cuarto año.',2,2,1);

INSERT INTO servicios (profesional_id,titulo,descripcion,precio) VALUES
(1,'Instalación de tomacorrientes','Incluye hasta 4 puntos, cableado y prueba de carga.',45.00),
(1,'Revisión de tablero eléctrico','Diagnóstico, ajuste de breakers y reporte.',35.00),
(2,'Clase de matemáticas (1 hora)','Álgebra, funciones y preparación de exámenes.',15.00);

INSERT INTO solicitudes (usuario_id,profesional_id,descripcion,metodo_pago,monto_acordado,estado) VALUES
(1,1,'Necesito instalar dos tomacorrientes en la sala y uno en el cuarto principal.','tarjeta',45.00,'aceptada');

INSERT INTO ordenes_pago (solicitud_id,referencia,monto,comision,metodo,estado,retenido_en)
VALUES (1,'AB12CD34EF56',45.00,2.25,'tarjeta','retenido',NOW());

INSERT INTO movimientos_pago (orden_id,tipo,monto,nota) VALUES
(1,'cargo',45.00,'Orden creada'),
(1,'retencion',45.00,'Pago aprobado en modo prueba');
