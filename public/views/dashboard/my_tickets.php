<?php

/**
 * File: public/views/dashboard/my_tickets.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * my_tickets.php — Gestione Biglietti Utente (Vue.js 3)
 *
 * Visualizza i biglietti acquistati dal cliente, permettendo il filtraggio tra
 * eventi attivi e passati. Include funzionalità per il download dei biglietti
 * in formato PDF e la logica di cancellazione parziale delle prenotazioni.
 */

$pageTitle = 'I Miei Biglietti';
$bodyClass = 'page-dashboard';
ob_start(); ?>

<div class="container py-5" id="vue-customer-tickets-app" v-cloak>
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h2 fw-bold m-0"><i class="bi bi-ticket-perforated text-accent"></i> I Miei Biglietti</h1>
        <div class="form-check form-switch fs-5">
            <input class="form-check-input" type="checkbox" role="switch" id="showPastTickets" v-model="showPastTickets">
            <label class="form-check-label ms-2 text-light fs-6" for="showPastTickets">Includi biglietti passati (<i class="bi bi-clock-history"></i>)</label>
        </div>
    </div>

    <div v-if="loading" class="text-center py-5">
        <i class="bi bi-arrow-repeat spin fs-1 text-accent d-block mb-3"></i>
        <span class="text-muted">Caricamento dei tuoi biglietti...</span>
    </div>
    
    <div v-else-if="error" class="alert alert-danger shadow-sm border-0 d-flex align-items-center">
        <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
        <div>
            <strong>Impossibile caricare i biglietti.</strong><br>
            {{ error }}
        </div>
    </div>

    <div v-else-if="tickets.length === 0 && !showPastTickets" class="dash-empty text-center py-5 auth-card w-100 mx-auto" style="max-width: 600px;">
        <i class="bi bi-ticket-detailed dash-empty__icon"></i>
        <p class="dash-empty__text fs-5">Non hai ancora acquistato alcun biglietto.</p>
        <a href="/events" class="es-btn es-btn--primary mt-3"><i class="bi bi-search"></i> Esplora Eventi</a>
    </div>

    <div v-else class="row g-4">
        <div v-for="t in filteredTickets" :key="t.ticket_id" class="col-md-6 col-lg-4">
            <div class="customer-ticket-card event-card h-100 position-relative overflow-hidden" style="padding: 0; display: flex; flex-direction: column;">
                
                <div v-if="t.cover_url" class="event-card-bg" :style="{ backgroundImage: 'url(' + t.cover_url + ')' }"></div>
                <div v-if="t.cover_url" class="event-card-overlay"></div>
                
                <div class="event-card-content p-4 d-flex flex-column h-100">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 6px; background: var(--accent);"></div>
                    <div class="d-flex justify-content-between align-items-start mb-3 mt-1">
                        <div>
                            <a :href="'/events/' + t.event_id" class="text-decoration-none text-white" title="Vedi dettagli evento">
                                <h3 class="h5 fw-bold mb-0" style="transition: color 0.3s;" onmouseover="this.style.color='#0a84ff'" onmouseout="this.style.color='white'">
                                    {{ t.event_title }} <i class="bi bi-link-45deg fs-6 opacity-75"></i>
                                </h3>
                            </a>
                            <div class="text-accent small fw-bold mt-1">ID Biglietto: #{{ t.ticket_id }}</div>
                        </div>
                        <span v-if="t.is_past" class="badge bg-secondary">Archiviato</span>
                        <span v-else class="badge bg-success">Attivo</span>
                    </div>
                    
                    <ul class="list-unstyled small text-muted mb-4 flex-grow-1">
                        <li class="mb-2"><i class="bi bi-calendar"></i> {{ t.event_date }}</li>
                        <li class="mb-2"><i class="bi bi-geo-alt"></i> {{ t.location }}</li>
                        <li class="mb-2"><i class="bi bi-cash"></i> {{ t.price_format }}</li>
                        <li class="mb-2"><i class="bi bi-qr-code text-ok"></i> {{ t.qr_code }}</li>
                    </ul>
                    
                    <div class="mt-auto border-top border-secondary pt-3 d-flex justify-content-between align-items-center">
                        <a :href="'/tickets/' + t.ticket_id + '/download'" class="btn btn-sm btn-outline-info" target="_blank" title="Scarica Biglietto PDF">
                            <i class="bi bi-file-earmark-pdf text-info"></i> Biglietto PDF
                        </a>
                        
                        <form v-if="t.can_cancel && !t.is_past" action="/bookings/remove" method="POST" class="d-inline" @submit="confirmCancel($event, t.event_title)">
                            <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                            <input type="hidden" name="booking_id" :value="t.booking_id">
                            <input type="hidden" name="quantity_to_remove" value="1">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Annulla esattamente 1 biglietto">
                                <i class="bi bi-x-circle"></i> Annulla
                            </button>
                        </form>
                        <span v-else-if="!t.is_past" class="badge bg-secondary" title="Le cancellazioni sono bloccate 48 ore prima dell'inizio">Bloccato</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
[v-cloak] { display: none; }
</style>
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<script src="/dashboard_vue/customer_tickets.js"></script>

<?php 
$content = ob_get_clean(); 
require __DIR__ . '/../layouts/base.php';
?>