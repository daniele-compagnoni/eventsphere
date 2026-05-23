/**
 * File: backend/config/schema.sql
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * Schema del Database PostgreSQL - EventSphere
 * Esecuzione: psql -U <utente> -d <nome_db> -f backend/config/schema.sql
 */

-- Abilita pgcrypto per gen_random_uuid() (disponibile nella maggior parte delle installazioni PG)
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- =============================================================
--  DOMINI DI CONTROLLO IN STILE ENUM
-- =============================================================

-- Ruoli utente
DO $$ BEGIN
    CREATE TYPE user_role AS ENUM ('customer', 'business', 'admin');
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

-- Stati dell'evento
DO $$ BEGIN
    CREATE TYPE event_status AS ENUM ('draft', 'published', 'cancelled', 'completed');
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

-- Stati del biglietto
DO $$ BEGIN
    CREATE TYPE ticket_status AS ENUM ('active', 'used', 'cancelled', 'refunded');
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

-- Stati della prenotazione
DO $$ BEGIN
    CREATE TYPE booking_status AS ENUM ('pending', 'confirmed', 'cancelled', 'refunded');
EXCEPTION WHEN duplicate_object THEN NULL;
END $$;

-- =============================================================
--  TABELLA: users
-- =============================================================
CREATE TABLE IF NOT EXISTS users (
    id              BIGSERIAL       PRIMARY KEY,
    uuid            UUID            NOT NULL DEFAULT gen_random_uuid() UNIQUE,
    email           VARCHAR(255)    NOT NULL UNIQUE,
    password_hash   VARCHAR(255)    NOT NULL,
    role            user_role       NOT NULL DEFAULT 'customer',
    first_name      VARCHAR(100)    NOT NULL,
    last_name       VARCHAR(100)    NOT NULL,
    -- Campi specifici per le aziende (nullable per i clienti)
    company_name    VARCHAR(255),
    vat_number      VARCHAR(50),
    avatar_url      VARCHAR(500),
    -- Eliminazione logica (soft-delete) e timestamp
    is_active       BOOLEAN         NOT NULL DEFAULT TRUE,
    email_verified  BOOLEAN         NOT NULL DEFAULT FALSE,
    created_at      TIMESTAMPTZ     NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ     NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_users_email  ON users (email);
CREATE INDEX IF NOT EXISTS idx_users_role   ON users (role);
CREATE INDEX IF NOT EXISTS idx_users_uuid   ON users (uuid);

-- =============================================================
--  TABELLA: categories
-- =============================================================
CREATE TABLE IF NOT EXISTS categories (
    id          BIGSERIAL       PRIMARY KEY,
    name        VARCHAR(100)    NOT NULL UNIQUE,
    slug        VARCHAR(100)    NOT NULL UNIQUE,
    description TEXT,
    icon        VARCHAR(50),     -- es. classe icona Bootstrap
    created_at  TIMESTAMPTZ     NOT NULL DEFAULT NOW()
);

-- Popolamento delle categorie predefinite
INSERT INTO categories (name, slug, description, icon) VALUES
    ('Music',       'music',        'Concerts, festivals, and live performances', 'music-note-beamed'),
    ('Technology',  'technology',   'Tech conferences, hackathons, and meetups',  'cpu'),
    ('Sports',      'sports',       'Sporting events and competitions',            'trophy'),
    ('Arts',        'arts',         'Exhibitions, galleries, and theatre',         'palette'),
    ('Business',    'business',     'Networking, workshops, and expos',            'briefcase'),
    ('Food',        'food',         'Food festivals, tastings, and culinary events','egg-fried')
ON CONFLICT (slug) DO NOTHING;

-- =============================================================
--  TABELLA: events
-- =============================================================
CREATE TABLE IF NOT EXISTS events (
    id              BIGSERIAL       PRIMARY KEY,
    uuid            UUID            NOT NULL DEFAULT gen_random_uuid() UNIQUE,
    organizer_id    BIGINT          NOT NULL REFERENCES users(id)       ON DELETE CASCADE,
    category_id     BIGINT                   REFERENCES categories(id)  ON DELETE SET NULL,

    -- Campi principali
    title           VARCHAR(255)    NOT NULL,
    slug            VARCHAR(255)    NOT NULL UNIQUE,
    description     TEXT,
    location        VARCHAR(500),
    city            VARCHAR(100),
    country         VARCHAR(100)    NOT NULL DEFAULT 'IT',

    -- Pianificazione
    start_at        TIMESTAMPTZ     NOT NULL,
    end_at          TIMESTAMPTZ     NOT NULL,

    -- Capacità e prezzi
    capacity        INTEGER         NOT NULL DEFAULT 0  CHECK (capacity >= 0),
    seats_booked    INTEGER         NOT NULL DEFAULT 0  CHECK (seats_booked >= 0),
    price           NUMERIC(10, 2)  NOT NULL DEFAULT 0.00 CHECK (price >= 0),
    currency        VARCHAR(3)      NOT NULL DEFAULT 'EUR',
    is_free         BOOLEAN         NOT NULL DEFAULT FALSE,

    -- Flusso di lavoro
    status          event_status    NOT NULL DEFAULT 'draft',
    featured        BOOLEAN         NOT NULL DEFAULT FALSE,
    cover_image     VARCHAR(500),   -- percorso relativo sotto public/assets/images/

    -- ─────────────────────────────────────────────────────────
    --  COLONNA METADATI JSONB
    --
    --  Memorizza dati flessibili e specifici per tipo di evento, es.:
    --  {
    --    "lineup":     ["DJ Alpha", "Band Zero"],
    --    "dress_code": "formal",
    --    "age_limit":  18,
    --    "sponsors":   ["ACME Corp", "TechHub"],
    --    "tags":       ["outdoor", "festival"],
    --    "social":     { "instagram": "@eventsphere" },
    --    "requirements": { "bring_id": true, "language": "EN" }
    --  }
    -- ─────────────────────────────────────────────────────────
    metadata        JSONB           NOT NULL DEFAULT '{}',

    -- Timestamp
    created_at      TIMESTAMPTZ     NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ     NOT NULL DEFAULT NOW()
);

-- Indici standard
CREATE INDEX IF NOT EXISTS idx_events_organizer  ON events (organizer_id);
CREATE INDEX IF NOT EXISTS idx_events_category   ON events (category_id);
CREATE INDEX IF NOT EXISTS idx_events_status     ON events (status);
CREATE INDEX IF NOT EXISTS idx_events_start_at   ON events (start_at);
CREATE INDEX IF NOT EXISTS idx_events_featured   ON events (featured);
CREATE INDEX IF NOT EXISTS idx_events_uuid       ON events (uuid);

-- Indice GIN per query JSONB veloci (es. WHERE metadata @> '{"dress_code":"formal"}')
CREATE INDEX IF NOT EXISTS idx_events_metadata   ON events USING GIN (metadata);

-- =============================================================
--  TABELLA: bookings
-- =============================================================
CREATE TABLE IF NOT EXISTS bookings (
    id              BIGSERIAL           PRIMARY KEY,
    uuid            UUID                NOT NULL DEFAULT gen_random_uuid() UNIQUE,
    user_id         BIGINT              NOT NULL REFERENCES users(id)  ON DELETE CASCADE,
    event_id        BIGINT              NOT NULL REFERENCES events(id) ON DELETE CASCADE,
    quantity        SMALLINT            NOT NULL DEFAULT 1 CHECK (quantity > 0),
    unit_price      NUMERIC(10, 2)      NOT NULL DEFAULT 0.00,
    total_price     NUMERIC(10, 2)      NOT NULL DEFAULT 0.00,
    booking_status  booking_status      NOT NULL DEFAULT 'pending',
    notes           TEXT,
    booked_at       TIMESTAMPTZ         NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ         NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, event_id)          -- un record di prenotazione per utente/evento (la quantità gestisce i posti multipli)
);

CREATE INDEX IF NOT EXISTS idx_bookings_user    ON bookings (user_id);
CREATE INDEX IF NOT EXISTS idx_bookings_event   ON bookings (event_id);
CREATE INDEX IF NOT EXISTS idx_bookings_status  ON bookings (booking_status);

-- =============================================================
--  TABELLA: tickets
-- =============================================================
CREATE TABLE IF NOT EXISTS tickets (
    id              BIGSERIAL       PRIMARY KEY,
    uuid            UUID            NOT NULL DEFAULT gen_random_uuid() UNIQUE,
    booking_id      BIGINT          NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    event_id        BIGINT          NOT NULL REFERENCES events(id)   ON DELETE CASCADE,
    user_id         BIGINT          NOT NULL REFERENCES users(id)    ON DELETE CASCADE,
    -- Payload univoco del codice QR (utilizzato per la generazione XML/XSLT)
    qr_code         VARCHAR(255)    NOT NULL UNIQUE,
    seat_number     VARCHAR(20),    -- posto assegnato facoltativo
    ticket_status   ticket_status   NOT NULL DEFAULT 'active',
    generated_at    TIMESTAMPTZ     NOT NULL DEFAULT NOW(),
    used_at         TIMESTAMPTZ,
    -- Dati extra per biglietto (es. livello di accesso speciale)
    extra           JSONB           NOT NULL DEFAULT '{}'
);

CREATE INDEX IF NOT EXISTS idx_tickets_booking  ON tickets (booking_id);
CREATE INDEX IF NOT EXISTS idx_tickets_event    ON tickets (event_id);
CREATE INDEX IF NOT EXISTS idx_tickets_user     ON tickets (user_id);
CREATE INDEX IF NOT EXISTS idx_tickets_qr       ON tickets (qr_code);
CREATE INDEX IF NOT EXISTS idx_tickets_status   ON tickets (ticket_status);

-- =============================================================
--  TRIGGER AUTO-AGGIORNAMENTO updated_at (condiviso da tutte le tabelle)
-- =============================================================
CREATE OR REPLACE FUNCTION trigger_set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DO $$ BEGIN
    CREATE TRIGGER set_updated_at_users
        BEFORE UPDATE ON users
        FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE TRIGGER set_updated_at_events
        BEFORE UPDATE ON events
        FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE TRIGGER set_updated_at_bookings
        BEFORE UPDATE ON bookings
        FOR EACH ROW EXECUTE FUNCTION trigger_set_updated_at();
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

-- =============================================================
--  TABELLA: reports
-- =============================================================
CREATE TABLE IF NOT EXISTS reports (
    id              SERIAL          PRIMARY KEY,
    reporter_id     INTEGER         NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    target_type     VARCHAR(50)     NOT NULL, -- 'event' oppure 'user'
    target_id       INTEGER         NOT NULL,
    reason          TEXT            NOT NULL,
    status          VARCHAR(20)     DEFAULT 'open', -- 'open', 'resolved', 'dismissed'
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_reports_reporter ON reports (reporter_id);
CREATE INDEX IF NOT EXISTS idx_reports_status   ON reports (status);



-- =============================================================
--  POPOLAMENTO: Utente Admin (password: Admin@1234)
-- =============================================================
INSERT INTO users (email, password_hash, role, first_name, last_name)
VALUES (
    'admin@eventsphere.local',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    'Super',
    'Admin'
) ON CONFLICT (email) DO NOTHING;