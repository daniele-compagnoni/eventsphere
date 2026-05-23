<?php

/**
 * File: public/views/dashboard/business.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * business.php — Pannello di Analisi B2B (Organizzatore)
 *
 * Questa vista integra Vue.js per fornire una dashboard dinamica e reattiva.
 * Permette agli organizzatori di monitorare le vendite dei biglietti, i ricavi
 * e la partecipazione in tempo reale, gestendo al contempo il ciclo di vita
 * degli eventi (CRUD).
 */

$pageTitle = 'Analisi Business';
$bodyClass = 'page-dashboard';
$flashes   = SessionManager::getFlashes();
ob_start(); ?>

<section class="dashboard-hero dashboard-hero--business">
    <div class="container">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Analisi Business</h1>
                <p class="dashboard-sub"><?= htmlspecialchars($user['company_name'] ?? ("Organizzazione di " . $user['first_name'])) ?></p>
            </div>
            <a href="/business/events/create" class="es-btn es-btn--primary">
                <i class="bi bi-plus-lg"></i> Crea Evento
            </a>
        </div>
    </div>
</section>

<div id="vue-dashboard-app" class="py-5" v-cloak>
    <div class="container">
        
        <div v-if="loading" class="text-center py-5">
            <i class="bi bi-arrow-repeat spin fs-1 text-accent d-block mb-3"></i>
            <span class="text-muted">Caricamento dei dati analitici...</span>
        </div>
        
        <div v-else-if="error" class="alert alert-danger shadow-sm border-0 d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
            <div>
                <strong>Impossibile caricare la dashboard.</strong><br>
                {{ error }}
            </div>
        </div>
        
        <div v-else>
            
            <div class="row g-4 mb-5">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-card__icon text-accent"><i class="bi bi-calendar-event"></i></div>
                        <div class="stat-card__value">{{ formatNum(stats.events_count) }}</div>
                        <div class="stat-card__label">Eventi Attivi</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-card__icon text-ok"><i class="bi bi-ticket-perforated"></i></div>
                        <div class="stat-card__value">{{ formatNum(stats.tickets_sold) }}</div>
                        <div class="stat-card__label">Biglietti Venduti</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-card__icon text-warn"><i class="bi bi-cash-coin"></i></div>
                        <div class="stat-card__value">{{ formatCurrency(stats.revenue) }}</div>
                        <div class="stat-card__label">Ricavi Totali</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-card__icon" style="color:#a78bfa"><i class="bi bi-people"></i></div>
                        <div class="stat-card__value">{{ formatNum(stats.attendees) }}</div>
                        <div class="stat-card__label">Partecipanti Totali</div>
                    </div>
                </div>
            </div>

            <div v-if="events.length === 0" class="dash-empty text-center py-5">
                <i class="bi bi-bar-chart dash-empty__icon mb-3"></i>
                <h3 class="h4">Nessuna Analisi Disponibile</h3>
                <p class="dash-empty__text">Crea un evento e vendi dei biglietti per animare i tuoi grafici.</p>
                <a href="/business/events/create" class="es-btn es-btn--primary mt-3">Crea il primo evento</a>
            </div>
            
            <div v-else class="row g-4">
                
                <div class="col-lg-6">
                    <div class="stat-card h-100 p-4">
                        <h3 class="h5 fw-bold mb-4 border-bottom pb-2 border-secondary">
                            <i class="bi bi-graph-up text-accent me-2"></i>Biglietti venduti per evento
                        </h3>
                        <div class="d-flex flex-column gap-3">
                            <div v-for="e in filteredEvents" :key="e.id">
                                <div class="d-flex justify-content-between mb-1 small text-light">
                                    <span class="text-truncate me-2" style="max-width: 70%;">{{ e.title }}</span>
                                    <span class="fw-bold">{{ e.sold }} / {{ e.capacity }}</span>
                                </div>
                                <div class="progress bg-dark" style="height: 12px;">
                                    <div class="progress-bar bg-accent rounded" 
                                         role="progressbar" 
                                         :style="{ width: ((e.sold / maxSold) * 100) + '%' }" 
                                         :aria-valuenow="e.sold" 
                                         aria-valuemin="0" 
                                         :aria-valuemax="maxSold">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="stat-card h-100 p-4">
                        <h3 class="h5 fw-bold mb-4 border-bottom pb-2 border-secondary">
                            <i class="bi bi-cash-stack text-warn me-2"></i>Ricavi per evento
                        </h3>
                        <div class="d-flex flex-column gap-3">
                            <div v-for="e in filteredEvents" :key="e.id">
                                <div class="d-flex justify-content-between mb-1 small text-light">
                                    <span class="text-truncate me-2" style="max-width: 60%;">{{ e.title }}</span>
                                    <span class="fw-bold text-warn">{{ formatCurrency(e.revenue) }}</span>
                                </div>
                                <div class="progress bg-dark" style="height: 12px;">
                                    <div class="progress-bar bg-warn rounded" 
                                         role="progressbar" 
                                         :style="{ width: ((e.revenue / maxRev) * 100) + '%' }" 
                                         :aria-valuenow="e.revenue" 
                                         aria-valuemin="0" 
                                         :aria-valuemax="maxRev">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 mt-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="h5 fw-bold mb-0">Gestione Eventi in Programma</h3>
                        <div class="form-check form-switch fs-5">
                            <input class="form-check-input" type="checkbox" role="switch" id="showPastEvents" v-model="showPastEvents">
                            <label class="form-check-label ms-2 text-muted fs-6" for="showPastEvents">Includi eventi passati (<i class="bi bi-clock-history"></i>)</label>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-dark table-hover align-middle" style="background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden;">
                            <thead style="background: var(--bg-2);">
                                <tr>
                                    <th class="py-3 px-4 text-muted fw-normal border-bottom-0">Titolo Evento</th>
                                    <th class="py-3 px-4 text-muted fw-normal border-bottom-0">Capacità</th>
                                    <th class="py-3 px-4 text-muted fw-normal border-bottom-0 text-end">Azioni</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="e in filteredEvents" :key="e.id">
                                    <td class="py-3 px-4 border-secondary fw-bold">
                                        <div class="d-flex align-items-center">
                                            <div v-if="e.cover_url" class="me-3 rounded shadow-sm" :style="{ width: '42px', height: '42px', backgroundImage: 'url(' + e.cover_url + ')', backgroundSize: 'cover', backgroundPosition: 'center', flexShrink: 0 }"></div>
                                            <div v-else class="me-3 rounded bg-dark border border-secondary d-flex align-items-center justify-content-center shadow-sm" style="width: 42px; height: 42px; flex-shrink: 0;">
                                                <i class="bi bi-calendar-event text-light fs-6"></i>
                                            </div>
                                            <div>
                                                {{ e.title }}
                                                <span v-if="e.is_past" class="badge bg-secondary ms-2 align-middle">Passato</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 border-secondary text-muted">
                                        <span :class="{'text-danger': e.sold >= e.capacity}">{{ e.sold }} / {{ e.capacity }}</span>
                                    </td>
                                    <td class="py-3 px-4 border-secondary text-end">
                                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                                            <a :href="'/events/' + e.id" class="btn btn-sm btn-outline-secondary" target="_blank" title="Vedi Pagina Pubblica">
                                                <i class="bi bi-eye"></i><span class="d-none d-xl-inline ms-1">Vedi</span>
                                            </a>
                                            <a :href="'/business/events/' + e.id + '/participants/pdf'" class="btn btn-sm btn-outline-info" target="_blank" title="Esporta PDF Partecipanti">
                                                <i class="bi bi-file-earmark-pdf"></i><span class="d-none d-xl-inline ms-1">Partecipanti</span>
                                            </a>
                                            <a :href="'/business/events/' + e.id + '/edit'" class="btn btn-sm btn-outline-primary" title="Modifica Evento">
                                                <i class="bi bi-pencil"></i><span class="d-none d-xl-inline ms-1">Modifica</span>
                                            </a>
                                            <form :action="'/business/events/' + e.id + '/delete'" method="POST" class="d-inline m-0" @submit="confirmDelete($event, e.title)">
                                                <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Elimina Definitivamente">
                                                    <i class="bi bi-trash"></i><span class="d-none d-xl-inline ms-1">Elimina</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<style>
/* Nasconde i template Vue fino alla compilazione */
[v-cloak] { display: none; }
.bg-warn { background-color: var(--warn) !important; }
</style>

<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script src="/dashboard_vue/app.js"></script>

<?php 
$_prefs = isset($user['preferences']) && is_string($user['preferences']) ? json_decode($user['preferences'], true) : []; 
if (!is_array($_prefs)) $_prefs = []; 
$_curr = $_prefs['currency'] ?? 'EUR'; 
?>
<script>const USER_CURRENCY = '<?= htmlspecialchars($_curr) ?>';</script>

<?php $content = ob_get_clean();
require __DIR__ . '/../layouts/base.php'; ?>