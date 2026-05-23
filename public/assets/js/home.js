/**
 * File: public/assets/js/home.js
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * home.js — Script Vanilla JS per il Widget Carousel della Homepage
 * 
 * Funzionalità principali:
 * - Recupero asincrono degli eventi programmati (fetch API).
 * - Generazione e iniezione dinamica delle carte-evento all'interno del DOM.
 * - Gestione dello scorrimento orizzontale fluido con supporto "scroll-snap".
 * - Navigazione personalizzata tramite pulsanti (Avanti/Indietro) e gestione dell'opacità a fine corsa.
 * - Implementazione del Drag-to-scroll: scorrimento orizzontale tramite trascinamento del mouse.
 * - Sincronizzazione istantanea della barra di scorrimento.
 */

document.addEventListener('DOMContentLoaded', () => {
    const carousel = document.getElementById('eventsCarousel');

    // Uscire se non si è nell'homepage
    if (!carousel) return;

    // Visualizzazione dello stato di caricamento
    carousel.innerHTML = '<div class="text-center py-5"><i class="bi bi-arrow-repeat spin fs-1" style="color: var(--accent);"></i><p class="mt-3" style="color: var(--muted);">Loading live events...</p></div>';


    // Recupero asincrono dei dati e gestione delle eccezioni
    fetch('/api/events/upcoming', {
        method: 'GET',
        headers: { 'Accept': 'application/json' }
    })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(response => {
            if (response.success && response.data && response.data.length > 0) {
                renderCarousel(response.data);
            } else {
                carousel.innerHTML = '<p class="text-center py-4" style="color: var(--muted);">No upcoming events right now. Check back later!</p>';
            }
        })
        .catch(error => {
            console.error('Errore durante il fetch degli eventi:', error);
            carousel.innerHTML = '<p class="text-center py-4" style="color: var(--err);"><i class="bi bi-exclamation-triangle"></i> Failed to pull event feed from server.</p>';
        });

    // Renderizzazione del carosello
    function renderCarousel(events) {
        carousel.innerHTML = '';

        const container = document.createElement('div');
        container.className = 'd-flex flex-nowrap overflow-auto pb-4 gap-4';
        container.style.cssText = 'scroll-snap-type: x mandatory; scrollbar-width: none; -ms-overflow-style: none;';

        // Generazione delle carte HTML per ogni evento
        let cardsHtml = '';
        events.forEach(event => {

            const coverImage = event.cover_url || 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80';
            const avatarUrl = event.organizer_avatar || `https://ui-avatars.com/api/?name=${encodeURIComponent(event.organizer_name)}&background=0a84ff&color=fff&size=40`;

            cardsHtml += `
                <div class="event-card event-card-hover border-0 flex-shrink-0" style="width: 85vw; max-width: 320px; scroll-snap-align: center; border-radius: var(--radius-xl); height: 380px; box-shadow: var(--shadow);">
                    
                    <div class="event-card-bg" style="background-image: url('${coverImage}');"></div>
                    
                    <div class="event-card-overlay"></div>
                    
                    <div class="event-card-content p-4 d-flex flex-column h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge shadow-sm" style="backdrop-filter: blur(5px); background: var(--accent);">${event.category_name || 'Event'}</span>
                            <span class="badge shadow-sm text-truncate" style="backdrop-filter: blur(5px); background: rgba(0,0,0,0.5); border: 1px solid var(--border); max-width: 140px;" title="${event.location}">
                                <i class="bi bi-geo-alt me-1" style="color: var(--err);"></i> ${event.location}
                            </span>
                        </div>
                        
                        <div class="mt-auto">
                            <h3 class="h5 fw-bold mb-2 text-white" style="letter-spacing:-0.5px;">${event.title}</h3>
                            
                            <div class="d-flex align-items-center mb-3">
                                <a href="/organizer/${event.organizer_id}" class="text-decoration-none d-flex align-items-center" title="View ${event.organizer_name}">
                                    <img src="${avatarUrl}" class="rounded-circle me-2" style="width: 26px; border: 1px solid var(--border-top);" alt="OrganizerAvatar">
                                    <span class="small fw-medium text-truncate" style="color: var(--text-2); max-width: 180px;">${event.organizer_name}</span>
                                </a>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center pt-3" style="border-top: 1px solid var(--border);">
                                <span class="fw-bold" style="font-size: 1.1rem; color: var(--ok);"><i class="bi bi-cash-coin me-1"></i> ${event.price}</span>
                                <span class="small fw-semibold" style="font-size: 0.85rem; color: var(--text-2);"><i class="bi bi-calendar3 me-1"></i> ${event.start_at}</span>
                            </div>
                        </div>
                        <a href="${event.url}" class="stretched-link"></a>
                    </div>
                </div>
            `;
        });
        container.innerHTML = cardsHtml;

        const wrapper = document.createElement('div');
        wrapper.className = 'position-relative';
        wrapper.appendChild(container);

        // Implementazione dello stile personalizzato per il carosello
        if (!document.getElementById('carousel-custom-styles')) {
            const styleElement = document.createElement('style');
            styleElement.id = 'carousel-custom-styles';
            styleElement.textContent = `
                .carousel-nav-btn {
                    position: absolute; top: 50%; transform: translateY(-50%);
                    width: 48px; height: 48px; border-radius: 50%;
                    background: var(--surface); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
                    border: 1px solid var(--border-top); color: var(--text);
                    display: flex; align-items: center; justify-content: center;
                    cursor: pointer; z-index: 20; transition: all var(--transition);
                    box-shadow: var(--shadow-soft); opacity: 0;
                }
                .carousel-nav-btn:hover {
                    background: var(--surface-hover); transform: translateY(-50%) scale(1.1);
                    box-shadow: var(--shadow); color: var(--accent);
                }
                .hide-scroll::-webkit-scrollbar { display: none; }
            `;
            document.head.appendChild(styleElement);
        }

        // Pulsante indietro per carosello
        const prevBtn = document.createElement('button');
        prevBtn.className = 'carousel-nav-btn';
        prevBtn.style.left = '15px';
        prevBtn.innerHTML = '<i class="bi bi-chevron-left fs-4" style="margin-right:2px;"></i>';

        // Pulsante avanti per carosello
        const nextBtn = document.createElement('button');
        nextBtn.className = 'carousel-nav-btn';
        nextBtn.style.right = '15px';
        nextBtn.innerHTML = '<i class="bi bi-chevron-right fs-4" style="margin-left:2px;"></i>';

        wrapper.appendChild(prevBtn);
        wrapper.appendChild(nextBtn);
        carousel.appendChild(wrapper);


        // Logica della navigazione al click
        prevBtn.addEventListener('click', () => container.scrollBy({ left: -340, behavior: 'smooth' }));
        nextBtn.addEventListener('click', () => container.scrollBy({ left: 340, behavior: 'smooth' }));

        // Indicatore di scorrimento (stile coesivo con tema globale)
        const track = document.createElement('div');
        track.className = 'mt-4 mx-auto rounded-pill overflow-hidden';
        track.style.cssText = 'width: 200px; height: 8px; background: var(--surface); border: 1px solid var(--border); position: relative;';

        const indicator = document.createElement('div');
        indicator.className = 'h-100 rounded-pill';
        indicator.style.cssText = 'width: 25%; background: var(--accent); box-shadow: 0 0 12px var(--accent); transition: margin-left 0.15s ease-out;';

        track.appendChild(indicator);
        carousel.appendChild(track);

        // Calcolo e monitoraggio dello scorrimento fisico
        container.addEventListener('scroll', function () {
            const maxScroll = this.scrollWidth - this.clientWidth;

            prevBtn.style.opacity = this.scrollLeft <= 10 ? '0' : '1';
            prevBtn.style.pointerEvents = this.scrollLeft <= 10 ? 'none' : 'auto';

            nextBtn.style.opacity = this.scrollLeft >= maxScroll - 10 ? '0' : '1';
            nextBtn.style.pointerEvents = this.scrollLeft >= maxScroll - 10 ? 'none' : 'auto';

            if (maxScroll > 0) {
                const percentage = (this.scrollLeft / maxScroll);
                indicator.style.marginLeft = `${percentage * 75}%`;
            }
        });


        // Implementazione del drag-to-scroll (trascinamento con il mouse)
        let isDragging = false;
        let dragStartX = 0;
        let dragScrollLeft = 0;
        let hasDragged = false;

        // Impostazione del cursore visivo di default come "grab"
        container.style.cursor = 'grab';

        container.addEventListener('mousedown', (e) => {

            // Ignorare i click sui bottoni di navigazione durante il drag-to-scroll
            if (e.target.closest('.carousel-nav-btn')) return;

            isDragging = true;
            hasDragged = false;
            dragStartX = e.pageX - container.offsetLeft;
            dragScrollLeft = container.scrollLeft;

            // Disabilitare scroll-snap durante il drag-to-scroll
            container.style.scrollSnapType = 'none';
            container.style.cursor = 'grabbing';

            // Disabilitare la selezione del testo durante il drag-to-scroll
            container.style.userSelect = 'none';
        });

        // Prevenzione del trascinamento di elementi che potrebbero bloccare lo scorrimento
        container.addEventListener('dragstart', (e) => {
            e.preventDefault();
        });

        container.addEventListener('mousemove', (e) => {

            //Prevenzione di comportamenti indesiderati durante lo scorrimento
            if (!isDragging) return;
            e.preventDefault();

            const x = e.pageX - container.offsetLeft;
            const delta = x - dragStartX;

            // Impostazione soglia per distinguere un drag da un click
            if (Math.abs(delta) > 5) {
                hasDragged = true;
            }

            container.scrollLeft = dragScrollLeft - delta;
        });

        container.addEventListener('mouseup', () => {
            if (!isDragging) return;
            isDragging = false;
            container.style.cursor = 'grab';
            container.style.removeProperty('user-select');
            // Riabilit scroll-snap dopo il rilascio
            container.style.scrollSnapType = 'x mandatory';
        });

        container.addEventListener('mouseleave', () => {
            if (!isDragging) return;
            isDragging = false;
            container.style.cursor = 'grab';
            container.style.removeProperty('user-select');
            container.style.scrollSnapType = 'x mandatory';
            hasDragged = false;
        });

        // Prevenzione del reindirizzamento involontario durante il trascinamento
        container.addEventListener('click', (e) => {
            if (hasDragged) {
                e.preventDefault();
                e.stopPropagation();
                hasDragged = false;
            }
        }, true);

        setTimeout(() => container.dispatchEvent(new Event('scroll')), 100);
    }
});