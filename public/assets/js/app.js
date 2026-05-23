/**
 * File: public/assets/js/app.js
 *
 * Autori: Daniele Compagnoni & Ioan Vladut Leahu
 * Corso: Tecnologie e Sistemi Web
 * Corso di Laurea: Ingegneria informatica e automatica
 * Ateneo: Sapienza Università di Roma
 * ============================================================================
 * app.js — JavaScript Vanilla per EventSphere
 *
 * Responsabilità:
 * 1. Gestione della visibilità della password
 * 2. Validazione dei moduli lato client con messaggi di errore in linea
 * 3. Selezione del ruolo nella pagina di registrazione (mostra/nascondi campi aziendali)
 * 4. Indicatore di robustezza della password
 * 5. Gestione dello stato di caricamento dei pulsanti di invio
 */

"use strict";

document.addEventListener("DOMContentLoaded", () => {
  // ── 1. Gestione Visibilità Password ──────────────────────────────────────
  document.querySelectorAll(".toggle-pw").forEach((btn) => {
    btn.addEventListener("click", () => {
      const targetId = btn.dataset.target;
      const input = document.getElementById(targetId);
      if (!input) return;

      const isHidden = input.type === "password";
      input.type = isHidden ? "text" : "password";

      const icon = btn.querySelector("i");
      if (icon) {
        icon.className = isHidden ? "bi bi-eye-slash" : "bi bi-eye";
      }
    });
  });

  // ── 2. Validazione in linea lato client ───────────────────────────────────

  /**
   * Mostra o cancella un messaggio di errore su un gruppo di campi.
   * @param {string} fieldId     ID dell'elemento di input
   * @param {string|null} msg    Messaggio di errore (null = cancella)
   */
  function setError(fieldId, msg) {
    const input = document.getElementById(fieldId);
    const errEl = document.getElementById("err-" + fieldId);
    if (!input) return;

    if (msg) {
      input.classList.add("is-invalid");
      input.classList.remove("is-valid");
      if (errEl) errEl.textContent = msg;
    } else {
      input.classList.remove("is-invalid");
      input.classList.add("is-valid");
      if (errEl) errEl.textContent = "";
    }
  }

  // ── 3. Validazione Modulo di Accesso (Login) ──────────────────────────────
  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
      let valid = true;

      const email = document.getElementById("email");
      const password = document.getElementById("password");

      if (!email.value.trim()) {
        setError("email", "Email is required.");
        valid = false;
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        setError("email", "Please enter a valid email address.");
        valid = false;
      } else {
        setError("email", null);
      }

      if (!password.value) {
        setError("password", "Password is required.");
        valid = false;
      } else {
        setError("password", null);
      }

      if (!valid) {
        e.preventDefault();
        return;
      }

      // Stato di caricamento
      const btn = document.getElementById("loginBtn");
      const btnText = btn?.querySelector(".btn-text");
      const spinner = btn?.querySelector(".btn-spinner");
      if (btn) {
        btn.disabled = true;
        btnText?.classList.add("d-none");
        spinner?.classList.remove("d-none");
      }
    });
  }

  // ── 4. Validazione Modulo di Registrazione ───────────────────────────────
  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    // Validazione all'uscita dal campo (blur - feedback in tempo reale)
    [
      "first_name",
      "last_name",
      "email",
      "password",
      "password_confirm",
    ].forEach((id) => {
      const el = document.getElementById(id);
      if (!el) return;
      el.addEventListener("blur", () => validateRegisterField(id));
      el.addEventListener("input", () => {
        if (el.classList.contains("is-invalid")) validateRegisterField(id);
      });
    });

    function validateRegisterField(id) {
      const el = document.getElementById(id);
      if (!el) return true;
      const val = el.value.trim();
      let ok = true;

      if (id === "first_name") {
        if (!val) {
          setError("first_name", "First name is required.");
          ok = false;
        } else setError("first_name", null);
      }
      if (id === "last_name") {
        if (!val) {
          setError("last_name", "Last name is required.");
          ok = false;
        } else setError("last_name", null);
      }
      if (id === "email") {
        if (!val) {
          setError("email", "Email is required.");
          ok = false;
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
          setError("email", "Invalid email.");
          ok = false;
        } else setError("email", null);
      }
      if (id === "password") {
        if (val.length < 8) {
          setError("password", "At least 8 characters required.");
          ok = false;
        } else if (!/[A-Z]/.test(val)) {
          setError("password", "At least one uppercase letter.");
          ok = false;
        } else if (!/[0-9]/.test(val)) {
          setError("password", "At least one number.");
          ok = false;
        } else setError("password", null);
        updateStrengthBar(val);
      }
      if (id === "password_confirm") {
        const pw = document.getElementById("password")?.value ?? "";
        if (el.value !== pw) {
          setError("password_confirm", "Passwords do not match.");
          ok = false;
        } else setError("password_confirm", null);
      }
      return ok;
    }

    registerForm.addEventListener("submit", (e) => {
      const fields = [
        "first_name",
        "last_name",
        "email",
        "password",
        "password_confirm",
      ];
      const allOk = fields.map(validateRegisterField).every(Boolean);
      if (!allOk) {
        e.preventDefault();
        return;
      }

      // Stato di caricamento
      const btn = document.getElementById("registerBtn");
      const text = btn?.querySelector(".btn-text");
      const spin = btn?.querySelector(".btn-spinner");
      if (btn) {
        btn.disabled = true;
        text?.classList.add("d-none");
        spin?.classList.remove("d-none");
      }
    });
  }

  // ── 5. Barra di robustezza della password ────────────────────────────────
  function updateStrengthBar(pw) {
    const bar = document.getElementById("pwStrengthBar");
    if (!bar) return;

    let score = 0;
    if (pw.length >= 8) score++;
    if (/[A-Z]/.test(pw)) score++;
    if (/[0-9]/.test(pw)) score++;
    if (/[^A-Za-z0-9]/.test(pw)) score++;

    bar.className = "pw-strength__bar";
    if (score > 0) bar.classList.add("strength-" + score);
  }

  const pwField = document.getElementById("password");
  if (pwField && document.getElementById("registerForm")) {
    pwField.addEventListener("input", () => updateStrengthBar(pwField.value));
  }

  // ── 6. Selezione Ruolo (Pagina di registrazione) ─────────────────────────
  const roleBtns = document.querySelectorAll(".role-btn");
  const roleInput = document.getElementById("roleInput");
  const businessFields = document.getElementById("businessFields");

  roleBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      roleBtns.forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");

      const role = btn.dataset.role;
      if (roleInput) roleInput.value = role;

      if (businessFields) {
        if (role === "business") {
          businessFields.classList.remove("d-none");
        } else {
          businessFields.classList.add("d-none");
        }
      }
    });
  });

  // ── 7. Rimozione automatica messaggi flash dopo 5 s ─────────────────────
  document.querySelectorAll(".es-flash").forEach((el) => {
    setTimeout(() => {
      el.style.transition = "opacity .4s ease";
      el.style.opacity = "0";
      setTimeout(() => el.remove(), 400);
    }, 5000);
  });

  // ── 8. Gestione Quantità Biglietti (Pagina Evento) ──────────────────────
  const ticketQtyInput = document.getElementById("ticketQty");
  if (ticketQtyInput) {
    const btnDecrease = document.getElementById("btnDecreaseQty");
    const btnIncrease = document.getElementById("btnIncreaseQty");

    if (btnDecrease) {
      btnDecrease.addEventListener("click", () => {
        if (parseInt(ticketQtyInput.value) > 1) {
          ticketQtyInput.value--;
        }
      });
    }

    if (btnIncrease) {
      btnIncrease.addEventListener("click", () => {
        const max = parseInt(ticketQtyInput.max) || Infinity;
        if (parseInt(ticketQtyInput.value) < max) {
          ticketQtyInput.value++;
        }
      });
    }
  }
});