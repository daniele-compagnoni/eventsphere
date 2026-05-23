# EventSphere - Architettura del Backend

## 1. Architettura generale

Documentazione architetturale del modulo di backend di EventSphere. Il sistema implementa un pattern MVC (Model-View-Controller) nativo in PHP 8.2, privo di framework di terze parti, con un motore di routing custom e interfacciamento diretto a PostgreSQL tramite Data Access Object (DAO) dedicati.
Tale backend è progettato attorno al paradigma della separazione dei _concern_ (SoC). L'architettura respinge l'uso di ORM complessi o framework full-stack per massimizzare il controllo sul ciclo di vita della richiesta e sulle performance di I/O.

Le direttrici architetturali principali sono:

- **Routing Deterministico:** Un dispatcher nativo intercetta le richieste HTTP, ne analizza il verbo e l'URI, e delega l'esecuzione al controller competente.
- **Isolamento della Business Logic:** I controller agiscono da puro strato di orchestrazione tra l'input dell'utente (validazione e sanitizzazione) e l'accesso ai dati.
- **Astrazione della Persistenza:** L'interazione con il database PostgreSQL è incapsulata in classi Model (che ereditano da una superclasse `BaseModel`), garantendo sicurezza contro le SQL injection tramite prepared statements nativi di PDO.

## 2. Ciclo di vita delle richieste HTTP

Il ciclo di vita di una richiesta standard all'interno dell'infrastruttura segue una pipeline lineare e controllata:

1. **Bootstrapping**: Il traffico colpisce il Front Controller. Vengono caricati i file d'ambiente e il SessionManager idrata lo stato dell'utente.
2. **Dispatching & Middleware**: Il Router analizza l'URI. Se la rotta richiede privilegi specifici, l'esecuzione viene messa in pausa per verificare la matrice RBAC (Role-Based Access Control). In caso di fallimento, la pipeline collassa istantaneamente restituendo un HTTP 403.
3. **Controller Orchestration**: Il controller di competenza riceve il payload, lo sanitizza e interroga il Model pertinente.
4. **Database Transaction**: Il Model ottiene l'istanza Singleton di PDO, esegue la query compilata e restituisce i dati relazionali.
5. **View Generation**: Il controller passa i dati grezzi alla View delegata per il rendering finale (HTML, JSON o PDF).

```mermaid
sequenceDiagram
    autonumber
    participant Client
    participant FC as index.php (FC)
    participant Router
    participant Auth as Auth (Middleware)
    participant Ctrl as EventController
    participant Model as EventModel
    participant DB as Database (Singleton)

    Client->>+FC: GET /events/123

    Note over FC: Bootstrapping
    FC->>FC: init Env & SessionManager

    FC->>+DB: getInstance()
    DB-->>-FC: PDO Connection

    FC->>+Router: dispatch(/events/123)

    Note over Router: Middleware Interception
    Router->>+Auth: requireRole('customer')
    Auth-->>-Router: Authorized

    Router->>+Ctrl: show(123)

    Ctrl->>+Model: getEventById(123)

    Model->>+DB: execute(SELECT ...)
    DB-->>-Model: Row Data

    Model-->>-Ctrl: Event Object

    Note over Ctrl: View Rendering
    Ctrl->>Ctrl: render(View, Event Object)

    Ctrl-->>-Router: HTML View

    Router-->>-FC: HTML Response

    FC-->>-Client: HTTP 200 (HTML)
```

## 3. Gestione dei Dati - Modello Entità-Relazione

Il dominio logico mappa direttamente su uno schema relazionale PostgreSQL strict. Anziché delegare l'integrità a un ORM software, EventSphere sfrutta i vincoli del motore di database, integrandoli con tipi di dato avanzati come JSONB per i metadati dinamici e domini ENUM per le macchine a stati (es. status biglietti).
Le entità core e le loro relazioni comprendono:

- **Users**: Tabella master per l'autenticazione. Identificata da PK intera e un UUID secondario per l'esposizione sicura. Definisce il ruolo (ENUM) all'interno del sistema (Customer, Organizer, Admin).
- **Events**: Centro della logica di business. Possiede relazioni 1:N in ingresso da users (l'organizzatore) e categories. Archivia la configurazione spaziale e le policy di capacità.
- **Bookings & Tickets**: Nexus transazionale. Una prenotazione (bookings) collega un user a un event. Ad essa sono associati molteplici record tickets (relazione 1:N), ognuno identificato da QR code e stato.
- **Reports**: Entità indipendente per l'infrastruttura di moderazione globale (Integrity Matrices), che mappa segnalazioni polimorfiche sugli identificativi di target specifici.
  Si presenta di seguito il diagramma E-R del database di Eventsphere:

<div align="center">
  <img src="./docs/er_diagram.png" alt="Diagramma E-R" width="40%">
</div>

**Integrità Transazionale (ACID)**: Il motore di prenotazione (Booking Engine) è protetto da race conditions tramite transazioni atomiche PostgreSQL. Operazioni critiche come la generazione dei biglietti iniziano con un lock (beginTransaction()); qualsiasi fallimento nella verifica della disponibilità innesca un rollBack() immediato, scartando i mutamenti prima del commit() finale.

## 4. Architettura di gestione sicura dei documenti

A complemento del classico flusso MVC, il backend implementa due sottosistemi specializzati:

### 4.1 Servizio di stampa documenti PDF

La generazione dei biglietti PDF adotta una pipeline in tre fasi:

1. **Serializzazione**: Estrazione dei dati PostgreSQL e formattazione in un payload XML rigoroso.
2. **Trasformazione Layout**: Un motore XSLT (eXtensible Stylesheet Language Transformations) inietta i parametri XML all'interno di template HTML predefiniti. Questo disaccoppia totalmente il layout visivo dalla logica backend.
3. **Rendering**: L'HTML compilato viene passato al motore TCPDF per la generazione del binario finale.

<div align="center">
  <img src="./docs/pdf_pipeline.png" alt="Servizio di stampa documenti PDF" width="60%">
</div>

### 4.2 Servizio di sanificazione immagini

Il caricamento di grafiche utente è gestito tramite un modulo dedicato (ImageHelper.php) che mitiga il rischio di RCE (Remote Code Execution):

- Ignora le estensioni dei file, verificando esclusivamente i magic bytes (MIME-Type) del binario.
- Scarta i nomi originali, riassegnando UUID crittografici per neutralizzare vettori di directory traversal.
- Archivia i file validati in directory pubbliche prive di permessi di esecuzione lato server.
<div align="center">
  <img src="./docs/image_pipeline.png" alt="Servizio di sanificazione immagini" width="25%">
</div>

## 5. Thread Model e Mitigazioni attuate

In conformità con il paradigma "Zero-Trust", la sicurezza applicativa è ingegnerizzata a livello strutturale all'interno della pipeline MVC nativa. Di seguito i principali vettori di attacco e le difese architetturali:
Vettore di Attacco | Rischio (Impatto) | Strategia di Mitigazione Architetturale |
| :--- | :--- | :--- |
| **SQL Injection (SQLi)** | Manipolazione degli input utente per esfiltrare o corrompere i dati relazionali. | Astrazione via `BaseModel` e uso esclusivo di _Prepared Statements_ (PDO) per disaccoppiare sintassi SQL e payload utente. |
| **RCE & Directory Traversal** | Upload di web shell o script eseguibili (es. `.php.png`) mascherati da asset per compromettere il server. | Validazione _Magic Bytes_ (MIME-Type) via `ImageHelper.php`, ridenominazione con UUID crittografico, e storage in directory pubbliche senza privilegi di esecuzione (Linux). |
| **Session Hijacking / Fixation** | Furto o predeterminazione dell'ID di sessione per bypassare l'autenticazione. | Rigenerazione forzata del token ad ogni cambio di stato (es. login) via `SessionManager.php`; utilizzo rigido dei flag `HttpOnly` e vincolo a protocolli sicuri per i cookie. |
| **Cross-Site Scripting (XSS)** | Iniezione di script malevoli visualizzati da altri utenti all'interno della UI. | _Strict output encoding_ ed _escaping_ esplicito del contenuto generato dall'utente prima dell'iniezione nel DOM HTML. |
| **Privilege Escalation & IDOR** | Accesso non autorizzato a dashboard amministrative o forzatura di parametri URI. | Controllo accessi RBAC centralizzato; i middleware valutano i permessi prima del dispatching e bloccano le richieste non autorizzate con un HTTP 403 istantaneo. |
| **Race Conditions (Double Booking)** | Richieste simultanee che superano la capacità reale dell'evento leggendo dati parzialmente non aggiornati. | Transazioni atomiche PostgreSQL; isolamento logico via `beginTransaction()`, verifica, insert e commit. Qualsiasi fallimento innesca un `rollBack()` totale, mantenendo la garanzia ACID. |

## 6. Struttura del Codice (Directory Tree)

La topologia del file system riflette rigorosamente i layer dell'architettura MVC:

```text
./backend
├── config/
│   ├── Database.php            # Connessione PDO al Database (Singleton)
│   ├── env.php                 # Servizio di caricamento dei dati sensibili d'ambiente
│   └── schema.sql              # Schema del Database
├── controllers/
│   ├── AdminController.php     # /GET payload per tabelle di amministrazione            [Admin]
│   ├── ApiController.php       # /GET payload JSON con eventi
│   ├── AuthController.php      # Controllore per l' autenticazione (sign up, login, logout)
│   ├── BookingController.php   # /GET e /POST per biglietti (acquisto e stampa PDF)   [Cliente]
│   ├── DashboardController.php # /GET dati per la dashboard           [Cliente | Organizzatore]
│   ├── EventController.php     # Controllore per l' entità evento
│   ├── ReportController.php    # Controllore per l' entità report
│   ├── StaticController.php    # Controllore per le viste statiche del sito
│   ├── TicketController.php    # Controllore per l' entità biglietto (stampa PDF)     [Cliente]
│   └── UserController.php      # Controllore per l' entità utente           [Cli | Org | Admin]
├── core/
│   ├── Auth.php                # Controllo accessi con privilegi di ruolo (RBAC)
│   ├── CurrencyFormatter.php   # Servizio di formattazione valute
│   ├── DateFormatter.php       # Servizio di formattazione data
│   ├── ImageHelper.php         # Servizio di sanificazione immagini
│   └── SessionManager.php      # Delegato alla gestione della sessione
├── models/
│   ├── BaseModel.php           # Modello astratto per operazioni CRUD su Database
│   ├── BookingModel.php        # Modello concreto per operazioni CRUD sulla tabella prenotazioni
│   ├── EventModel.php          # Modello concreto per operazioni CRUD sulla tabella eventi
│   └── UserModel.php           # Modello concreto per operazioni CRUD sulla tabella utenti
└── routers/
    ├── Router.php              # Instradatore da endpoint (URI) al relativo Controllore
    └── routes.php              # Dichiarazione delle rotte e degli endpoint
```