# EventSphere

<div align="center">
  <img src="./docs/cover.png" alt="EventSphere Cover" width="80%">
</div>

> **Abstract:** EventSphere è una piattaforma web multi-attore per la gestione di eventi, sviluppata implementando un'architettura MVC custom in PHP. Il sistema integra logiche di Role-Based Access Control (RBAC), generazione dinamica di artefatti e un'interfaccia basata su DOM nativo, con l'inclusione di framework specifici limitata al soddisfacimento di precisi vincoli didattici.

## 1. Introduzione e Obiettivi

Il progetto, sviluppato per l'esame di _Tecnologie e Sistemi Web_ (Corso di Laurea in Ingegneria Informatica e Automatica, Sapienza Università di Roma), si propone di realizzare un sistema transazionale sicuro per la gestione di eventi su due fronti:

- **Organizzatore(B2B)**: utenti professionali che possono usare la piattaforma per promuovere i propri eventi e gestire le prenotazioni.
- **Cliente(B2C)**: utenti privati che possono utilizzare la piattaforma per scoprire eventi e prenotare biglietti.

L'obiettivo ingegneristico principale è l'implementazione rigorosa del pattern Model-View-Controller (MVC) _from scratch_. Questa scelta è stata dettata dalla volontà di dimostrare la piena padronanza del flusso dei dati e della separazione logica tra i layer di presentazione, business e persistenza, minimizzando l'astrazione introdotta da framework backend di terze parti.
Un altro chiaro vantaggio di questa implementazione è la riduzione dell'overhead dovuto a pesanti framework e all'ottimizzazione dei tempi d'esecuzione e del consumo di risorse.

## 2. Architettura di Sistema

Il sistema si basa su un'architettura client-server standard con orchestrazione dei flussi regolata da un router custom:

- **Pattern Architetturale:** MVC implementato tramite un motore di routing e dispatching nativo in PHP.
- **Gestione dei Dati:** Database relazionale orientato all'integrità referenziale. Si fa uso del costrutto `JSONB` per la gestione di metadati non strutturati associati agli eventi.
- **Controllo degli Accessi (RBAC):** Modello a privilegi decrescenti che isola tre attori principali: Amministratore (gestione piattaforma e moderazione), Organizzatore (creazione e business logic dell'evento) e Cliente (acquisto e consultazione).

## 3. Stack Tecnologico

- **Backend & Core Logic:** PHP 8.2. Impiego di _Strict Types_ e programmazione orientata agli oggetti per garantire robustezza e type safety.
- **Database:** PostgreSQL 12+.
- **Frontend:** L'architettura client è basata principalmente su HTML5, CSS3 (pattern _Glassmorphism_ ) e Vanilla JavaScript per l'interazione diretta con il DOM. L'integrazione di un componente isolato basato su Vue.js per la creazione della Dashboard di gestione per clienti e organizzatori risponde allo specifico vincolo accademico di impiegare tutte le tecnologie trattate nel corso, mantenendo al contempo il core dell'applicazione indipendente da framework pesanti.
- **Generazione Artefatti:** Pipeline che genera un payload XML con i dati grezzi provenienti dal database, unito ad un relativo foglio di stile XSLT genera un HTML che viene poi fornito alla libreria TCPDF che ne genera un PDF scaricabile dall'utente.

## 4. Installazione e Riproducibilità

### 4.1 Ambiente Containerizzato (Standard)

L'approccio raccomandato per garantire un ambiente di esecuzione deterministico sfrutta l'isolamento dei container.

**Prerequisiti:** `docker` e `docker-compose` installati sull'host.

```bash
# 1. Inizializzazione delle variabili d'ambiente
cp .env.example .env

# 2. Build delle immagini e avvio dei servizi
docker-compose up --build
```

Il servizio sarà esposto all'indirizzo `http://localhost:8000`. I parametri all'interno di `.env.example` sono pre-configurati per l'orchestrazione dei container. Resta ovviamente da impostare la propria utenza locale nel .env per la connessione al database PostgreSQL.

### 4.2 Ambiente Bare-Metal (Installazione Host-Based)

Per eseguire il server direttamente sulla macchina locale senza l'uso di container, sono richiesti: PHP 8.2+ (estensioni: `pdo_pgsql`, `xsl`, `gd`), PostgreSQL 12+ e Composer.

```bash
# 1. Inizializzazione e popolamento del database
psql -U tuo_utente -d tuo_db -f backend/config/schema.sql

# 2. Installazione dell'albero delle dipendenze
composer install

# 3. Avvio del web server di sviluppo nativo di PHP
php -S localhost:8000 -t public
```

_Nota:_ Prima dell'avvio, è imperativo modificare i parametri nel file `.env` affinché puntino all'istanza database locale (es. `DB_HOST=127.0.0.1`).

## 5. Profili di Collaudo

Il sistema supporta la registrazione dinamica di nuovi utenti. Per facilitare le fasi di validazione e la review accademica, sono forniti i seguenti account pre-popolati:

| Ruolo Logico       | Identificativo (Email)            | Credenziale     |
| :----------------- | :-------------------------------- | :-------------- |
| **Amministratore** | `admin@eventsphere.com`           | `Admin.1234`    |
| **Organizzatore**  | `k.takahashi@nippon-events.co.jp` | `Business.1234` |
| **Cliente**        | `lachlan.j@fastmail.com.au`       | `Customer.1234` |

## 6. Struttura dei Componenti (MVC Tree)

L'alberatura del repository rispecchia la separazione logica dei _concern_:

```text
├── backend/         # Server Backend
└── public/          # Client Frontend
```

## 7. Autori e Integrità Accademica

Tutte le logiche core, l'implementazione del pattern e la progettazione relazionale sono state sviluppate in conformità ai requisiti accademici da:

- **Daniele Compagnoni** (Matr. 2114420)
- **Ioan Vladut Leahu** (Matr. 1869240)
