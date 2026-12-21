(() => {
  "use strict";
  if (window.agarwalSiteInitialized) return;
  window.agarwalSiteInitialized = true;

  // The editor uses an ordinary Gallery. Playback is a frontend enhancement only.
  document.querySelectorAll(".is-style-agarwal-slideshow").forEach(function (gallery) {
    const slides = Array.from(gallery.children).filter(function (child) {
      return child.classList.contains("wp-block-image");
    });
    if (slides.length < 2) return;

    const container = gallery.closest(".slideshow") || gallery.parentElement;
    const hero = gallery.closest(".home-intro");
    const motionPreference = window.matchMedia("(prefers-reduced-motion: reduce)");
    let current = 0;
    let paused = motionPreference.matches;
    let hovered = false;
    let timer;
    const controls = document.createElement("div");
    controls.className = "slide-controls";
    const count = document.createElement("span");
    const buttons = document.createElement("div");

    function button(label, accessibleLabel, action) {
      const element = document.createElement("button");
      element.type = "button";
      element.textContent = label;
      element.setAttribute("aria-label", accessibleLabel);
      element.addEventListener("click", action);
      buttons.append(element);
      return element;
    }

    const playback = button("Pause", "Pause automatic slideshow", function () {
      paused = !paused;
      schedule();
    });
    button("‹ Prev", "Previous research image", function () { show(current - 1); schedule(); });
    button("Next ›", "Next research image", function () { show(current + 1); schedule(); });
    controls.append(count, buttons);
    gallery.after(controls);

    function show(index) {
      current = (index + slides.length) % slides.length;
      slides.forEach(function (slide, number) { slide.hidden = number !== current; });
      count.textContent = String(current + 1).padStart(2, "0") + " / " + String(slides.length).padStart(2, "0");
      if (hero) {
        ["quantum", "photonics", "phase"].forEach(function (topic) {
          const word = hero.querySelector(".hero-" + topic);
          if (word) word.classList.toggle("active-topic", slides[current].classList.contains(topic + "-slide"));
        });
      }
    }

    function schedule() {
      clearInterval(timer);
      playback.textContent = paused ? "Play" : "Pause";
      playback.setAttribute("aria-label", paused ? "Play automatic slideshow" : "Pause automatic slideshow");
      playback.setAttribute("aria-pressed", String(paused));
      if (!paused && !hovered && !container.contains(document.activeElement) && !document.hidden) {
        timer = setInterval(function () { show(current + 1); }, 4000);
      }
    }

    container.addEventListener("mouseenter", function () { hovered = window.matchMedia("(hover: hover) and (pointer: fine)").matches; schedule(); });
    container.addEventListener("mouseleave", function () { hovered = false; schedule(); });
    container.addEventListener("focusin", schedule);
    container.addEventListener("focusout", function () { setTimeout(schedule, 0); });
    document.addEventListener("visibilitychange", schedule);
    motionPreference.addEventListener("change", function () { paused = motionPreference.matches; schedule(); });
    show(0);
    schedule();
  });

  document.querySelectorAll(".site-header nav.main-nav").forEach(function (navigation, index) {
    if (navigation.parentElement.closest(".main-nav") || navigation.dataset.agarwalNavigation) return;
    const header = navigation.closest(".header-inner");
    if (!header || !navigation.querySelector("a")) return;
    navigation.dataset.agarwalNavigation = "true";
    const mobileView = window.matchMedia("(max-width: 760px)");
    const toggle = document.createElement("button");
    let expanded = false;
    navigation.id = navigation.id || "agarwal-main-navigation-" + (index + 1);
    toggle.type = "button";
    toggle.className = "navigation-toggle";
    toggle.setAttribute("aria-controls", navigation.id);
    toggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false"><path class="navigation-open-icon" d="M3 6h18M3 12h18M3 18h18"/><path class="navigation-close-icon" d="m5 5 14 14M19 5 5 19"/></svg>';
    navigation.before(toggle);
    header.classList.add("has-expandable-navigation");

    function setMenuOpen(open) {
      expanded = mobileView.matches && open;
      toggle.hidden = !mobileView.matches;
      navigation.hidden = mobileView.matches && !expanded;
      toggle.setAttribute("aria-expanded", String(expanded));
      toggle.setAttribute("aria-label", expanded ? "Close navigation menu" : "Open navigation menu");
    }

    toggle.addEventListener("click", function () { setMenuOpen(!expanded); });
    header.addEventListener("keydown", function (event) {
      if (expanded && event.key === "Escape") {
        setMenuOpen(false);
        toggle.focus();
      }
    });
    navigation.addEventListener("click", function (event) {
      if (expanded && event.target.closest("a") && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
        setMenuOpen(false);
        toggle.focus();
      }
    });
    document.addEventListener("click", function (event) {
      if (expanded && !header.contains(event.target)) setMenuOpen(false);
    });
    document.addEventListener("focusin", function (event) {
      if (expanded && !header.contains(event.target)) setMenuOpen(false);
    });
    mobileView.addEventListener("change", function () {
      const focusInMenu = navigation.contains(document.activeElement);
      const focusOnToggle = document.activeElement === toggle;
      setMenuOpen(false);
      if (mobileView.matches && focusInMenu) toggle.focus();
      else if (!mobileView.matches && focusOnToggle) navigation.querySelector("a").focus();
    });
    setMenuOpen(false);
  });

  const menus = Array.from(document.querySelectorAll(".research-nav, .people-nav"));
  let scrollPending = false;
  let pendingSection = null;
  let sectionScrollTimer;
  function updateSectionNavigation() {
    scrollPending = false;
    menus.forEach(function (menu) {
      const menuStyle = getComputedStyle(menu);
      const barBottom = window.matchMedia("(max-width: 960px)").matches ? (parseFloat(menuStyle.top) || 0) + menu.getBoundingClientRect().height + 16 : 0;
      const readingLine = Math.max(Math.min(200, window.innerHeight / 3), barBottom);
      const links = Array.from(menu.querySelectorAll('a[href^="#"]'));
      const sections = links.map(function (link) {
        return document.getElementById(link.hash.slice(1));
      }).filter(Boolean);
      if (!sections.length) return;
      let current = sections[0];
      sections.forEach(function (section) {
        if (section.getBoundingClientRect().top <= readingLine) current = section;
      });
      if (window.scrollY > 0 && window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 2) current = sections[sections.length - 1];
      // Keep the tapped destination selected while smooth scrolling passes other sections.
      if (pendingSection && sections.includes(pendingSection)) current = pendingSection;
      links.forEach(function (link) {
        const active = link.hash === "#" + current.id;
        const becameActive = active && !link.classList.contains("active");
        link.classList.toggle("active", active);
        if (active) link.setAttribute("aria-current", "location");
        else link.removeAttribute("aria-current");
        if (becameActive && menu.scrollWidth > menu.clientWidth) {
          const bar = menu.getBoundingClientRect();
          const item = link.getBoundingClientRect();
          if (item.left < bar.left || item.right > bar.right) {
            menu.scrollLeft += item.left - bar.left - Math.max(0, (bar.width - item.width) / 2);
          }
        }
      });
    });
  }
  if (menus.length) {
    function finishSectionScroll() {
      clearTimeout(sectionScrollTimer);
      pendingSection = null;
      updateSectionNavigation();
    }
    menus.forEach(function (menu) {
      menu.addEventListener("click", function (event) {
        const link = event.target.closest('a[href^="#"]');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        pendingSection = document.getElementById(link.hash.slice(1));
        if (!pendingSection) return;
        updateSectionNavigation();
        clearTimeout(sectionScrollTimer);
        // Also release the selection if the link needs no scrolling.
        sectionScrollTimer = setTimeout(finishSectionScroll, 900);
      });
    });
    window.addEventListener("scroll", function () {
      if (!scrollPending) { scrollPending = true; requestAnimationFrame(updateSectionNavigation); }
      if (pendingSection) {
        clearTimeout(sectionScrollTimer);
        sectionScrollTimer = setTimeout(finishSectionScroll, 160);
      }
    }, { passive: true });
    window.addEventListener("scrollend", finishSectionScroll);
    window.addEventListener("touchstart", finishSectionScroll, { passive: true });
    window.addEventListener("wheel", finishSectionScroll, { passive: true });
    window.addEventListener("keydown", function (event) {
      if (["ArrowDown", "ArrowUp", "PageDown", "PageUp", "Home", "End", " "].includes(event.key)) finishSectionScroll();
    });
    window.addEventListener("resize", updateSectionNavigation);
    window.addEventListener("pageshow", finishSectionScroll);
    window.addEventListener("load", updateSectionNavigation);
    updateSectionNavigation();
  }

  // Page identity matters when the installation uses plain WordPress permalinks.
  function pageIdentity(url) {
    return url.pathname.replace(/\/$/, "") + "?" + (url.searchParams.get("page_id") || url.searchParams.get("p") || "");
  }
  const currentUrl = new URL(window.location.href);
  document.querySelectorAll(".main-nav a").forEach(function (link) {
    const destination = new URL(link.href, currentUrl);
    const active = destination.origin === currentUrl.origin && pageIdentity(destination) === pageIdentity(currentUrl);
    link.classList.toggle("active", active);
    if (active) link.setAttribute("aria-current", "page");
    else link.removeAttribute("aria-current");
  });
})();
