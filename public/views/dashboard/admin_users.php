<?php

/**
 * File: public/views/dashboard/admin_users.php
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * admin_users.php — Vista Amministrativa per la Gestione Utenti
 *
 * Fornisce un registro completo di tutti gli utenti della piattaforma,
 * consentendo il controllo degli accessi, la verifica dei ruoli e la
 * rimozione forzata degli account. Integra il supporto per l'ordinamento
 * dinamico delle tabelle lato client.
 */

$pageTitle = 'Gestione Utenti | Admin';
$bodyClass = 'page-dashboard page-admin';
$flashes   = SessionManager::getFlashes();
ob_start();
?>

<section class="dashboard-hero dashboard-hero--admin">
    <div class="container">
        <div class="dashboard-header d-flex align-items-center justify-content-between">
            <div>
                <a href="/admin" class="btn btn-outline-secondary btn-sm mb-3">
                    <i class="bi bi-arrow-left"></i> Torna ad Admin
                </a>
                <h1 class="dashboard-title">Gestione Utenti</h1>
                <p class="dashboard-sub">Registro utenti della piattaforma e controllo accessi</p>
            </div>
        </div>
    </div>
</section>

<section class="py-4">
    <div class="container">
        <div class="list-card">
            <div class="table-responsive">
                <table class="table text-white mb-0 align-middle">
                    <thead class="es-thead">
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Ruolo</th>
                            <th>Stato</th>
                            <th>Iscritto il</th>
                            <th>Azioni</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usersList as $u): ?>
                        <tr>
                            <td><span class="text-white-50">#<?= $u['id'] ?></span></td>
                            <td class="fw-semibold text-white">
                                <?php if ($u['role'] === 'business'): ?>
                                    <a href="/organizer/<?= $u['id'] ?>" class="text-accent text-decoration-none hover-underline" title="Vedi Profilo Organizzatore">
                                        <?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?> <i class="bi bi-box-arrow-up-right small"></i>
                                    </a>
                                <?php else: ?>
                                    <?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name']) ?>
                                <?php endif; ?>
                            </td>
                            <td><a href="mailto:<?= htmlspecialchars($u['email']) ?>" class="text-accent text-decoration-none"><?= htmlspecialchars($u['email']) ?></a></td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge" style="background-color: var(--warn); color: #000;">Admin</span>
                                <?php elseif ($u['role'] === 'business'): ?>
                                    <span class="badge" style="background-color: var(--ok); color: #000; box-shadow: 0 2px 8px rgba(48,209,88,0.3);">Business</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white">Customer</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $u['is_active'] ? '<span class="badge" style="background-color: var(--ok); color: #000;">Attivo</span>' : '<span class="badge" style="background-color: var(--err); color: #fff;">Sospeso</span>' ?>
                            </td>
                            <td class="text-white-50"><?= htmlspecialchars(date('d M Y', strtotime($u['created_at']))) ?></td>
                            <td>
                                <?php if ($u['role'] !== 'admin'): ?>
                                <div class="d-flex gap-2">
                                    <form action="/admin/users/<?= $u['id'] ?>/delete" method="POST" class="d-inline" onsubmit="return confirm('ATTENZIONE: Sei sicuro? Questo eliminerà definitivamente tutti i dati dell\'utente per sempre, rimuovendo ogni sua traccia dal cluster.');">
                                        <input type="hidden" name="_csrf" value="<?= SessionManager::csrfToken() ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" style="font-size:0.75rem;">
                                            <i class="bi bi-trash"></i> Rimuovi
                                        </button>
                                    </form>
                                </div>
                                <?php else: ?>
                                    <span class="text-white-50" style="font-size:0.8rem;">Protetto</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($usersList)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-white-50">Nessun utente trovato.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script src="/assets/js/table-sort.js"></script>

<?php 
$content = ob_get_clean();
require __DIR__ . '/../layouts/base.php';