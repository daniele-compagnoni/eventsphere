# EventSphere - Strato di Presentazione (Frontend)

## 1. Architettura del Frontend

Il livello di presentazione di EventSphere implementa un'architettura ibrida orientata all'ottimizzazione delle performance. Il sistema si allontana dal paradigma delle Single Page Application (SPA) monolitiche in favore di un approccio basato su **Server-Side Rendering (SSR)** gestito tramite PHP, integrando un'interattività progressiva a strati.

**Principali Scelte Architetturali:**

- **SSR e Pattern Template View:** Il rendering del markup è demandato al server tramite un layout master (`layouts/base.php`) che centralizza l'infrastruttura HTML, iniettando le viste dinamicamente per massimizzare la manutenibilità e le performance del sito.
- **Progressive Enhancement:** Le funzionalità di base sono gestite da moduli Vanilla JavaScript eseguiti in post-caricamento, prevenendo il blocco del main thread del browser.
- **Islands Architecture (Isolamento Reattivo):** L'impiego di framework dichiarativi (Vue.js) e Virtual DOM è confinato esclusivamente a specifici _bounded context_ ad alta densità di stato (es. Dashboard), mantenendo ridotto il footprint client-side globale.
- **Design System Zero-Dependency:** L'interfaccia adotta un linguaggio visivo basato sul _Glassmorphism_, implementato nativamente in CSS3 puro per abbattere l'overhead di rete derivante da framework di terze parti.
- **Disaccoppiamento Documentale (XSLT):** La logica di formattazione visiva dei documenti esportabili (PDF) è isolata dalla generazione dei dati grezzi tramite fogli di stile dichiarativi XSLT.

La topologia della document root (`/public`) riflette una rigorosa _Separation of Concerns_, segregando gli asset statici (`/assets`), i micro-frontend Vue (`/dashboard_vue`), le viste server-side suddivise per dominio (`/views`) e delegando il routing a un singolo Front Controller (`index.php`).

## 2. Interattività Real-Time e Comunicazione Asincrona (AJAX)

Sebbene il core dell'applicazione utilizzi un solido rendering lato server, i moduli avanzati come il "Pannello di Gestione Organizzatore" e la "Pannello di Analisi delle Vendite" necessitano di aggiornamenti in tempo reale.

Per prevenire il blocco del browser e mantenere la fluidità della UI Glassmorphic, il frontend implementa un livello di comunicazione asincrona dedicato:

- **Data Fetching:** I micro-componenti Vue.js e gli script VanillaJS interrogano nativamente via AJAX gli endpoint isolati del backend (orchestrati da `ApiController.php`).
- **Gestione dei Payload:** Le risposte vengono ricevute in formato `application/json` puro , processate dal client e reattivamente iniettate nel DOM per supportare metriche dinamiche (es. la velocità di vendita dei biglietti) e stati di _hover_ complessi senza latenza apparente.

## 3. Sicurezza del Livello di Presentazione (Mitigazione XSS)

In linea con la postura "Zero-Trust" dell'ecosistema, il livello di presentazione funge da barriera finale contro le vulnerabilità di Cross-Site Scripting (XSS).

- **Strict Output Encoding:** Tutti i dati generati dagli utenti (es. nomi e descrizioni degli eventi) vengono sottoposti a un processo di _escaping_ esplicito prima di essere iniettati o renderizzati all'interno del Document Object Model (DOM).
- **Inertia dei Payload:** Questa architettura garantisce che qualsiasi potenziale script malevolo (come l'iniezione di tag `<script>`) venga interpretato e renderizzato dal browser esclusivamente come stringa di testo inerte, impedendone in modo assoluto l'esecuzione all'interno della sessione del client.

### 3.1 Diagramma di Flusso Asincrono (AJAX/JSON Pipeline)

Il seguente diagramma di sequenza illustra il ciclo di vita di una richiesta asincrona, evidenziando il bypass del motore di rendering HTML standard in favore della serializzazione JSON nativa:

```mermaid
sequenceDiagram
    autonumber
    participant Client as Client (Vue.js / Vanilla JS)
    participant FC as index.php (Front Controller)
    participant Router as Router & Middleware
    participant API as ApiController
    participant DB as PostgreSQL (Singleton)

    Note over Client: Trigger Evento (es. caricamento Dashboard)

    Client->>FC: HTTP GET /api/dashboard/metrics (AJAX Fetch)
    activate FC

    FC->>Router: Dispatch URI Sanitizzato
    activate Router

    Note over Router: Intercettazione Middleware<br/>(Verifica Auth & RBAC)

    Router->>API: invoke() metodo target
    activate API

    API->>DB: Query via BaseModel (Prepared Statements)
    activate DB
    DB-->>API: Raw Data (Array Associativo)
    deactivate DB

    Note over API: Bypass View Rendering HTML.<br/>Serializzazione via json_encode()

    API-->>Router: JSON Payload
    deactivate API

    Router-->>FC: HTTP 200 OK (Content-Type: application/json)
    deactivate Router

    FC-->>Client: Payload Response
    deactivate FC

    Note over Client: Parsing del JSON e iniezione<br/>reattiva nel DOM (Islands Architecture)
```

## 4. Struttura del Codice (Directory Tree)

La topologia della directory `public/` (document root) isola rigorosamente le risorse statiche, i micro-componenti Vue e i template delle viste:

```text
./public
├── assets/
│   ├── css/
│   │   └── app.css                 # Foglio di stile globale (filosofia Glassmorphism)
│   ├── img/
│   │   └── favicon.png             # Icona
│   ├── js/
│   │   ├── app.js                  # Gestione logica UI per creazione utenti e login
│   │   ├── home.js                 # Gestione logica UI per carosello (homepage)
│   │   └── table-sort.js           # Gestione logica UI popolamento tabelle di amministrazione [Admin]
|   ├── uploads/                    # Avatar (foto profilo) utenti
│   └── xslt/
│       ├── participants.xslt       # Foglio di stile per PDF delle liste di partecipanti [Organizzatore]
│       └── ticket.xslt             # Foglio di stile per PDF dei biglietti [Cliente]
├── dashboard_vue/
│   ├── app.js                      # Dashboard utente: istanza Cliente       (Vue.js)
│   └── customer_tickets.js         # Dashboard utente: istanza Organizzatore (Vue.js)
├── uploads/
|   ├── events/                     # Copertine eventi
└── views/
|   ├── account/
|   │   └── settings.php            # Interfaccia di configurazione profilo
|   ├── auth/
|   │   ├── login.php               # Form di autenticazione
|   │   └── register.php            # Form di registrazione multi-ruolo
|   ├── dashboard/
|   │   ├── admin.php               # Dashboard gestionale [Admin]
|   │   ├── admin_events.php        # Intergaccia per gestione eventi [Admin]
|   │   ├── admin_reports.php       # Interfaccia per gestione report [Admin]
|   │   ├── admin_users.php         # Interfaccia per gestione utenti [Admin]
|   │   ├── business.php            # Interfaccia dashoard: istanza Organizzatore
|   │   ├── customer.php            # Pagina privata: profilo Cliente
|   │   └── my_tickets.php          # Interfaccia dashboard: istanza Cliente
|   ├── events/
|   │   ├── create.php              # Interfaccia di creazione nuovo evento [Organizzatore]
|   │   ├── edit.php                # Interfaccia di modifica evento esistente [Organizzatore]
|   │   ├── index.php               # Catalogo eventi con ricerca e filtri
|   │   ├── organizer.php           # Pagina pubblica: profilo Organizzatore
|   │   └── show.php                # Pagina pubblica di dettaglio dell'evento
|   ├── home.php                    # Home page (e landing page del sito)
|   ├── layouts/
|   │   └── base.php                # Master template (inclusione head, navbar, footer)
|   └── static/
|       ├── guidelines.php          # Pagine documentali statiche
|       ├── privacy.php
|       └── terms.php
├── diag.php                        # Setup e verifica Ambiente
└── index.php                       # Delegato centrale unico alle Richieste HTTP


```
