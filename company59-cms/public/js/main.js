/* ==========================================================================
   CÔNG TY 59 - OFFICIAL CORPORATE BLUE INTERACTIVE JAVASCRIPT
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  
  // --- 1. STICKY HEADER & BACK TO TOP BUTTON ---
  const siteHeader = document.getElementById('site-header');
  const backToTopBtn = document.getElementById('back-to-top');

  window.addEventListener('scroll', () => {
    if (window.scrollY > 80) {
      if (siteHeader) siteHeader.classList.add('scrolled');
      if (backToTopBtn) backToTopBtn.classList.add('active');
    } else {
      if (siteHeader) siteHeader.classList.remove('scrolled');
      if (backToTopBtn) backToTopBtn.classList.remove('active');
    }
  });

  if (backToTopBtn) {
    backToTopBtn.addEventListener('click', () => {
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });
  }

  // --- 2. HERO SHOWCASE SLIDER ---
  const slides = document.querySelectorAll('.hero-slide');
  const prevBtn = document.getElementById('hero-prev');
  const nextBtn = document.getElementById('hero-next');
  let currentSlide = 0;
  let slideInterval;

  function showSlide(index) {
    slides.forEach((slide, i) => {
      if (i === index) {
        slide.classList.add('active');
      } else {
        slide.classList.remove('active');
      }
    });
  }

  function nextSlide() {
    if (slides.length === 0) return;
    currentSlide = (currentSlide + 1) % slides.length;
    showSlide(currentSlide);
  }

  function prevSlide() {
    if (slides.length === 0) return;
    currentSlide = (currentSlide - 1 + slides.length) % slides.length;
    showSlide(currentSlide);
  }

  function startSlider() {
    if (slides.length > 0) {
      slideInterval = setInterval(nextSlide, 6000);
    }
  }

  function stopSlider() {
    clearInterval(slideInterval);
  }

  if (nextBtn && prevBtn) {
    nextBtn.addEventListener('click', () => {
      stopSlider();
      nextSlide();
      startSlider();
    });

    prevBtn.addEventListener('click', () => {
      stopSlider();
      prevSlide();
      startSlider();
    });
  }

  startSlider();

  // --- 3. FLOATING WIDGET TABS ---
  const widgetTabBtns = document.querySelectorAll('.widget-tab-btn');
  widgetTabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      widgetTabBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    });
  });

  // --- 4. SIDEMENU DRAWER PANEL ---
  const sidemenuTrigger = document.getElementById('sidemenu-trigger');
  const sidemenuDrawer = document.getElementById('sidemenu-drawer');
  const sidemenuOverlay = document.getElementById('sidemenu-overlay');
  const drawerCloseBtn = document.getElementById('drawer-close-btn');

  function openDrawer() {
    if (sidemenuDrawer && sidemenuOverlay) {
      sidemenuDrawer.classList.add('active');
      sidemenuOverlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeDrawer() {
    if (sidemenuDrawer && sidemenuOverlay) {
      sidemenuDrawer.classList.remove('active');
      sidemenuOverlay.classList.remove('active');
      document.body.style.overflow = 'auto';
    }
  }

  if (sidemenuTrigger) sidemenuTrigger.addEventListener('click', openDrawer);
  if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
  if (sidemenuOverlay) sidemenuOverlay.addEventListener('click', closeDrawer);

  // Drawer Dropdown Toggles
  const drawerToggles = document.querySelectorAll('.drawer-toggle');
  drawerToggles.forEach(toggle => {
    toggle.addEventListener('click', () => {
      const parentItem = toggle.closest('.drawer-nav-item');
      if (parentItem) {
        parentItem.classList.toggle('active');
      }
    });
  });

  // --- 5. SEARCH POPOVER TOGGLE ---
  const searchToggleBtn = document.getElementById('search-toggle-btn');
  const searchPopover = document.getElementById('search-popover');

  if (searchToggleBtn && searchPopover) {
    searchToggleBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      searchPopover.classList.toggle('active');
    });

    document.addEventListener('click', (e) => {
      if (!searchPopover.contains(e.target) && e.target !== searchToggleBtn) {
        searchPopover.classList.remove('active');
      }
    });
  }

  // --- 5.5 VIDEO CAROUSEL SHOWCASE ---
  const videoSlides = document.querySelectorAll('.video-slide');
  const videoPrevBtn = document.getElementById('video-prev-btn');
  const videoNextBtn = document.getElementById('video-next-btn');
  let currentVideoIdx = 0;

  function showVideoSlide(index) {
    if (videoSlides.length === 0) return;
    
    // Stop currently playing iframe by resetting its src
    const currentSlide = videoSlides[currentVideoIdx];
    if (currentSlide) {
      const iframe = currentSlide.querySelector('iframe');
      if (iframe) {
        iframe.src = iframe.src;
      }
      currentSlide.style.opacity = '0';
      currentSlide.style.zIndex = '1';
      currentSlide.style.pointerEvents = 'none';
    }
    
    currentVideoIdx = index;
    
    // Show new slide
    const nextSlide = videoSlides[currentVideoIdx];
    if (nextSlide) {
      nextSlide.style.opacity = '1';
      nextSlide.style.zIndex = '2';
      nextSlide.style.pointerEvents = 'auto';
    }
  }

  if (videoPrevBtn && videoNextBtn) {
    videoPrevBtn.addEventListener('click', () => {
      const newIdx = (currentVideoIdx - 1 + videoSlides.length) % videoSlides.length;
      showVideoSlide(newIdx);
    });

    videoNextBtn.addEventListener('click', () => {
      const newIdx = (currentVideoIdx + 1) % videoSlides.length;
      showVideoSlide(newIdx);
    });
  }


  // --- 6. PROJECTS SECTION (CATEGORY TABS FILTER + CURATED 6 ITEMS + LOAD MORE EXPANDER) ---
  const projectCards = Array.from(document.querySelectorAll('.project-card'));
  const filterBtns = document.querySelectorAll('.filter-btn');
  const loadMoreBtn = document.getElementById('load-more-projects-btn');
  const INITIAL_VISIBLE_COUNT = 6;
  let currentCategory = 'all';
  let isExpanded = false;

  function updateProjectsDisplay() {
    if (projectCards.length === 0) return;

    const matchingCards = projectCards.filter(card => {
      const cardCategory = card.getAttribute('data-category');
      return currentCategory === 'all' || cardCategory === currentCategory;
    });

    const totalMatching = matchingCards.length;

    // Apply visibility to all cards
    projectCards.forEach(card => {
      const cardCategory = card.getAttribute('data-category');
      const matches = (currentCategory === 'all' || cardCategory === currentCategory);

      if (!matches) {
        card.style.display = 'none';
        card.style.animation = 'none';
      }
    });

    matchingCards.forEach((card, index) => {
      if (isExpanded || index < INITIAL_VISIBLE_COUNT) {
        card.style.display = 'flex';
        card.style.animation = 'fadeInUp 0.35s ease forwards';
      } else {
        card.style.display = 'none';
        card.style.animation = 'none';
      }
    });

    // Update Load More Button
    if (loadMoreBtn) {
      const isEn = document.documentElement.lang === 'en' || window.location.pathname.includes('/en');
      const remaining = totalMatching - INITIAL_VISIBLE_COUNT;

      if (totalMatching <= INITIAL_VISIBLE_COUNT) {
        loadMoreBtn.style.display = 'none';
      } else {
        loadMoreBtn.style.display = 'inline-flex';
        if (isExpanded) {
          loadMoreBtn.innerHTML = `<i class="fa-solid fa-angles-up"></i> <span>${isEn ? 'Show Less' : 'Thu Gọn'}</span>`;
        } else {
          loadMoreBtn.innerHTML = `<i class="fa-solid fa-angles-down"></i> <span>${isEn ? `Load More (+${remaining} Projects)` : `Xem Thêm (+${remaining} Công Trình)`}</span>`;
        }
      }
    }
  }

  if (loadMoreBtn) {
    loadMoreBtn.addEventListener('click', () => {
      isExpanded = !isExpanded;
      updateProjectsDisplay();
      if (!isExpanded) {
        const projectsSection = document.getElementById('projects');
        if (projectsSection) {
          projectsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    });
  }

  // Category Filter Click Event
  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      currentCategory = btn.getAttribute('data-filter') || 'all';
      isExpanded = false; // Reset to 6 items when switching category
      updateProjectsDisplay();
    });
  });

  // Initial render: show top 6
  updateProjectsDisplay();

  // --- PROJECT INDEX DROPDOWN URL PARSER (?cat=dan-dung) ---
  const urlParams = new URLSearchParams(window.location.search);
  const catParam = urlParams.get('cat');
  if (catParam) {
    const targetFilterBtn = document.querySelector(`.filter-btn[data-filter="${catParam}"]`);
    if (targetFilterBtn) {
      filterBtns.forEach(b => b.classList.remove('active'));
      targetFilterBtn.classList.add('active');
      currentCategory = catParam;
      isExpanded = false;
      updateProjectsDisplay();

      const projectsSection = document.getElementById('projects');
      if (projectsSection) {
        setTimeout(() => {
          projectsSection.scrollIntoView({ behavior: 'smooth' });
        }, 250);
      }
    }
  }

  // --- 7. ANIMATE PROGRESS BARS ON SCROLL (VISUAL SHOWCASE) ---
  const progressBars = document.querySelectorAll('.progress-bar-fill');
  const visualSection = document.getElementById('visual-showcase');

  if (visualSection && progressBars.length > 0) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          progressBars.forEach(bar => {
            const targetWidth = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
              bar.style.width = targetWidth;
            }, 100);
          });
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.2 });

    observer.observe(visualSection);
  }

  // --- 7.5 ANIMATE EVIDENCE METRIC COUNTERS ON SCROLL ---
  const counterElements = document.querySelectorAll('[data-counter]');
  const aboutSection = document.getElementById('about');

  function animateCounters() {
    counterElements.forEach(el => {
      const target = parseFloat(el.getAttribute('data-counter'));
      if (isNaN(target)) return;

      const suffix = el.getAttribute('data-suffix') || '';
      const prefix = el.getAttribute('data-prefix') || '';
      const isComma = el.getAttribute('data-format') === 'comma';
      const decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
      const duration = 1600; // ms
      const startTime = performance.now();

      function updateCounter(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        // easeOutQuart
        const ease = 1 - Math.pow(1 - progress, 4);
        const currentVal = target * ease;

        let formatted = decimals > 0 ? currentVal.toFixed(decimals) : Math.floor(currentVal).toString();
        if (isComma) {
          formatted = formatted.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }

        el.textContent = `${prefix}${formatted}${suffix}`;

        if (progress < 1) {
          requestAnimationFrame(updateCounter);
        } else {
          let finalFormatted = decimals > 0 ? target.toFixed(decimals) : target.toString();
          if (isComma) {
            finalFormatted = finalFormatted.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
          }
          el.textContent = `${prefix}${finalFormatted}${suffix}`;
        }
      }

      requestAnimationFrame(updateCounter);
    });
  }

  if (aboutSection && counterElements.length > 0) {
    const counterObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCounters();
          counterObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.25 });

    counterObserver.observe(aboutSection);
  }

  // --- 8. SMOOTH SCROLLING FOR ALL NAV LINKS ---
  const allNavLinks = document.querySelectorAll('a[href^="#"]');
  allNavLinks.forEach(link => {
    link.addEventListener('click', (e) => {
      const targetId = link.getAttribute('href');
      if (targetId && targetId.length > 1) {
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
          e.preventDefault();
          targetElement.scrollIntoView({ behavior: 'smooth' });
          closeDrawer();
        }
      }
    });
  });
});

function openProjectModalFromElement(el) {
  if (!el) return;
  const title = el.getAttribute('data-title') || '';
  const imageSrc = el.getAttribute('data-image') || '';
  const description = el.getAttribute('data-desc') || '';
  openProjectModal(title, imageSrc, description);
}

// --- GLOBAL MODAL FUNCTIONALITY ---
function openProjectModal(title, imageSrc, description) {
  const overlay = document.getElementById('modal-overlay');
  const img = document.getElementById('modal-img');
  const modalTitle = document.getElementById('modal-title');
  const modalDesc = document.getElementById('modal-desc');

  if (overlay && img && modalTitle && modalDesc) {
    img.src = imageSrc;
    modalTitle.textContent = title;
    modalDesc.textContent = description;
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal() {
  const overlay = document.getElementById('modal-overlay');
  if (overlay) {
    overlay.classList.remove('active');
    document.body.style.overflow = 'auto';
  }
}

// --- 10. GLOBAL LIGHTBOX INITIALIZATION ---
document.addEventListener('DOMContentLoaded', () => {
  if (typeof GLightbox !== 'undefined') {
    const lightbox = GLightbox({
      selector: '.glightbox',
      touchNavigation: true,
      loop: true,
      zoomable: true,
      openEffect: 'fade',
      closeEffect: 'fade'
    });
  }
});

