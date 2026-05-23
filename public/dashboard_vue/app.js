/**
 * File: public/dashboard_vue/app.js
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * app.js — Dashboard B2B in Vue.js per EventSphere
 *
 * Gestisce l'interfaccia analitica per gli organizzatori (Business), recuperando 
 * i dati in tempo reale tramite API e fornendo strumenti di filtraggio e 
 * visualizzazione delle performance degli eventi.
 */

const { createApp, ref, onMounted, computed } = Vue;

const app = createApp({
  setup() {
    const loading = ref(true);
    const error = ref(null);

    // Ricezione payload con dati provenienti dall'API del server
    const stats = ref({
      events_count: 0,
      tickets_sold: 0,
      revenue: 0.0,
      attendees: 0,
    });
    const events = ref([]);

    // Formattazione e conversione della valuta
    const formatCurrency = (val) => {
      return new Intl.NumberFormat(
        typeof USER_CURRENCY !== "undefined" && USER_CURRENCY === "USD"
          ? "en-US"
          : "en-IE",
        {
          style: "currency",
          currency:
            typeof USER_CURRENCY !== "undefined" ? USER_CURRENCY : "EUR",
        },
      ).format(val || 0);
    };

    const formatNum = (val) => {
      return new Intl.NumberFormat("en-US").format(val || 0);
    };

    const showPastEvents = ref(false);

    /* Gestione della scalabilità dinamica dei grafici */
    const maxSold = computed(() => {
      const evs = filteredEvents.value;
      if (evs.length === 0) return 1;
      const max = Math.max(...evs.map((e) => e.sold));
      return max > 0 ? max : 1;
    });

    const maxRev = computed(() => {
      const evs = filteredEvents.value;
      if (evs.length === 0) return 1;
      const max = Math.max(...evs.map((e) => e.revenue));
      return max > 0 ? max : 1;
    });

    // Filtro per mostrare/nascondere gli eventi passati
    const filteredEvents = computed(() => {
      return events.value.filter((e) => showPastEvents.value || !e.is_past);
    });

    /**
     * Recupero dei dati analitici dal server
     */
    const fetchData = async () => {
      try {
        const res = await fetch("/api/business/stats");
        
        if (res.status === 401 || res.status === 403) {
          throw new Error("Accesso non autorizzato. Effettua il login come organizzatore.");
        }
        
        const json = await res.json();

        if (json.success) {
          stats.value = json.data.summary;
          events.value = json.data.events;
        } else {
          throw new Error(json.error || "Impossibile analizzare il payload analitico.");
        }
      } catch (err) {
        console.error("Errore Analytics:", err);
        error.value = err.message;
      } finally {
        loading.value = false;
      }
    };

    onMounted(() => {
      fetchData();
    });

    return {
      loading,
      error,
      stats,
      events,
      showPastEvents,
      filteredEvents,
      formatCurrency,
      formatNum,
      maxSold,
      maxRev,
      /**
       * Gestire la conferma di distruzione dell'evento
       */
      confirmDelete(evt, title) {
        const message = `Sei sicuro di voler eliminare l'evento:\n${title}\n\nQuesta azione annullerà forzatamente tutte le prenotazioni attive dei clienti (se presenti).`;
        if (!confirm(message)) {
          evt.preventDefault();
        }
      },
    };
  },
});

app.mount("#vue-dashboard-app");