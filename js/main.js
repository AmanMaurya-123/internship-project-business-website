/**
 * Main JavaScript for Responsive Multi-Page Business Website
 * Features: active nav highlighting, back-to-top button, smooth scroll fallback,
 * contact form validation, gallery filter, lightbox.
 */

document.addEventListener("DOMContentLoaded", function () {
  initBackToTop();
  initActiveNav();
  initContactForm();
  initGalleryFilter();
  initLightbox();
});

/* ---------- Back to Top Button ---------- */
function initBackToTop() {
  const btn = document.getElementById("backToTop");
  if (!btn) return;

  const toggleBtn = () => {
    if (window.scrollY > 300) {
      btn.classList.add("show");
    } else {
      btn.classList.remove("show");
    }
  };

  window.addEventListener("scroll", toggleBtn);
  toggleBtn();

  btn.addEventListener("click", function () {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
}

/* ---------- Active Nav Link Highlighting ---------- */
function initActiveNav() {
  const currentPage = window.location.pathname.split("/").pop() || "index.html";
  const navLinks = document.querySelectorAll(".navbar .nav-link[data-page]");

  navLinks.forEach((link) => {
    const linkPage = link.getAttribute("data-page");
    if (linkPage === currentPage) {
      link.classList.add("active");
    } else {
      link.classList.remove("active");
    }
  });
}

/* ---------- Contact Form Validation ---------- */
function initContactForm() {
  const form = document.getElementById("contactForm");
  if (!form) return;

  const nameInput = document.getElementById("name");
  const emailInput = document.getElementById("email");
  const phoneInput = document.getElementById("phone");
  const messageInput = document.getElementById("message");
  const feedback = document.getElementById("formFeedback");

  const patterns = {
    name: /^[A-Za-z\s.'-]{2,60}$/,
    email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
    phone: /^[0-9+\-\s()]{7,20}$/
  };

  function showError(input, message) {
    const group = input.closest(".form-group");
    const errorEl = group.querySelector(".error-message");
    input.classList.add("error");
    input.classList.remove("valid");
    if (errorEl) errorEl.textContent = message;
  }

  function clearError(input) {
    const group = input.closest(".form-group");
    const errorEl = group.querySelector(".error-message");
    input.classList.remove("error");
    input.classList.add("valid");
    if (errorEl) errorEl.textContent = "";
  }

  function clearAllErrors() {
    [nameInput, emailInput, phoneInput, messageInput].forEach((input) => {
      const group = input.closest(".form-group");
      const errorEl = group ? group.querySelector(".error-message") : null;
      input.classList.remove("error", "valid");
      if (errorEl) errorEl.textContent = "";
    });
  }

  function validateName() {
    const value = nameInput.value.trim();
    if (value === "") {
      showError(nameInput, "Please enter your full name.");
      return false;
    }
    if (!patterns.name.test(value)) {
      showError(nameInput, "Name should contain letters only (2-60 characters).");
      return false;
    }
    clearError(nameInput);
    return true;
  }

  function validateEmail() {
    const value = emailInput.value.trim();
    if (value === "") {
      showError(emailInput, "Please enter your email address.");
      return false;
    }
    if (!patterns.email.test(value)) {
      showError(emailInput, "Please enter a valid email address (e.g. name@example.com).");
      return false;
    }
    clearError(emailInput);
    return true;
  }

  function validatePhone() {
    const value = phoneInput.value.trim();
    if (value === "") {
      showError(phoneInput, "Please enter your phone number.");
      return false;
    }
    if (!patterns.phone.test(value)) {
      showError(phoneInput, "Please enter a valid phone number (7-20 digits).");
      return false;
    }
    clearError(phoneInput);
    return true;
  }

  function validateMessage() {
    const value = messageInput.value.trim();
    if (value === "") {
      showError(messageInput, "Please enter your message.");
      return false;
    }
    if (value.length < 10) {
      showError(messageInput, "Message should be at least 10 characters long.");
      return false;
    }
    clearError(messageInput);
    return true;
  }

  // Real-time validation on blur
  nameInput.addEventListener("blur", validateName);
  emailInput.addEventListener("blur", validateEmail);
  phoneInput.addEventListener("blur", validatePhone);
  messageInput.addEventListener("blur", validateMessage);

  // Clear error while typing
  [nameInput, emailInput, phoneInput, messageInput].forEach((input) => {
    input.addEventListener("input", function () {
      if (input.classList.contains("error")) {
        const group = input.closest(".form-group");
        const errorEl = group.querySelector(".error-message");
        input.classList.remove("error");
        if (errorEl) errorEl.textContent = "";
      }
    });
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    feedback.className = "form-feedback";
    feedback.textContent = "";

    const isNameValid = validateName();
    const isEmailValid = validateEmail();
    const isPhoneValid = validatePhone();
    const isMessageValid = validateMessage();

    if (!(isNameValid && isEmailValid && isPhoneValid && isMessageValid)) {
      feedback.className = "form-feedback error";
      feedback.textContent = "Please fix the highlighted fields before submitting.";
      return;
    }

    // Static preview (opened directly from disk) cannot reach PHP/MySQL.
    if (window.location.protocol === "file:") {
      feedback.className = "form-feedback success";
      feedback.textContent = "Thank you! Your enquiry has been validated successfully. (Demo mode: run the site through XAMPP/PHP to store enquiries in MySQL.)";
      form.reset();
      clearAllErrors();
      feedback.scrollIntoView({ behavior: "smooth", block: "nearest" });
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    const originalBtn = submitBtn ? submitBtn.innerHTML : "";
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = "Sending...";
    }

    const formData = new FormData(form);
    formData.append("ajax", "1");

    fetch("php/send.php", {
      method: "POST",
      body: formData,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
        "Accept": "application/json"
      }
    })
      .then(function (response) {
        return response
          .json()
          .catch(function () {
            return { ok: false, message: "Unexpected server response. Please try again." };
          });
      })
      .then(function (data) {
        if (data && data.ok) {
          feedback.className = "form-feedback success";
          feedback.textContent = data.message || "Thank you! Your enquiry has been received.";
          form.reset();
          clearAllErrors();
          feedback.scrollIntoView({ behavior: "smooth", block: "nearest" });
          return;
        }

        if (data && data.errors) {
          Object.keys(data.errors).forEach(function (field) {
            const input = form.elements[field];
            if (input) showError(input, data.errors[field]);
          });
          feedback.className = "form-feedback error";
          feedback.textContent = data.message || "Please fix the highlighted fields and try again.";
        } else {
          feedback.className = "form-feedback error";
          feedback.textContent = (data && data.message) || "Something went wrong. Please try again.";
        }
      })
      .catch(function () {
        feedback.className = "form-feedback error";
        feedback.textContent = "Network error. Please check your connection and try again.";
      })
      .finally(function () {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalBtn;
        }
      });
  });
}

/* ---------- Gallery Filter ---------- */
function initGalleryFilter() {
  const filterButtons = document.querySelectorAll(".filter-btn");
  const galleryItems = document.querySelectorAll(".gallery-item");

  if (filterButtons.length === 0 || galleryItems.length === 0) return;

  filterButtons.forEach((btn) => {
    btn.addEventListener("click", function () {
      const filter = btn.getAttribute("data-filter");

      // Update active button
      filterButtons.forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");

      // Filter items
      galleryItems.forEach((item) => {
        const category = item.getAttribute("data-category");
        if (filter === "all" || category === filter) {
          item.classList.remove("hide");
        } else {
          item.classList.add("hide");
        }
      });
    });
  });
}

/* ---------- Lightbox ---------- */
function initLightbox() {
  const lightbox = document.getElementById("lightbox");
  const lightboxImg = document.getElementById("lightboxImg");
  const lightboxCaption = document.getElementById("lightboxCaption");
  const lightboxClose = document.getElementById("lightboxClose");
  const galleryCards = document.querySelectorAll(".gallery-card[data-full]");

  if (!lightbox || galleryCards.length === 0) return;

  function openLightbox(src, caption) {
    lightboxImg.src = src;
    lightboxImg.alt = caption || "Gallery image";
    lightboxCaption.textContent = caption || "";
    lightbox.classList.add("show");
    document.body.style.overflow = "hidden";
  }

  function closeLightbox() {
    lightbox.classList.remove("show");
    lightboxImg.src = "";
    document.body.style.overflow = "";
  }

  galleryCards.forEach((card) => {
    card.addEventListener("click", function () {
      const src = card.getAttribute("data-full");
      const caption = card.getAttribute("data-caption") || "";
      openLightbox(src, caption);
    });

    // Keyboard accessibility
    card.setAttribute("tabindex", "0");
    card.addEventListener("keydown", function (e) {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        card.click();
      }
    });
  });

  if (lightboxClose) {
    lightboxClose.addEventListener("click", closeLightbox);
  }

  // Close when clicking outside the image
  lightbox.addEventListener("click", function (e) {
    if (e.target === lightbox) {
      closeLightbox();
    }
  });

  // Close on Escape key
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && lightbox.classList.contains("show")) {
      closeLightbox();
    }
  });
}
