/**
 * File: public/assets/js/table-sort.js
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * table-sort.js — Fornisce l'ordinamento nativo istantaneo del DOM per le tabelle 
 * HTML utilizzando le ancore `es-thead`. Collegato a tutte le griglie di 
 * amministrazione per capacità di ricerca localizzata ad alte prestazioni.
 */
document.addEventListener('DOMContentLoaded', function() {
    const getCellValue = (tr, idx) => tr.children[idx].innerText || tr.children[idx].textContent;

    const comparer = (idx, asc) => (a, b) => ((v1, v2) => 
        v1 !== '' && v2 !== '' && !isNaN(v1.replace(/[^0-9.-]+/g,"")) && !isNaN(v2.replace(/[^0-9.-]+/g,"")) 
        ? parseFloat(v1.replace(/[^0-9.-]+/g,"")) - parseFloat(v2.replace(/[^0-9.-]+/g,"")) 
        : v1.toString().localeCompare(v2)
    )(getCellValue(asc ? a : b, idx), getCellValue(asc ? b : a, idx));

    document.querySelectorAll('.es-thead th').forEach(th => {
        th.style.cursor = 'pointer';
        th.title = "Click to sort column";
        
        th.addEventListener('click', function() {
            const table = th.closest('table');
            const tbody = table.querySelector('tbody');
            if (this.innerText.trim() === 'Actions' || this.innerText.trim() === 'Status' && this.closest('table').innerHTML.includes('admin_events')) return; // Caso di ripiego
            
            Array.from(tbody.querySelectorAll('tr'))
                .sort(comparer(Array.from(th.parentNode.children).indexOf(th), this.asc = !this.asc))
                .forEach(tr => tbody.appendChild(tr));
                
            // Gestione dell'indicatore visivo del cursore
            th.closest('tr').querySelectorAll('th').forEach(sibling => sibling.style.opacity = '0.8');
            th.style.opacity = '1.0';
        });
    });
});