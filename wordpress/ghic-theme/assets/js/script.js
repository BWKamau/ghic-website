// Shared interactions for every GHIC page: mobile navigation and the current footer year.
const menuToggle = document.querySelector(".menu-toggle");
const primaryNav = document.querySelector("#primary-nav");

// Close the mobile menu after a visitor chooses a destination or returns to desktop width.
function closeMenu() {
  if (!menuToggle || !primaryNav) return;
  menuToggle.setAttribute("aria-expanded", "false");
  menuToggle.setAttribute("aria-label", "Open navigation");
  primaryNav.classList.remove("is-open");
  document.body.classList.remove("menu-open");
}

// Not every page has to render the same navigation controls (for example, future landing pages).
if (menuToggle && primaryNav) {
  menuToggle.addEventListener("click", () => {
    const isExpanded = menuToggle.getAttribute("aria-expanded") === "true";
    menuToggle.setAttribute("aria-expanded", String(!isExpanded));
    menuToggle.setAttribute("aria-label", isExpanded ? "Open navigation" : "Close navigation");
    primaryNav.classList.toggle("is-open", !isExpanded);
    document.body.classList.toggle("menu-open", !isExpanded);
  });

  primaryNav.addEventListener("click", (event) => {
    if (event.target.closest("a")) closeMenu();
  });

  // Listen for breakpoint changes instead of running the handler for every resize event.
  window.matchMedia("(min-width: 761px)").addEventListener("change", (event) => {
    if (event.matches) closeMenu();
  });
}

// Update any footer year placeholder without requiring an element on every page.
document.querySelectorAll("[data-current-year]").forEach((year) => {
  year.textContent = new Date().getFullYear();
});

const contactStatus = document.querySelector("[data-contact-status]");
if (contactStatus) {
  const contactMessages = {
    sent: "Thank you. Your message has been sent to GHIC.",
    invalid: "Please check the required fields, message length, and consent box, then submit again.",
    unavailable: "The contact form is not yet configured to deliver messages. Please contact the website administrator.",
    failed: "GHIC could not send your message. Please try again later.",
    rate_limited: "Too many submissions have been received from this connection. Please wait a few minutes and try again."
  };
  const contactResult = new URLSearchParams(window.location.search).get("contact_status");
  if (Object.prototype.hasOwnProperty.call(contactMessages, contactResult)) {
    contactStatus.textContent = contactMessages[contactResult];
    contactStatus.classList.add(`is-${contactResult}`);
    contactStatus.hidden = false;
  }
}

const contactTopic = document.querySelector("#contact-topic");
if (contactTopic) {
  document.querySelectorAll("[data-enquiry-type]").forEach((link) => {
    link.addEventListener("click", () => {
      contactTopic.value = link.dataset.enquiryType;
    });
  });
}

// Reveal sections and key cards gently while leaving all content visible without motion support.
const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
if ("IntersectionObserver" in window && !reduceMotion) {
  const revealItems = document.querySelectorAll([
    "main .hero-content > *",
    "main .hero-project",
    "main .hero-visual",
    "main .page-hero-grid > *",
    "main .timeline > li",
    "main .page-card-grid > *",
    "main .phase-sequence > *",
    "main .future-work-grid > *",
    "main .process-line > *",
    "main .impact-grid > *",
    "main .ghic-entry-grid > *",
    "main .ghic-feature-grid > *",
    "main .contact-channel-grid > *",
    "main .contact-enquiry-inner > *",
    "main .impact-page-grid > *",
    "main .pillar-grid > *",
    "main .process-line > .process-card",
    "main .timeline > li",
    "main .statement-grid > *",
    "main .partner-detail-list > article",
    "main .objective-list > li",
    "main .gallery-grid > *",
    "main .ghic-static-album-photos > figure",
    "main .future-work-grid > *",
    "main .ghic-album-grid > *",
  ].join(","));

  revealItems.forEach((item, index) => {
    item.classList.add("scroll-reveal-item");
    item.style.setProperty("--reveal-order", String(index % 5));
  });

  const revealObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add("is-visible");
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.06, rootMargin: "0px 0px -32px 0px" });

  document.querySelectorAll("main section, main .ghic-single-inner").forEach((section) => {
    section.classList.add("scroll-reveal");
    revealObserver.observe(section);
  });
  revealItems.forEach((item) => revealObserver.observe(item));
  document.documentElement.classList.add("motion-enabled");
}

// Use a native dialog for an accessible, keyboard-friendly gallery lightbox.
const galleryButtons = [...document.querySelectorAll(".ghic-gallery-photo-button")];
if (galleryButtons.length && typeof HTMLDialogElement !== "undefined") {
  const dialog = document.createElement("dialog");
  dialog.className = "ghic-lightbox";
  dialog.setAttribute("aria-label", "GHIC photo viewer");
  dialog.innerHTML = [
    '<div class="ghic-lightbox-inner">',
    '<button class="ghic-lightbox-close" type="button" aria-label="Close photo viewer">×</button>',
    '<button class="ghic-lightbox-arrow ghic-lightbox-previous" type="button" aria-label="Previous photo">←</button>',
    '<figure class="ghic-lightbox-figure"><img alt=""><figcaption></figcaption></figure>',
    '<button class="ghic-lightbox-arrow ghic-lightbox-next" type="button" aria-label="Next photo">→</button>',
    "</div>",
  ].join("");
  document.body.append(dialog);

  const lightboxImage = dialog.querySelector("img");
  const lightboxCaption = dialog.querySelector("figcaption");
  const previousButton = dialog.querySelector(".ghic-lightbox-previous");
  const nextButton = dialog.querySelector(".ghic-lightbox-next");
  let activeGallery = [];
  let activeIndex = 0;

  function showGalleryPhoto(index) {
    if (!activeGallery.length) return;
    activeIndex = (index + activeGallery.length) % activeGallery.length;
    const item = activeGallery[activeIndex];
    const thumbnail = item.querySelector("img");
    lightboxImage.src = thumbnail.dataset.galleryFull || thumbnail.currentSrc || thumbnail.src;
    lightboxImage.alt = thumbnail.alt;
    lightboxCaption.textContent = item.querySelector("figcaption")?.textContent.trim() || "";
    previousButton.disabled = activeGallery.length < 2;
    nextButton.disabled = activeGallery.length < 2;
  }

  galleryButtons.forEach((button) => {
    button.addEventListener("click", () => {
      const grid = button.closest(".ghic-album-grid");
      activeGallery = [...grid.querySelectorAll(".ghic-album-photo")];
      activeIndex = activeGallery.indexOf(button.closest(".ghic-album-photo"));
      showGalleryPhoto(activeIndex);
      dialog.showModal();
    });
  });

  dialog.querySelector(".ghic-lightbox-close").addEventListener("click", () => dialog.close());
  previousButton.addEventListener("click", () => showGalleryPhoto(activeIndex - 1));
  nextButton.addEventListener("click", () => showGalleryPhoto(activeIndex + 1));
  dialog.addEventListener("click", (event) => {
    if (event.target === dialog) dialog.close();
  });
  dialog.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      dialog.close();
      return;
    }
    if (event.key === "ArrowLeft" && activeGallery.length > 1) {
      showGalleryPhoto(activeIndex - 1);
    }
    if (event.key === "ArrowRight" && activeGallery.length > 1) {
      showGalleryPhoto(activeIndex + 1);
    }
  });
}
