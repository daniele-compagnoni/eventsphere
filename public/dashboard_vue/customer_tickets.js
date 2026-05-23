/**
 * File: public/assets/dashboard_vue/customer_tickets.js
 * * ============================================================================
 * customer_tickets.js — Dashboard Clienti (Vue.js 3)
 * * Gestisce la visualizzazione, il filtraggio e la cancellazione dei biglietti
 * acquistati dall'utente. Utilizza la Composition API di Vue 3 per una 
 * gestione reattiva dello stato e delle chiamate asincrone verso l'API.
 */

const { createApp, ref, onMounted, computed } = Vue;

const app = createApp({
    setup() {
        // Stato reattivo per il caricamento e la gestione degli errori
        const loading = ref(true);
        const error = ref(null);
        
        // Dati dei biglietti e stato del filtro temporale
        const tickets = ref([]);
        const showPastTickets = ref(false);

        // Gestione della visione dei biglietti passati
        const filteredTickets = computed(() => {
            return tickets.value.filter(t => showPastTickets.value || !t.is_past);
        });

        /**
         * Recupera i dati dei biglietti dall'endpoint API dedicato.
         */
        const fetchData = async () => {
            try {
                const res = await fetch('/api/customer/tickets');
                
                // Gestione degli stati HTTP non validi 
                if (!res.ok) throw new Error('Errore del server o accesso non autorizzato.');
                
                const json = await res.json();
                
                if (json.success) {
                    tickets.value = json.data;
                } else {
                    throw new Error(json.error || 'Impossibile analizzare il payload dei dati.');
                }
            } catch (err) {
                error.value = err.message;
            } finally {
                loading.value = false;
            }
        };

        // Inizializzazione al montaggio del componente
        onMounted(() => {
            fetchData();
        });

        return {
            loading,
            error,
            tickets,
            showPastTickets,
            filteredTickets,
            /**
             * Intercetta l'evento di cancellazione per richiedere una conferma esplicita.
             * @param {Event} evt - L'evento click o submit
             * @param {string} title - Titolo dell'evento per il messaggio di conferma
             */
            confirmCancel(evt, title) {
                const message = `Sei sicuro di voler annullare esattamente UN biglietto per:\n${title}\n\nQuesta azione non può essere annullata.`;
                if (!confirm(message)) {
                    evt.preventDefault();
                }
            }
        };
    }
});

// Montaggio dell'istanza Vue sull'elemento DOM dedicato
app.mount('#vue-customer-tickets-app');