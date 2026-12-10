/* ==========================================================================
   Admin Panel JavaScript
   Sidebar toggle, confirmations, bulk selection and small UX touches.
   ========================================================================== */
document.addEventListener("DOMContentLoaded", function () {
  /* ---------- Mobile sidebar ---------- */
  const sidebar = document.querySelector(".admin-sidebar");
  const overlay = document.querySelector(".sidebar-overlay");
  const toggle = document.getElementById("sidebarToggle");

  function openSidebar() {
    if (sidebar) sidebar.classList.add("open");
    if (overlay) overlay.classList.add("show");
  }
  function closeSidebar() {
    if (sidebar) sidebar.classList.remove("open");
    if (overlay) overlay.classList.remove("show");
  }

  if (toggle) toggle.addEventListener("click", openSidebar);
  if (overlay) overlay.addEventListener("click", closeSidebar);
  document.querySelectorAll(".sidebar-link").forEach(function (link) {
    link.addEventListener("click", function () {
      if (window.innerWidth < 992) closeSidebar();
    });
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeSidebar();
  });

  /* ---------- Confirm before dangerous actions ---------- */
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      const message = form.getAttribute("data-confirm") || "Are you sure?";
      if (!window.confirm(message)) e.preventDefault();
    });
  });
  document.querySelectorAll("[data-confirm-click]").forEach(function (el) {
    el.addEventListener("click", function (e) {
      const message = el.getAttribute("data-confirm-click") || "Are you sure?";
      if (!window.confirm(message)) e.preventDefault();
    });
  });

  /* ---------- Bulk selection ---------- */
  const selectAll = document.getElementById("selectAll");
  const bulkBar = document.getElementById("bulkBar");
  const bulkCount = document.getElementById("bulkCount");

  function rowChecks() {
    return Array.prototype.slice.call(document.querySelectorAll(".row-check"));
  }

  function updateBulk() {
    const checks = rowChecks();
    const checked = checks.filter(function (c) { return c.checked; });

    if (bulkBar) bulkBar.classList.toggle("show", checked.length > 0);
    if (bulkCount) {
      bulkCount.textContent =
        checked.length + (checked.length === 1 ? " enquiry selected" : " enquiries selected");
    }
    if (selectAll) {
      selectAll.checked = checked.length > 0 && checked.length === checks.length;
      selectAll.indeterminate = checked.length > 0 && checked.length < checks.length;
    }
  }

  if (selectAll) {
    selectAll.addEventListener("change", function () {
      rowChecks().forEach(function (c) { c.checked = selectAll.checked; });
      updateBulk();
    });
  }
  rowChecks().forEach(function (c) { c.addEventListener("change", updateBulk); });
  updateBulk();

  /* ---------- Auto-dismiss alerts ---------- */
  document.querySelectorAll(".admin-alert[data-autohide]").forEach(function (alert) {
    setTimeout(function () {
      alert.style.transition = "opacity .4s ease";
      alert.style.opacity = "0";
      setTimeout(function () { alert.remove(); }, 400);
    }, 6000);
  });

  document.querySelectorAll(".btn-close-alert").forEach(function (btn) {
    btn.addEventListener("click", function () {
      const alert = btn.closest(".admin-alert");
      if (alert) alert.remove();
    });
  });

  /* ---------- Password visibility ---------- */
  document.querySelectorAll("[data-toggle-password]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      const input = document.querySelector(btn.getAttribute("data-toggle-password"));
      if (!input) return;
      input.type = input.type === "password" ? "text" : "password";
      btn.classList.toggle("bi-eye");
      btn.classList.toggle("bi-eye-slash");
    });
  });

  /* ---------- Prevent accidental double submits ---------- */
  document.querySelectorAll("form[data-once]").forEach(function (form) {
    form.addEventListener("submit", function () {
      const btn = form.querySelector('[type="submit"]');
      if (btn) {
        btn.disabled = true;
        setTimeout(function () { btn.disabled = false; }, 4000);
      }
    });
  });
});
