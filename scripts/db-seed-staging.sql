-- ============================================================
-- AB360 V3 — Seed de STAGING LOCAL
--
-- ⚠️  SOLO para el contenedor de staging (docker-compose.staging.yml).
--     NUNCA ejecutar contra producción: la contraseña de admin que siembra
--     está escrita aquí en claro, y los datos son inventados.
--
-- Se ejecuta automáticamente después de scripts/db-setup-production.sql la
-- primera vez que arranca el contenedor de MySQL. Para volver a sembrar desde
-- cero: npm run staging:reset (borra el volumen de datos).
--
-- Deliberadamente NO se copian datos de producción: son leads reales, con
-- nombre y email de personas. Un entorno de pruebas no es sitio para eso.
-- ============================================================

-- ── Cuenta del panel admin ───────────────────────────────────────────────────
-- dev@local.com / dev123 — las mismas credenciales que usaba el antiguo
-- public/admin/auth.local.php, para no cambiarle la costumbre a nadie.
--
-- La diferencia con auth.local.php es justo lo que este entorno viene a
-- arreglar: allí el login se saltaba (bypass) y la base era SQLite. Acá entra
-- por el auth.php REAL, con bcrypt y MySQL, igual que en producción.
INSERT INTO admin_users (email, password_hash) VALUES
    ('dev@local.com', '$2y$10$6CuqpUpybeVBTDhtndIgSubjy2pDdwsnEecICiG.wlccwuuT3B93O')
ON DUPLICATE KEY UPDATE id = id;

-- ── Newsletter ───────────────────────────────────────────────────────────────
INSERT INTO newsletter_subscribers (email, name, locale, privacy_accepted, source) VALUES
    ('ana.staging@example.com',  'Ana Staging',  'es', 1, 'footer'),
    ('marc.staging@example.com', 'Marc Staging', 'ca', 1, 'ebook')
ON DUPLICATE KEY UPDATE id = id;

-- ── Lead de bootcamp ─────────────────────────────────────────────────────────
INSERT INTO bootcamp_leads
    (name, email, role_name, company, locale, lunch, company_type, privacy_accepted, source) VALUES
    ('Laura Staging', 'laura.staging@example.com', 'Directora de operaciones',
     'Constructora Ficticia SL', 'es', 'yes', 'member', 1, 'programa')
ON DUPLICATE KEY UPDATE id = id;

-- ── Retos (landing del evento) ───────────────────────────────────────────────
INSERT INTO bootcamp_challenges
    (full_name, email, company, challenges, wants_contact, privacy_accepted, locale) VALUES
    ('Jordi Staging', 'jordi.staging@example.com', 'Promotora Ficticia SA',
     'predictive,dashboards', 1, 1, 'es');

-- ── Sesión de diagnóstico completa ───────────────────────────────────────────
-- Una sesión terminada, con sus 12 respuestas, su lead y su resultado, para
-- que el panel de admin no arranque vacío y se puedan probar los listados,
-- el detalle y la exportación.
INSERT INTO diagnostic_sessions (id, locale, profile, source, status, completed_at) VALUES
    ('staging-seed-session-0001', 'es', 'promotor_inversor', 'autodiagnostico', 'completed', NOW())
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO diagnostic_answers (session_id, question_index, dimension, option_index, option_score) VALUES
    ('staging-seed-session-0001',  0, 'A', 1,  30),
    ('staging-seed-session-0001',  1, 'A', 2,  70),
    ('staging-seed-session-0001',  2, 'A', 0,   0),
    ('staging-seed-session-0001',  3, 'B', 2,  70),
    ('staging-seed-session-0001',  4, 'B', 3, 100),
    ('staging-seed-session-0001',  5, 'B', 1,  30),
    ('staging-seed-session-0001',  6, 'C', 1,  30),
    ('staging-seed-session-0001',  7, 'C', 2,  70),
    ('staging-seed-session-0001',  8, 'C', 2,  70),
    ('staging-seed-session-0001',  9, 'D', 0,   0),
    ('staging-seed-session-0001', 10, 'D', 1,  30),
    ('staging-seed-session-0001', 11, 'D', 2,  70)
ON DUPLICATE KEY UPDATE option_score = VALUES(option_score);

INSERT INTO diagnostic_leads
    (session_id, first_name, last_name, company, role_name, email, challenge_text, privacy_accepted) VALUES
    ('staging-seed-session-0001', 'Nico', 'Staging', 'Promotora Ficticia SA',
     'Director de desarrollo', 'nico.staging@example.com',
     'Datos de prueba sembrados por scripts/db-seed-staging.sql.', 1)
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO diagnostic_results
    (session_id, profile, weighted_score, score_over_10, score_a, score_b, score_c, score_d,
     top_reto_1, top_reto_2, top_reto_3) VALUES
    ('staging-seed-session-0001', 'promotor_inversor', 44, 4.4, 33, 67, 57, 33,
     '01_1', '01_2', '02_1')
ON DUPLICATE KEY UPDATE weighted_score = VALUES(weighted_score);
