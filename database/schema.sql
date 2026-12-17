-- Script de creación de base de datos para el sistema de Gimnasio (FORJA)
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL.
-- Es idempotente: puede ejecutarse varias veces (IF NOT EXISTS / ON CONFLICT / NOT EXISTS).
--
-- CREATE DATABASE gimnasio_db;  \c gimnasio_db;

-- =====================================================================
-- NÚCLEO (módulos originales)
-- =====================================================================

-- Tabla de Miembros (incluye consentimiento LOPDP art. 7-8)
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    privacy_consent BOOLEAN NOT NULL DEFAULT FALSE,
    consent_date TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Para bases creadas con la versión anterior del script
ALTER TABLE members ADD COLUMN IF NOT EXISTS privacy_consent BOOLEAN NOT NULL DEFAULT FALSE;
ALTER TABLE members ADD COLUMN IF NOT EXISTS consent_date TIMESTAMP;

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- INSTRUCTORES
-- =====================================================================
CREATE TABLE IF NOT EXISTS instructors (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    specialization VARCHAR(100),
    hire_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- MÓDULO 1: SERVICIOS
-- =====================================================================
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(30) NOT NULL CHECK (category IN ('training', 'nutrition', 'wellness', 'other')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL,
    description TEXT,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- MÓDULO 2: CASILLEROS
-- =====================================================================
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    location VARCHAR(30) NOT NULL CHECK (location IN ('men', 'women', 'general')),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    monthly_fee DECIMAL(10, 2) NOT NULL DEFAULT 5.00 CHECK (monthly_fee >= 0),
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_date IS NULL OR start_date IS NULL OR end_date >= start_date)
);

-- =====================================================================
-- MÓDULO 3: RUTINAS DE EJERCICIOS (+ detalle)
-- =====================================================================
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(30) NOT NULL CHECK (goal IN ('hypertrophy', 'strength', 'weight_loss', 'endurance', 'general')),
    level VARCHAR(20) NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL,
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    end_date DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'completed', 'cancelled')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (end_date IS NULL OR end_date >= start_date)
);

CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    exercise_name VARCHAR(100) NOT NULL,
    sets SMALLINT NOT NULL CHECK (sets BETWEEN 1 AND 10),
    reps SMALLINT NOT NULL CHECK (reps BETWEEN 1 AND 100),
    weight_kg DECIMAL(5, 2) CHECK (weight_kg >= 0),
    rest_seconds SMALLINT DEFAULT 60 CHECK (rest_seconds BETWEEN 0 AND 600),
    notes TEXT
);

-- =====================================================================
-- MÓDULO 4: ALIMENTACIÓN - DIETA SEMANAL (+ detalle)
-- Datos de salud = dato sensible (LOPDP art. 25-26): consentimiento explícito.
-- =====================================================================
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    instructor_id INTEGER REFERENCES instructors(id) ON DELETE SET NULL,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(30) NOT NULL CHECK (goal IN ('weight_loss', 'muscle_gain', 'maintenance')),
    daily_calories INTEGER NOT NULL CHECK (daily_calories BETWEEN 1000 AND 6000),
    week_start DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    health_consent BOOLEAN NOT NULL DEFAULT FALSE CHECK (health_consent),
    health_consent_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, week_start),
    CHECK (EXTRACT(ISODOW FROM week_start) = 1) -- la semana inicia en lunes
);

CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    meal_type VARCHAR(20) NOT NULL CHECK (meal_type IN ('breakfast', 'snack_am', 'lunch', 'snack_pm', 'dinner')),
    description TEXT NOT NULL,
    calories INTEGER CHECK (calories >= 0),
    protein_g DECIMAL(5, 1) CHECK (protein_g >= 0),
    UNIQUE (diet_plan_id, day_of_week, meal_type)
);

-- =====================================================================
-- MÓDULO 5: ACCESOS (entradas / salidas)
-- =====================================================================
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    check_in TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    check_out TIMESTAMP,
    access_granted BOOLEAN NOT NULL DEFAULT TRUE,
    denial_reason VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (check_out IS NULL OR check_out >= check_in),
    CHECK (access_granted OR denial_reason IS NOT NULL)
);

-- =====================================================================
-- MÓDULO 6: PRODUCTOS GYM (+ ventas)
-- =====================================================================
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    sku VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(30) NOT NULL CHECK (category IN ('supplement', 'accessory', 'beverage', 'apparel')),
    brand VARCHAR(50),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    cost DECIMAL(10, 2) CHECK (cost >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    expiration_date DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS product_sales (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price >= 0),
    total DECIMAL(10, 2) NOT NULL CHECK (total >= 0),
    sale_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- AUDITORÍA (LOPDP art. 37 y 47 - responsabilidad proactiva)
-- =====================================================================
CREATE TABLE IF NOT EXISTS audit_log (
    id SERIAL PRIMARY KEY,
    action VARCHAR(30) NOT NULL,
    entity VARCHAR(40) NOT NULL,
    entity_id INTEGER,
    ip VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- USUARIOS DEL PANEL (autenticación; contraseña con password_hash/bcrypt)
-- El primer administrador se crea desde las variables ADMIN_USER / ADMIN_PASS.
-- =====================================================================
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'recepcion' CHECK (role IN ('admin', 'recepcion')),
    last_login TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- PROSPECTOS (sitio comercial público: solicitud de clase de prueba)
-- Consentimiento LOPDP obligatorio (CHECK).
-- =====================================================================
CREATE TABLE IF NOT EXISTS leads (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    interest VARCHAR(30) NOT NULL DEFAULT 'general'
        CHECK (interest IN ('general', 'strength', 'weight_loss', 'classes', 'nutrition')),
    status VARCHAR(20) NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'contacted', 'converted', 'discarded')),
    consent BOOLEAN NOT NULL CHECK (consent),
    consent_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================================================================
-- ÍNDICES (PostgreSQL no indexa las FK automáticamente)
-- =====================================================================
CREATE INDEX IF NOT EXISTS ix_members_status ON members(status);
CREATE INDEX IF NOT EXISTS ix_payments_member_date ON payments(member_id, payment_date DESC);
CREATE INDEX IF NOT EXISTS ix_payments_date ON payments(payment_date);
CREATE INDEX IF NOT EXISTS ix_services_instructor ON services(instructor_id);
CREATE UNIQUE INDEX IF NOT EXISTS ux_locker_member ON lockers(member_id) WHERE member_id IS NOT NULL;
CREATE INDEX IF NOT EXISTS ix_routines_member ON routines(member_id);
CREATE INDEX IF NOT EXISTS ix_routine_ex_routine ON routine_exercises(routine_id);
CREATE INDEX IF NOT EXISTS ix_diet_meals_plan ON diet_meals(diet_plan_id);
CREATE INDEX IF NOT EXISTS ix_access_member_time ON access_logs(member_id, check_in DESC);
CREATE INDEX IF NOT EXISTS ix_access_time ON access_logs(check_in DESC);
CREATE INDEX IF NOT EXISTS ix_sales_product ON product_sales(product_id);
-- Reglas de negocio blindadas en la BD (evitan condiciones de carrera)
CREATE UNIQUE INDEX IF NOT EXISTS ux_routine_active ON routines(member_id) WHERE status = 'active';
CREATE UNIQUE INDEX IF NOT EXISTS ux_access_open ON access_logs(member_id)
    WHERE access_granted AND check_out IS NULL;

-- =====================================================================
-- DATOS DE EJEMPLO (fechas relativas a hoy para que el dashboard tenga vida)
-- =====================================================================
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

INSERT INTO members (name, email, phone, registration_date, status, privacy_consent, consent_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15', 'active', TRUE, '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20', 'active', TRUE, '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10', 'active', TRUE, '2024-03-10'),
    ('Andrea Salazar', 'andrea.salazar@email.com', '0991112233', CURRENT_DATE - 120, 'active', TRUE, CURRENT_DATE - 120),
    ('Luis Paredes', 'luis.paredes@email.com', '0992223344', CURRENT_DATE - 60, 'active', TRUE, CURRENT_DATE - 60),
    ('Gabriela Torres', 'gabriela.torres@email.com', '0993334455', CURRENT_DATE - 20, 'active', TRUE, CURRENT_DATE - 20),
    ('Santiago Mora', 'santiago.mora@email.com', '0994445566', CURRENT_DATE - 200, 'suspended', TRUE, CURRENT_DATE - 200),
    ('Valeria Cevallos', 'valeria.cevallos@email.com', '0995556677', CURRENT_DATE - 5, 'active', TRUE, CURRENT_DATE - 5)
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description)
SELECT * FROM (VALUES
    ('Yoga Matutino', 'Ana Martínez', '08:00:00'::TIME, 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', '18:00:00'::TIME, 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', '10:00:00'::TIME, 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento'),
    ('Spinning', 'Diego Villacís', '19:00:00'::TIME, 'Lunes a Viernes', 25, 'Cardio en bicicleta estática')
) AS v(name, instructor, schedule_time, schedule_days, capacity, description)
WHERE NOT EXISTS (SELECT 1 FROM classes);

-- Pagos: algunos vigentes, uno por vencer y uno vencido (para demostrar Accesos)
INSERT INTO payments (member_id, membership_type_id, amount, payment_date, payment_method)
SELECT m.id, mt.id, mt.price, v.pdate, v.method
FROM (VALUES
    ('juan.perez@email.com', 'Anual', CURRENT_DATE - 40, 'card'),
    ('maria.garcia@email.com', 'Mensual', CURRENT_DATE - 3, 'cash'),
    ('carlos.lopez@email.com', 'Mensual', CURRENT_DATE - 45, 'transfer'),
    ('andrea.salazar@email.com', 'Trimestral', CURRENT_DATE - 30, 'card'),
    ('luis.paredes@email.com', 'Mensual', CURRENT_DATE - 26, 'cash'),
    ('gabriela.torres@email.com', 'Mensual', CURRENT_DATE - 20, 'transfer'),
    ('valeria.cevallos@email.com', 'Mensual', CURRENT_DATE - 5, 'card'),
    ('andrea.salazar@email.com', 'Mensual', CURRENT_DATE - 75, 'cash'),
    ('luis.paredes@email.com', 'Mensual', CURRENT_DATE - 56, 'cash')
) AS v(email, mtype, pdate, method)
JOIN members m ON m.email = v.email
JOIN membership_types mt ON mt.name = v.mtype
WHERE NOT EXISTS (SELECT 1 FROM payments);

INSERT INTO instructors (name, email, phone, specialization, hire_date) VALUES
    ('Carlos Andrade', 'carlos.andrade@forja.ec', '0991234567', 'Musculación', '2023-02-01'),
    ('María Fernanda Ríos', 'mf.rios@forja.ec', '0987654300', 'Nutrición deportiva', '2023-06-15'),
    ('Diego Villacís', 'diego.villacis@forja.ec', '0998887766', 'CrossFit', '2024-01-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO services (name, category, price, duration_minutes, instructor_id, description) VALUES
    ('Entrenamiento personal', 'training', 15.00, 60,
        (SELECT id FROM instructors WHERE email = 'carlos.andrade@forja.ec'), 'Sesión 1 a 1 con plan progresivo'),
    ('Consulta nutricionista', 'nutrition', 25.00, 45,
        (SELECT id FROM instructors WHERE email = 'mf.rios@forja.ec'), 'Evaluación corporal + plan alimenticio'),
    ('Sauna y turco', 'wellness', 5.00, 30, NULL, 'Acceso al área húmeda'),
    ('Masaje deportivo', 'wellness', 20.00, 50, NULL, 'Descarga muscular post entrenamiento')
ON CONFLICT (name) DO NOTHING;

INSERT INTO lockers (code, location, status, member_id, monthly_fee, start_date, end_date)
SELECT v.code, v.loc, v.st, m.id, v.fee, v.sd, v.ed
FROM (VALUES
    ('H-01', 'men', 'occupied', 'juan.perez@email.com', 5.00, CURRENT_DATE - 10, CURRENT_DATE + 20),
    ('H-02', 'men', 'occupied', 'carlos.lopez@email.com', 5.00, CURRENT_DATE - 40, CURRENT_DATE - 10),
    ('H-03', 'men', 'available', NULL, 5.00, NULL::DATE, NULL::DATE),
    ('H-04', 'men', 'available', NULL, 5.00, NULL::DATE, NULL::DATE),
    ('M-01', 'women', 'occupied', 'maria.garcia@email.com', 5.00, CURRENT_DATE - 3, CURRENT_DATE + 27),
    ('M-02', 'women', 'occupied', 'andrea.salazar@email.com', 5.00, CURRENT_DATE - 15, CURRENT_DATE + 15),
    ('M-03', 'women', 'available', NULL, 5.00, NULL::DATE, NULL::DATE),
    ('M-04', 'women', 'available', NULL, 5.00, NULL::DATE, NULL::DATE),
    ('G-01', 'general', 'available', NULL, 4.00, NULL::DATE, NULL::DATE),
    ('G-02', 'general', 'maintenance', NULL, 4.00, NULL::DATE, NULL::DATE)
) AS v(code, loc, st, email, fee, sd, ed)
LEFT JOIN members m ON m.email = v.email
ON CONFLICT (code) DO NOTHING;

INSERT INTO routines (name, goal, level, member_id, instructor_id, start_date, end_date)
SELECT v.name, v.goal, v.lvl, m.id, i.id, CURRENT_DATE - 10, NULL
FROM (VALUES
    ('Full body inicial', 'general', 'beginner', 'juan.perez@email.com', 'carlos.andrade@forja.ec'),
    ('Hipertrofia torso/pierna', 'hypertrophy', 'intermediate', 'maria.garcia@email.com', 'diego.villacis@forja.ec')
) AS v(name, goal, lvl, email, iemail)
JOIN members m ON m.email = v.email
JOIN instructors i ON i.email = v.iemail
WHERE NOT EXISTS (SELECT 1 FROM routines);

INSERT INTO routine_exercises (routine_id, day_of_week, exercise_name, sets, reps, weight_kg, rest_seconds)
SELECT r.id, v.d, v.ex, v.s, v.r, v.w, v.rest
FROM (VALUES
    ('Full body inicial', 1, 'Sentadilla con barra', 4, 10, 40.0, 90),
    ('Full body inicial', 1, 'Press de banca', 4, 10, 30.0, 90),
    ('Full body inicial', 3, 'Peso muerto rumano', 3, 12, 35.0, 90),
    ('Full body inicial', 5, 'Remo con mancuerna', 3, 12, 14.0, 60),
    ('Hipertrofia torso/pierna', 2, 'Dominadas', 4, 8, 0.0, 120),
    ('Hipertrofia torso/pierna', 4, 'Prensa de pierna', 4, 12, 120.0, 90)
) AS v(rname, d, ex, s, r, w, rest)
JOIN routines r ON r.name = v.rname
WHERE NOT EXISTS (SELECT 1 FROM routine_exercises);

INSERT INTO diet_plans (member_id, instructor_id, name, goal, daily_calories, week_start, health_consent)
SELECT m.id, i.id, 'Definición semana 1', 'weight_loss', 2000,
       (date_trunc('week', CURRENT_DATE))::DATE, TRUE
FROM members m, instructors i
WHERE m.email = 'juan.perez@email.com' AND i.email = 'mf.rios@forja.ec'
  AND NOT EXISTS (SELECT 1 FROM diet_plans);

INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories, protein_g)
SELECT p.id, v.d, v.mt, v.descr, v.cal, v.prot
FROM (VALUES
    (1, 'breakfast', 'Bolón de verde pequeño + 2 huevos + café', 450, 22.0),
    (1, 'lunch', 'Arroz integral, pechuga a la plancha, menestra de lenteja, ensalada', 650, 45.0),
    (1, 'snack_pm', 'Yogur griego + guineo', 250, 15.0),
    (1, 'dinner', 'Corvina al vapor con verduras', 450, 38.0),
    (2, 'breakfast', 'Avena con frutilla y mantequilla de maní', 420, 18.0),
    (2, 'lunch', 'Seco de pollo (sin piel) con arroz integral', 700, 48.0),
    (2, 'dinner', 'Tortilla de claras con espinaca', 380, 32.0)
) AS v(d, mt, descr, cal, prot)
CROSS JOIN (SELECT id FROM diet_plans ORDER BY id LIMIT 1) p
WHERE NOT EXISTS (SELECT 1 FROM diet_meals);

-- Accesos de hoy repartidos por hora (alimenta el gráfico de afluencia)
INSERT INTO access_logs (member_id, check_in, check_out, access_granted, denial_reason)
SELECT m.id, CURRENT_DATE + v.cin::INTERVAL,
       CASE WHEN v.cout IS NULL THEN NULL ELSE CURRENT_DATE + v.cout::INTERVAL END,
       v.ok, v.reason
FROM (VALUES
    ('juan.perez@email.com', '06:05', '07:30', TRUE, NULL),
    ('andrea.salazar@email.com', '06:40', '08:00', TRUE, NULL),
    ('luis.paredes@email.com', '07:10', '08:20', TRUE, NULL),
    ('carlos.lopez@email.com', '07:30', NULL, FALSE, 'Membresía vencida'),
    ('gabriela.torres@email.com', '09:15', '10:30', TRUE, NULL),
    ('maria.garcia@email.com', '12:05', '13:00', TRUE, NULL),
    ('valeria.cevallos@email.com', '17:45', '19:00', TRUE, NULL),
    ('juan.perez@email.com', '18:10', '19:20', TRUE, NULL),
    ('santiago.mora@email.com', '18:20', NULL, FALSE, 'Miembro suspendido'),
    ('andrea.salazar@email.com', '18:30', '19:45', TRUE, NULL)
) AS v(email, cin, cout, ok, reason)
JOIN members m ON m.email = v.email
WHERE NOT EXISTS (SELECT 1 FROM access_logs);

INSERT INTO products (sku, name, category, brand, price, cost, stock, min_stock, expiration_date) VALUES
    ('SUP-WHEY-2LB', 'Proteína Whey 2 lb chocolate', 'supplement', 'Optimum Nutrition', 45.00, 32.00, 20, 5, '2027-08-30'),
    ('SUP-CREA-300', 'Creatina monohidratada 300 g', 'supplement', 'MuscleTech', 30.00, 20.00, 4, 5, '2027-12-31'),
    ('BEB-AGUA-600', 'Agua 600 ml', 'beverage', 'Tesalia', 0.75, 0.35, 100, 24, '2027-06-01'),
    ('BEB-ISO-500', 'Bebida isotónica 500 ml', 'beverage', 'Gatorade', 1.25, 0.70, 48, 24, '2027-03-15'),
    ('ACC-GUANT-M', 'Guantes de entrenamiento M', 'accessory', 'Everlast', 18.00, 10.00, 8, 3, NULL),
    ('APP-CAM-FORJA', 'Camiseta FORJA dry-fit', 'apparel', 'FORJA', 15.00, 7.00, 2, 5, NULL)
ON CONFLICT (sku) DO NOTHING;

INSERT INTO product_sales (product_id, quantity, unit_price, total, sale_date)
SELECT p.id, v.q, p.price, p.price * v.q, CURRENT_TIMESTAMP - v.ago::INTERVAL
FROM (VALUES
    ('BEB-AGUA-600', 12, '2 hours'), ('BEB-ISO-500', 6, '5 hours'),
    ('SUP-WHEY-2LB', 2, '1 day'), ('SUP-CREA-300', 3, '2 days'),
    ('BEB-AGUA-600', 20, '3 days'), ('ACC-GUANT-M', 1, '4 days')
) AS v(sku, q, ago)
JOIN products p ON p.sku = v.sku
WHERE NOT EXISTS (SELECT 1 FROM product_sales);

-- Dos personas entrenando ahora (contador en vivo del sitio y del dashboard)
INSERT INTO access_logs (member_id, check_in, access_granted)
SELECT m.id, CURRENT_TIMESTAMP - v.ago::INTERVAL, TRUE
FROM (VALUES ('andrea.salazar@email.com', '35 minutes'), ('luis.paredes@email.com', '20 minutes')) AS v(email, ago)
JOIN members m ON m.email = v.email
WHERE NOT EXISTS (SELECT 1 FROM access_logs WHERE check_out IS NULL AND access_granted);

-- Tokens de renovación (ADR CS-004): compartidos por todas las instancias del servidor
CREATE TABLE IF NOT EXISTS refresh_tokens (
    token_hash CHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    family CHAR(32) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP,
    revoked BOOLEAN NOT NULL DEFAULT FALSE
);
CREATE INDEX IF NOT EXISTS idx_refresh_tokens_family ON refresh_tokens(family);
CREATE INDEX IF NOT EXISTS idx_refresh_tokens_user ON refresh_tokens(user_id);
