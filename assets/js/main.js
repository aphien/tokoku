/**
 * TokoKu Main JavaScript
 * 
 * TABLE OF CONTENTS:
 * 1. SHARED LOGIC (Theme Toggle, Sticky Header)
 * 2. DESKTOP SPECIFIC LOGIC
 * 3. SHARED COMPONENTS LOGIC (Hero Slider, etc)
 * 4. MOBILE SPECIFIC LOGIC (Drawer, Bottom Nav, Testimonials)
 * 5. PWA & UTILITIES
 */

document.addEventListener('DOMContentLoaded', function() {

    /* ==========================================================================
       1. SHARED LOGIC
       ========================================================================== */
    
    // 🌓 Theme Toggle (Light/Dark Mode)
    const modeToggles = document.querySelectorAll('.mode-toggle, #mode-toggle');
    const body = document.body;
    const html = document.documentElement;
    
    function applyTheme(theme, animate = false) {
        if (theme === 'auto') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        if (animate) {
            html.classList.add('theme-transitioning');
            setTimeout(() => html.classList.remove('theme-transitioning'), 400);
        }
        body.classList.remove('theme-dark', 'theme-light');
        body.classList.add('theme-' + theme);
        html.classList.remove('theme-dark', 'theme-light');
        html.classList.add('theme-' + theme);
        html.style.colorScheme = theme;
        try {
            document.cookie = 'tokoku_theme=' + theme + '; path=/; max-age=31536000; SameSite=Lax';
        } catch (e) {}
        if (typeof updateThemeColor === 'function') updateThemeColor();
        modeToggles.forEach(toggle => {
            const label = theme === 'dark' ? 'Beralih ke mode terang' : 'Beralih ke mode gelap';
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
        });
    }

    let savedTheme = null;
    try {
        savedTheme = localStorage.getItem('tokoku-theme');
    } catch (e) {}
    if (savedTheme) {
        applyTheme(savedTheme, false);
    } else if (html.classList.contains('theme-dark')) {
        applyTheme('dark', false);
    } else {
        applyTheme('light', false);
    }

    modeToggles.forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            e.preventDefault();
            const isDark = body.classList.contains('theme-dark') || html.classList.contains('theme-dark');
            const nextTheme = isDark ? 'light' : 'dark';
            applyTheme(nextTheme, true);
            try {
                localStorage.setItem('tokoku-theme', nextTheme);
            } catch (e) {}
        });
    });

    // 🕒 Unified High-Performance Scroll Handler (Sticky Header & Scroll to Top)
    const header = document.querySelector('.site-header');
    const scrollTopBtn = document.getElementById('scroll-to-top');
    let scrollTicking = false;

    function handleScrollUpdates() {
        const currentScrollY = window.scrollY || window.pageYOffset;

        // Sticky Header
        if (header) {
            if (currentScrollY > 50) {
                header.classList.add('sticky');
            } else {
                header.classList.remove('sticky');
            }
        }

        // Scroll to Top Button
        if (scrollTopBtn) {
            if (currentScrollY > 300) {
                scrollTopBtn.classList.add('active');
            } else {
                scrollTopBtn.classList.remove('active');
            }
        }

        scrollTicking = false;
    }

    window.addEventListener('scroll', () => {
        if (!scrollTicking) {
            window.requestAnimationFrame(handleScrollUpdates);
            scrollTicking = true;
        }
    }, { passive: true });

    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }

    /* ==========================================================================
       3. SHARED COMPONENTS LOGIC
       ========================================================================== */
    
    // 🎡 Hero Slider (Touch, Swipe, Mouse Drag, Keyboard & Responsive)
    const heroSlider = document.getElementById('home-slider') || document.querySelector('.hero-slider-section .slider-container');
    if (heroSlider) {
        const wrapper = heroSlider.querySelector('.slider-wrapper');
        const slides = heroSlider.querySelectorAll('.slide');
        const prevBtn = heroSlider.querySelector('.slider-prev');
        const nextBtn = heroSlider.querySelector('.slider-next');
        const dotsContainer = heroSlider.querySelector('.slider-dots');
        const progressBar = heroSlider.querySelector('.slider-progress-bar');
        
        const slideCount = slides.length;
        
        if (wrapper && slideCount > 0) {
            let currentIndex = 0;
            let slideInterval = null;
            const INTERVAL_TIME = 5000;
            let isPaused = false;
            let progressStartTime = 0;
            let progressReqId = null;

            // Otomatis menyesuaikan tinggi slider sesuai ukuran banner aktual (tanpa memicu CLS)
            let currentBannerRatio = heroSlider.style.getPropertyValue('--slider-ratio').trim();
            function autoFitBannerRatio() {
                const firstImg = slides[0]?.querySelector('img');
                if (!firstImg) return;

                const applySize = (imgEl) => {
                    const w = imgEl.naturalWidth;
                    const h = imgEl.naturalHeight;
                    if (w && h && w > 0 && h > 0) {
                        const ratioStr = `${w} / ${h}`;
                        if (ratioStr !== currentBannerRatio) {
                            currentBannerRatio = ratioStr;
                            heroSlider.style.setProperty('--slider-ratio', ratioStr);
                            heroSlider.style.aspectRatio = ratioStr;
                            slides.forEach(s => {
                                s.style.setProperty('--slider-ratio', ratioStr);
                                s.style.aspectRatio = ratioStr;
                            });
                        }
                    }
                };

                if (firstImg.complete && firstImg.naturalWidth) {
                    applySize(firstImg);
                } else {
                    firstImg.addEventListener('load', () => applySize(firstImg), { once: true });
                }
            }
            autoFitBannerRatio();

            // Jika hanya 1 slide atau kurang, sembunyikan navigasi
            if (slideCount <= 1) {
                if (prevBtn) prevBtn.style.display = 'none';
                if (nextBtn) nextBtn.style.display = 'none';
                if (dotsContainer) dotsContainer.style.display = 'none';
                const progressWrap = heroSlider.querySelector('.slider-progress');
                if (progressWrap) progressWrap.style.display = 'none';
                wrapper.style.cursor = 'default';
            } else {
                // Buat dot navigasi
                if (dotsContainer) {
                    dotsContainer.innerHTML = '';
                    slides.forEach((_, i) => {
                        const dot = document.createElement('button');
                        dot.type = 'button';
                        dot.classList.add('dot');
                        dot.setAttribute('role', 'tab');
                        dot.setAttribute('aria-label', `Slide ${i + 1}`);
                        dot.setAttribute('aria-selected', i === 0 ? 'true' : 'false');
                        if (i === 0) dot.classList.add('active');
                        dot.addEventListener('click', (e) => {
                            e.preventDefault();
                            goToSlide(i);
                        });
                        dotsContainer.appendChild(dot);
                    });
                }

                const dots = dotsContainer ? dotsContainer.querySelectorAll('.dot') : [];

                function updateSlider(animate = true) {
                    if (animate) {
                        wrapper.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';
                    } else {
                        wrapper.style.transition = 'none';
                    }
                    wrapper.style.transform = `translate3d(-${currentIndex * 100}%, 0, 0)`;

                    dots.forEach((dot, i) => {
                        const isActive = (i === currentIndex);
                        dot.classList.toggle('active', isActive);
                        dot.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    });

                    startProgressBar();
                }

                function nextSlide() {
                    currentIndex = (currentIndex + 1) % slideCount;
                    updateSlider(true);
                }

                function prevSlide() {
                    currentIndex = (currentIndex - 1 + slideCount) % slideCount;
                    updateSlider(true);
                }

                function goToSlide(index) {
                    if (index === currentIndex) return;
                    currentIndex = index;
                    updateSlider(true);
                    resetInterval();
                }

                function startProgressBar() {
                    if (!progressBar) return;
                    cancelAnimationFrame(progressReqId);
                    progressStartTime = performance.now();
                    progressBar.style.width = '0%';

                    function animateProgress(now) {
                        if (isPaused) {
                            progressReqId = requestAnimationFrame(animateProgress);
                            return;
                        }
                        const elapsed = now - progressStartTime;
                        const progress = Math.min((elapsed / INTERVAL_TIME) * 100, 100);
                        progressBar.style.width = `${progress}%`;
                        if (elapsed < INTERVAL_TIME) {
                            progressReqId = requestAnimationFrame(animateProgress);
                        }
                    }
                    progressReqId = requestAnimationFrame(animateProgress);
                }

                function resetInterval() {
                    clearInterval(slideInterval);
                    if (!isPaused) {
                        startProgressBar();
                        slideInterval = setInterval(nextSlide, INTERVAL_TIME);
                    }
                }

                function pauseSlider() {
                    isPaused = true;
                    clearInterval(slideInterval);
                }

                function resumeSlider() {
                    if (!isPaused) return;
                    isPaused = false;
                    resetInterval();
                }

                // Tombol Navigasi
                prevBtn?.addEventListener('click', (e) => {
                    e.preventDefault();
                    prevSlide();
                    resetInterval();
                });

                nextBtn?.addEventListener('click', (e) => {
                    e.preventDefault();
                    nextSlide();
                    resetInterval();
                });

                // Pause saat kursor berada di slider (desktop)
                heroSlider.addEventListener('mouseenter', pauseSlider);
                heroSlider.addEventListener('mouseleave', resumeSlider);

                // Pause jika tab browser diminimalkan/berpindah tab
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) {
                        pauseSlider();
                    } else {
                        resumeSlider();
                    }
                });

                // Navigasi Keyboard
                heroSlider.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowLeft') {
                        prevSlide();
                        resetInterval();
                    } else if (e.key === 'ArrowRight') {
                        nextSlide();
                        resetInterval();
                    }
                });

                // 👆 Touch Gestures (Mobile Swipe)
                let touchStartX = 0;
                let touchStartY = 0;
                let touchDeltaX = 0;
                let touchDeltaY = 0;
                let isSwiping = false;
                let isHorizontalSwipe = null;
                let touchStartTime = 0;

                heroSlider.addEventListener('touchstart', (e) => {
                    if (e.touches.length !== 1) return;
                    touchStartX = e.touches[0].clientX;
                    touchStartY = e.touches[0].clientY;
                    touchDeltaX = 0;
                    touchDeltaY = 0;
                    isSwiping = true;
                    isHorizontalSwipe = null;
                    touchStartTime = Date.now();
                    pauseSlider();
                    wrapper.style.transition = 'none';
                }, { passive: true });

                heroSlider.addEventListener('touchmove', (e) => {
                    if (!isSwiping || e.touches.length !== 1) return;
                    touchDeltaX = e.touches[0].clientX - touchStartX;
                    touchDeltaY = e.touches[0].clientY - touchStartY;

                    if (isHorizontalSwipe === null) {
                        if (Math.abs(touchDeltaX) > 7 || Math.abs(touchDeltaY) > 7) {
                            isHorizontalSwipe = Math.abs(touchDeltaX) >= Math.abs(touchDeltaY);
                        }
                    }

                    if (isHorizontalSwipe) {
                        if (e.cancelable) e.preventDefault();
                        let resistance = 1;
                        if ((currentIndex === 0 && touchDeltaX > 0) || (currentIndex === slideCount - 1 && touchDeltaX < 0)) {
                            resistance = 0.35;
                        }
                        const offset = touchDeltaX * resistance;
                        wrapper.style.transform = `translate3d(calc(-${currentIndex * 100}% + ${offset}px), 0, 0)`;
                    }
                }, { passive: false });

                const handleSwipeEnd = () => {
                    if (!isSwiping) return;
                    isSwiping = false;
                    wrapper.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';

                    if (isHorizontalSwipe) {
                        const elapsed = Date.now() - touchStartTime;
                        const velocity = Math.abs(touchDeltaX) / elapsed;

                        if (Math.abs(touchDeltaX) > 40 || velocity > 0.35) {
                            if (touchDeltaX < 0) {
                                nextSlide();
                            } else {
                                prevSlide();
                            }
                        } else {
                            updateSlider(true);
                        }
                    } else {
                        updateSlider(true);
                    }

                    isHorizontalSwipe = null;
                    resumeSlider();
                };

                heroSlider.addEventListener('touchend', handleSwipeEnd, { passive: true });
                heroSlider.addEventListener('touchcancel', handleSwipeEnd, { passive: true });

                // 🖱️ Mouse Drag (Desktop)
                let isMouseDown = false;
                let mouseStartX = 0;
                let mouseDeltaX = 0;
                let mouseStartTime = 0;
                let draggedFar = false;

                wrapper.addEventListener('mousedown', (e) => {
                    if (e.target.closest('.slider-btn') || e.target.closest('.slider-dots')) return;
                    isMouseDown = true;
                    mouseStartX = e.clientX;
                    mouseDeltaX = 0;
                    mouseStartTime = Date.now();
                    draggedFar = false;
                    pauseSlider();
                    wrapper.classList.add('is-dragging');
                    wrapper.style.transition = 'none';
                });

                window.addEventListener('mousemove', (e) => {
                    if (!isMouseDown) return;
                    mouseDeltaX = e.clientX - mouseStartX;
                    if (Math.abs(mouseDeltaX) > 6) {
                        draggedFar = true;
                    }
                    let resistance = 1;
                    if ((currentIndex === 0 && mouseDeltaX > 0) || (currentIndex === slideCount - 1 && mouseDeltaX < 0)) {
                        resistance = 0.35;
                    }
                    const offset = mouseDeltaX * resistance;
                    wrapper.style.transform = `translate3d(calc(-${currentIndex * 100}% + ${offset}px), 0, 0)`;
                });

                window.addEventListener('mouseup', () => {
                    if (!isMouseDown) return;
                    isMouseDown = false;
                    wrapper.classList.remove('is-dragging');
                    wrapper.style.transition = 'transform 0.45s cubic-bezier(0.25, 1, 0.5, 1)';

                    const elapsed = Date.now() - mouseStartTime;
                    const velocity = Math.abs(mouseDeltaX) / elapsed;

                    if (Math.abs(mouseDeltaX) > 50 || velocity > 0.4) {
                        if (mouseDeltaX < 0) {
                            nextSlide();
                        } else {
                            prevSlide();
                        }
                    } else {
                        updateSlider(true);
                    }
                    resumeSlider();
                });

                // Mencegah klik tautan terpicu saat menggeser banner dengan mouse
                wrapper.addEventListener('click', (e) => {
                    if (draggedFar) {
                        e.preventDefault();
                        e.stopPropagation();
                        draggedFar = false;
                    }
                }, true);

                // Inisialisasi awal
                updateSlider(false);
                resetInterval();
            }
        }
    }

    /* ==========================================================================
       4. MOBILE SPECIFIC LOGIC
       ========================================================================== */
    
    // 📱 Mobile Menu Drawer
    const menuToggle = document.getElementById('menu-toggle');
    const bottomMenuToggle = document.getElementById('bottom-menu-toggle');
    const menuDrawer = document.getElementById('mobile-menu-drawer');
    const menuOverlay = document.getElementById('mobile-menu-overlay');
    const menuClose = document.getElementById('mobile-menu-close');
    
    function closeMenu() {
        menuDrawer?.classList.remove('active');
        menuOverlay?.classList.remove('active');
        menuToggle?.classList.remove('active');
        bottomMenuToggle?.classList.remove('active');
        menuToggle?.setAttribute('aria-expanded', 'false');
        bottomMenuToggle?.setAttribute('aria-expanded', 'false');
        body.classList.remove('menu-open');
    }

    function toggleMenu(e) {
        if (e) e.preventDefault();
        if (menuDrawer?.classList.contains('active')) {
            closeMenu();
        } else {
            menuDrawer?.classList.add('active');
            menuOverlay?.classList.add('active');
            menuToggle?.classList.add('active');
            bottomMenuToggle?.classList.add('active');
            menuToggle?.setAttribute('aria-expanded', 'true');
            bottomMenuToggle?.setAttribute('aria-expanded', 'true');
            body.classList.add('menu-open');
        }
    }

    if (menuDrawer) {
        menuToggle?.addEventListener('click', toggleMenu);
        bottomMenuToggle?.addEventListener('click', toggleMenu);
        menuClose?.addEventListener('click', closeMenu);
        menuOverlay?.addEventListener('click', closeMenu);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && menuDrawer.classList.contains('active')) {
                closeMenu();
            }
        });

        // 📂 Mobile Submenu Accordion Toggle
        const subMenuToggles = menuDrawer.querySelectorAll('.menu-item-has-children > a');
        subMenuToggles.forEach((link) => {
            link.addEventListener('click', (e) => {
                const parent = link.parentElement;
                const subMenu = parent?.querySelector('.sub-menu');
                if (subMenu) {
                    e.preventDefault();
                    parent.classList.toggle('active');
                }
            });
        });

        // 👆 Swipe right to close menu drawer
        let touchStartX = 0;
        let touchStartY = 0;
        let touchDiffX = 0;
        let isHorizontalSwipe = false;

        menuDrawer.addEventListener('touchstart', (e) => {
            if (e.touches.length === 1) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                touchDiffX = 0;
                isHorizontalSwipe = false;
            }
        }, { passive: true });

        menuDrawer.addEventListener('touchmove', (e) => {
            if (e.touches.length === 1) {
                const currentX = e.touches[0].clientX;
                const currentY = e.touches[0].clientY;
                touchDiffX = currentX - touchStartX;
                const touchDiffY = Math.abs(currentY - touchStartY);

                // Detect horizontal swipe to right
                if (touchDiffX > 15 && touchDiffX > touchDiffY * 1.2) {
                    isHorizontalSwipe = true;
                }
            }
        }, { passive: true });

        menuDrawer.addEventListener('touchend', () => {
            if (isHorizontalSwipe && touchDiffX > 50) {
                closeMenu();
            }
            isHorizontalSwipe = false;
            touchDiffX = 0;
        }, { passive: true });

        // 🔗 Auto-close menu when clicking links that navigate or jump to page anchors
        const navLinks = menuDrawer.querySelectorAll('.mobile-nav-list a');
        navLinks.forEach((link) => {
            link.addEventListener('click', () => {
                const isParentToggle = link.parentElement?.classList.contains('menu-item-has-children') && (link.getAttribute('href') === '#' || link.getAttribute('href') === 'javascript:void(0)');
                if (isParentToggle) return;

                const href = link.getAttribute('href') || '';
                if (href.startsWith('#') || href.includes('#')) {
                    closeMenu();
                }
            });
        });
    }

    // 🏷️ Mobile Bottom Nav Kategori Smooth Scroll
    const bottomNavKategori = document.querySelector('.bottom-nav .nav-kategori');
    if (bottomNavKategori) {
        bottomNavKategori.addEventListener('click', (e) => {
            if (menuDrawer?.classList.contains('active')) {
                closeMenu();
            }
            const href = bottomNavKategori.getAttribute('href') || '';
            if (href.includes('#categories') && (window.location.pathname === '/' || window.location.pathname === '')) {
                const target = document.getElementById('categories');
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            }
        });
    }

    // ⚡ Helper untuk memecah Long Task (Optimasi INP Core Web Vitals)
    const scheduleIdleTask = (cb) => {
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(cb, { timeout: 1200 });
        } else {
            setTimeout(cb, 1);
        }
    };

    // 💬 Google Maps Testimonials Slider (Inisialisasi Non-Blocking untuk INP)
    scheduleIdleTask(() => {
        const testiWrapper = document.querySelector('.testimonials-wrapper');
        const testiSlides = document.querySelectorAll('.testimonial-slide');
        const testiDotsContainer = document.querySelector('.testimonial-dots');
        
        if (testiWrapper && testiSlides.length > 0) {
            let currentTesti = 0;
            let startX = 0;
            let isDragging = false;
            let lastTestiWidth = window.innerWidth;
            let testiResizeRaf = null;
            
            function getTestiPerView() {
                return window.innerWidth <= 680 ? 1 : 2;
            }

            function getTestiMaxIndex() {
                return Math.max(0, testiSlides.length - getTestiPerView());
            }

            function renderTestiDots() {
                if (!testiDotsContainer) return;
                testiDotsContainer.innerHTML = '';
                const maxIdx = getTestiMaxIndex();
                if (maxIdx <= 0) return;

                for (let i = 0; i <= maxIdx; i++) {
                    const dot = document.createElement('div');
                    dot.classList.add('testi-dot');
                    if (i === currentTesti) dot.classList.add('active');
                    dot.addEventListener('click', () => {
                        goToTesti(i);
                        resetTestiTimer();
                    });
                    testiDotsContainer.appendChild(dot);
                }
            }
            
            function goToTesti(index) {
                const maxIdx = getTestiMaxIndex();
                currentTesti = Math.max(0, Math.min(index, maxIdx));
                const stepPercent = 100 / getTestiPerView();
                testiWrapper.style.transform = `translate3d(-${currentTesti * stepPercent}%, 0, 0)`;
                if (testiDotsContainer) {
                    const dots = testiDotsContainer.querySelectorAll('.testi-dot');
                    dots.forEach((d, i) => d.classList.toggle('active', i === currentTesti));
                }
            }

            function nextTesti() {
                const maxIdx = getTestiMaxIndex();
                if (maxIdx <= 0) return;
                currentTesti = currentTesti >= maxIdx ? 0 : currentTesti + 1;
                goToTesti(currentTesti);
            }
            
            function prevTesti() {
                const maxIdx = getTestiMaxIndex();
                if (maxIdx <= 0) return;
                currentTesti = currentTesti <= 0 ? maxIdx : currentTesti - 1;
                goToTesti(currentTesti);
            }

            renderTestiDots();

            window.addEventListener('resize', () => {
                if (window.innerWidth === lastTestiWidth) return;
                lastTestiWidth = window.innerWidth;
                cancelAnimationFrame(testiResizeRaf);
                testiResizeRaf = requestAnimationFrame(() => {
                    renderTestiDots();
                    goToTesti(currentTesti);
                });
            }, { passive: true });

            const prevArrow = document.getElementById('testi-prev-btn');
            const nextArrow = document.getElementById('testi-next-btn');
            if (prevArrow) {
                prevArrow.addEventListener('click', () => {
                    prevTesti();
                    resetTestiTimer();
                });
            }
            if (nextArrow) {
                nextArrow.addEventListener('click', () => {
                    nextTesti();
                    resetTestiTimer();
                });
            }

            // Toggle "Baca lebih lanjut" pada kartu ulasan Google Maps
            testiWrapper.addEventListener('click', (e) => {
                const readMoreBtn = e.target.closest('.gmap-read-more');
                if (!readMoreBtn) return;
                const bodyWrap = readMoreBtn.closest('.gmap-review-body');
                const textEl = bodyWrap ? bodyWrap.querySelector('.gmap-review-text') : null;
                if (!textEl) return;

                const isExpanded = textEl.classList.toggle('is-expanded');
                const moreLabel = readMoreBtn.getAttribute('data-more') || 'Baca lebih lanjut';
                const lessLabel = readMoreBtn.getAttribute('data-less') || 'Sembunyikan';
                readMoreBtn.textContent = isExpanded ? lessLabel : moreLabel;
                pauseTestiTimer();
            });

            let testiTimer = null;
            function startTestiTimer() {
                if (getTestiMaxIndex() <= 0) return;
                clearInterval(testiTimer);
                testiTimer = setInterval(nextTesti, 4800);
            }

            function resetTestiTimer() {
                clearInterval(testiTimer);
                startTestiTimer();
            }

            function pauseTestiTimer() {
                clearInterval(testiTimer);
            }

            // Start autoplay for testimonials
            startTestiTimer();

            // Pause testimonials slider on hover
            const testiContainer = document.querySelector('.testimonials-slider-container') || testiWrapper;
            if (testiContainer) {
                testiContainer.addEventListener('mouseenter', pauseTestiTimer);
                testiContainer.addEventListener('mouseleave', startTestiTimer);
            }

            testiWrapper.addEventListener('touchstart', (e) => {
                startX = e.touches[0].clientX;
                isDragging = true;
                pauseTestiTimer();
            }, { passive: true });

            testiWrapper.addEventListener('touchend', (e) => {
                if (!isDragging) return;
                const endX = e.changedTouches[0].clientX;
                const diff = startX - endX;
                if (Math.abs(diff) > 50) {
                    if (diff > 0) nextTesti();
                    else prevTesti();
                }
                isDragging = false;
                resetTestiTimer();
            }, { passive: true });
        }
    });

    // 📰 Article Slider, Related Slider, Logo Marquee & FAQ (Inisialisasi Idle untuk INP)
    scheduleIdleTask(() => {
        const articleSlider = document.querySelector('.articles-slider-container');
        if (articleSlider) {
            const track = articleSlider.querySelector('.article-track');
            const slides = articleSlider.querySelectorAll('.article-slide');
            const prevBtn = articleSlider.querySelector('#article-prev');
            const nextBtn = articleSlider.querySelector('#article-next');
            const dotsContainer = articleSlider.querySelector('.article-slider-dots');
            
            if (track && slides.length > 0) {
                let currentIndex = 0;
                let slideInterval;
                let lastArtWidth = window.innerWidth;
                let artResizeRaf = null;
                
                // Calculate how many slides visible
                function getVisibleSlides() {
                    if (window.innerWidth <= 768) return 2; // Mobile
                    return 4; // Desktop
                }
                
                function updateSlider() {
                    const slideWidth = 100 / getVisibleSlides();
                    track.style.transform = `translate3d(-${currentIndex * slideWidth}%, 0, 0)`;
                    
                    const dots = dotsContainer?.querySelectorAll('.article-dot');
                    dots?.forEach((dot, i) => dot.classList.toggle('active', i === currentIndex));
                }
                
                function getMaxIndex() {
                    return Math.max(0, slides.length - getVisibleSlides());
                }

                // Create dots
                function initDots() {
                    if (dotsContainer) {
                        dotsContainer.innerHTML = '';
                        const maxDots = getMaxIndex() + 1;
                        if (maxDots <= 1) return; // No dots if not enough items
                        
                        for (let i = 0; i < maxDots; i++) {
                            const dot = document.createElement('div');
                            dot.classList.add('article-dot');
                            if (i === currentIndex) dot.classList.add('active');
                            dot.addEventListener('click', () => {
                                currentIndex = i;
                                updateSlider();
                                resetInterval();
                            });
                            dotsContainer.appendChild(dot);
                        }
                    }
                }
                initDots();
                
                function nextSlide() {
                    const maxIndex = getMaxIndex();
                    if (maxIndex <= 0) return;
                    currentIndex = currentIndex >= maxIndex ? 0 : currentIndex + 1;
                    updateSlider();
                }
                
                function prevSlide() {
                    const maxIndex = getMaxIndex();
                    if (maxIndex <= 0) return;
                    currentIndex = currentIndex <= 0 ? maxIndex : currentIndex - 1;
                    updateSlider();
                }
                
                function resetInterval() {
                    clearInterval(slideInterval);
                    slideInterval = setInterval(nextSlide, 5000);
                }
                
                prevBtn?.addEventListener('click', () => { prevSlide(); resetInterval(); });
                nextBtn?.addEventListener('click', () => { nextSlide(); resetInterval(); });
                
                // Handle window resize (hanya ketika lebar viewport berubah)
                window.addEventListener('resize', () => {
                    if (window.innerWidth === lastArtWidth) return;
                    lastArtWidth = window.innerWidth;
                    cancelAnimationFrame(artResizeRaf);
                    artResizeRaf = requestAnimationFrame(() => {
                        const maxIndex = getMaxIndex();
                        if (currentIndex > maxIndex) currentIndex = maxIndex;
                        initDots();
                        updateSlider();
                    });
                }, { passive: true });
                
                // Touch support
                let startX = 0;
                let isDragging = false;
                
                track.addEventListener('touchstart', (e) => {
                    startX = e.touches[0].clientX;
                    isDragging = true;
                    clearInterval(slideInterval);
                }, { passive: true });
                
                track.addEventListener('touchend', (e) => {
                    if (!isDragging) return;
                    const diff = startX - e.changedTouches[0].clientX;
                    if (Math.abs(diff) > 50) {
                        if (diff > 0) nextSlide();
                        else prevSlide();
                    }
                    isDragging = false;
                    resetInterval();
                }, { passive: true });

                // Pause on hover for articles slider
                articleSlider.addEventListener('mouseenter', () => clearInterval(slideInterval));
                articleSlider.addEventListener('mouseleave', resetInterval);
                
                // Start autoplay for articles slider
                resetInterval();
            }
        }

        // 📱 Mobile Slider for Related Articles (single.php)
        const relatedSlider = document.getElementById('related-articles-slider');
        const relatedDotsContainer = document.getElementById('related-slider-dots');

        if (relatedSlider && relatedDotsContainer) {
            const items = relatedSlider.querySelectorAll('.related-article-item');
            if (items.length > 1) {
                // Build pagination dots
                items.forEach((item, index) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'related-slider-dot' + (index === 0 ? ' active' : '');
                    dot.setAttribute('aria-label', `Artikel ke-${index + 1}`);
                    dot.addEventListener('click', () => {
                        item.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                    });
                    relatedDotsContainer.appendChild(dot);
                });

                // Update active dot on scroll
                let scrollRaf;
                relatedSlider.addEventListener('scroll', () => {
                    cancelAnimationFrame(scrollRaf);
                    scrollRaf = requestAnimationFrame(() => {
                        const sliderCenter = relatedSlider.scrollLeft + (relatedSlider.offsetWidth / 2);
                        let closestIndex = 0;
                        let closestDistance = Infinity;

                        items.forEach((item, index) => {
                            const itemCenter = item.offsetLeft + (item.offsetWidth / 2);
                            const distance = Math.abs(sliderCenter - itemCenter);
                            if (distance < closestDistance) {
                                closestDistance = distance;
                                closestIndex = index;
                            }
                        });

                        const dots = relatedDotsContainer.querySelectorAll('.related-slider-dot');
                        dots.forEach((dot, idx) => {
                            dot.classList.toggle('active', idx === closestIndex);
                        });
                    });
                }, { passive: true });

                // Mouse drag support for testing desktop/mobile view
                let isDown = false;
                let startX, scrollLeft;
                relatedSlider.addEventListener('mousedown', (e) => {
                    if (window.innerWidth > 768) return;
                    isDown = true;
                    startX = e.pageX - relatedSlider.offsetLeft;
                    scrollLeft = relatedSlider.scrollLeft;
                });
                window.addEventListener('mouseup', () => { isDown = false; });
                relatedSlider.addEventListener('mouseleave', () => { isDown = false; });
                relatedSlider.addEventListener('mousemove', (e) => {
                    if (!isDown) return;
                    e.preventDefault();
                    const x = e.pageX - relatedSlider.offsetLeft;
                    const walk = (x - startX) * 1.5;
                    relatedSlider.scrollLeft = scrollLeft - walk;
                });
            }
        }

        // 🏎️ Logo Marquee Pause on Hover
        const logoTrack = document.querySelector('.logo-track');
        if (logoTrack) {
            logoTrack.addEventListener('mouseenter', () => logoTrack.style.animationPlayState = 'paused');
            logoTrack.addEventListener('mouseleave', () => logoTrack.style.animationPlayState = 'running');
        }

        // 🙋 FAQ Accordion
        const faqItems = document.querySelectorAll('.faq-item');
        faqItems.forEach(item => {
            const question = item.querySelector('.faq-question');
            if (!question) return;
            question.addEventListener('click', () => {
                const isActive = item.classList.contains('active');
                
                // Close other items
                faqItems.forEach(otherItem => {
                    otherItem.classList.remove('active');
                });
                
                // Toggle current item
                if (!isActive) {
                    item.classList.add('active');
                }
            });
        });
    });

    /* ==========================================================================
       5. PWA & UTILITIES
       ========================================================================== */
    
    if ('serviceWorker' in navigator && typeof tokokuSearch !== 'undefined') {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(tokokuSearch.themeUrl + '/sw.js')
                .then(reg => console.log('TokoKu SW registered'))
                .catch(err => console.log('SW registration failed:', err));
        });
    }

    function updateThemeColor() {
        const meta = document.querySelector('meta[name="theme-color"]');
        if (meta) {
            const isDark = body.classList.contains('theme-dark') || html.classList.contains('theme-dark');
            meta.setAttribute('content', isDark ? '#0b0f1a' : '#ffffff');
        }
    }
    updateThemeColor();

    // 🔗 Modern Universal Social Share, Web Share API & Copy Link with Toast
    let toastTimer = null;
    function showToast(message) {
        let toast = document.getElementById('tokoku-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'tokoku-toast';
            toast.className = 'tokoku-toast';
            toast.setAttribute('role', 'alert');
            toast.setAttribute('aria-live', 'assertive');
            toast.innerHTML = '<svg class="fa-icon fa-icon--check toast-check-icon" width="20" height="20" viewBox="0 0 448 512" fill="currentColor" style="color: #22c55e;"><path d="M438.6 105.4c12.5 12.5 12.5 32.8 0 45.3l-256 256c-12.5 12.5-32.8 12.5-45.3 0l-128-128c-12.5-12.5-12.5-32.8 0-45.3s32.8-12.5 45.3 0L160 338.7 393.4 105.4c12.5-12.5 32.8-12.5 45.3 0z"/></svg><span id="tokoku-toast-text">Tautan berhasil disalin!</span>';
            document.body.appendChild(toast);
        }
        const textEl = document.getElementById('tokoku-toast-text') || toast.querySelector('span');
        if (textEl && message) textEl.textContent = message;
        
        toast.classList.add('show', 'active');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('show', 'active');
        }, 2600);
    }

    function handleCopyLinkSuccess(copyBtn) {
        if (!copyBtn || copyBtn.classList.contains('copied')) return;
        showToast('Tautan berhasil disalin!');
        copyBtn.classList.add('copied');
        const defaultIcon = copyBtn.querySelector('.default-icon');
        const successIcon = copyBtn.querySelector('.success-icon');
        const copyTextEl = copyBtn.querySelector('.copy-btn-text');
        const oldText = copyTextEl ? copyTextEl.textContent : '';

        if (defaultIcon && successIcon) {
            defaultIcon.style.display = 'none';
            successIcon.style.display = 'inline-flex';
        }
        if (copyTextEl) {
            copyTextEl.textContent = 'Tersalin!';
        }
        const oldTitle = copyBtn.getAttribute('title') || 'Salin Tautan';
        copyBtn.setAttribute('title', 'Tersalin!');
        copyBtn.setAttribute('aria-label', 'Tersalin!');

        setTimeout(() => {
            copyBtn.classList.remove('copied');
            if (defaultIcon && successIcon) {
                defaultIcon.style.display = 'inline-flex';
                successIcon.style.display = 'none';
            }
            if (copyTextEl) {
                copyTextEl.textContent = oldText || 'Salin';
            }
            copyBtn.setAttribute('title', oldTitle);
            copyBtn.setAttribute('aria-label', oldTitle);
        }, 2000);
    }

    function fallbackCopyText(text, copyBtn) {
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-9999px';
        textArea.style.top = '0';
        textArea.setAttribute('readonly', '');
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        try {
            const successful = document.execCommand('copy');
            if (successful) {
                handleCopyLinkSuccess(copyBtn);
            } else {
                showToast('Gagal menyalin tautan');
            }
        } catch (err) {
            showToast('Gagal menyalin tautan');
        }
        document.body.removeChild(textArea);
    }

    // 📋 Handler Klik Salin Tautan
    document.addEventListener('click', (e) => {
        const copyBtn = e.target.closest('.copy-link-btn');
        if (!copyBtn) return;
        e.preventDefault();
        
        const urlToCopy = copyBtn.getAttribute('data-url') || window.location.href;
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(urlToCopy).then(() => {
                handleCopyLinkSuccess(copyBtn);
            }).catch(() => {
                fallbackCopyText(urlToCopy, copyBtn);
            });
        } else {
            fallbackCopyText(urlToCopy, copyBtn);
        }
    });

    // 📲 Web Share API (Smartphone & Browser Modern)
    function initNativeShare() {
        const nativeShareBtns = document.querySelectorAll('.native-share-btn:not(.share-modal-trigger-btn)');
        if (nativeShareBtns.length > 0) {
            if (navigator.share) {
                nativeShareBtns.forEach(btn => {
                    btn.style.display = 'inline-flex';
                });
            } else {
                nativeShareBtns.forEach(btn => {
                    btn.style.display = 'none';
                });
            }
        }
    }
    initNativeShare();

    document.addEventListener('click', (e) => {
        const nativeBtn = e.target.closest('.native-share-btn');
        if (!nativeBtn || nativeBtn.classList.contains('share-modal-trigger-btn')) return;
        e.preventDefault();

        const shareData = {
            title: nativeBtn.getAttribute('data-title') || document.title,
            text: nativeBtn.getAttribute('data-text') || '',
            url: nativeBtn.getAttribute('data-url') || window.location.href
        };

        if (navigator.share) {
            navigator.share(shareData).catch((err) => {
                if (err.name !== 'AbortError') {
                    console.log('Share error:', err);
                }
            });
        } else {
            const urlToCopy = shareData.url;
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(urlToCopy).then(() => {
                    handleCopyLinkSuccess(nativeBtn);
                }).catch(() => {
                    fallbackCopyText(urlToCopy, nativeBtn);
                });
            } else {
                fallbackCopyText(urlToCopy, nativeBtn);
            }
        }
    });

    // 🪟 Popup Window Desktop untuk Berbagi ke Media Sosial (FB, X, Telegram, Pinterest, LinkedIn)
    document.addEventListener('click', (e) => {
        const shareLink = e.target.closest('.share-icons a.share-icon, .share-channels-grid a.channel-card');
        if (!shareLink) return;

        const href = shareLink.getAttribute('href');
        if (!href || href.startsWith('mailto:') || href.startsWith('javascript:') || href === '#') return;

        const popupClasses = ['fb', 'tw', 'tg', 'pin', 'in', 'channel-fb', 'channel-tw', 'channel-tg', 'channel-pin', 'channel-in'];
        const isPopupLink = popupClasses.some(cls => shareLink.classList.contains(cls));

        if (isPopupLink && window.innerWidth >= 768) {
            e.preventDefault();
            const width = 620;
            const height = 560;
            const left = Math.max(0, Math.round((window.innerWidth - width) / 2 + window.screenX));
            const top = Math.max(0, Math.round((window.innerHeight - height) / 2 + window.screenY));
            const popupWindow = window.open(
                href,
                'tokoku_share',
                `width=${width},height=${height},left=${left},top=${top},toolbar=0,menubar=0,location=0,status=0,scrollbars=yes,resizable=yes`
            );
            if (popupWindow) {
                popupWindow.focus();
            } else {
                window.open(href, '_blank', 'noopener,noreferrer');
            }
        }
    });

    // =========================================================================
    // 🪟 Interactive Universal Share Modal Controller (#tokoku-share-modal)
    // =========================================================================
    const shareModal = document.getElementById('tokoku-share-modal');
    const shareModalBackdrop = document.getElementById('share-modal-backdrop');
    const shareModalCloseBtn = document.getElementById('share-modal-close');
    const shareModalUrlInput = document.getElementById('share-modal-url-input');
    const shareModalCopyBtn = document.getElementById('share-modal-copy-btn');
    const btnToggleQrCode = document.getElementById('btn-toggle-qrcode');
    const shareQrCodeBox = document.getElementById('share-qrcode-box');
    const shareQrCodeImg = document.getElementById('share-qrcode-img');
    const modalDialog = shareModal ? shareModal.querySelector('.share-modal-dialog') : null;

    function openShareModal(shareData) {
        if (!shareModal) return;

        const title = shareData.title || document.title;
        const url   = shareData.url || window.location.href;
        const image = shareData.image || '';
        let badge   = shareData.badge || '';
        const desc  = shareData.desc || '';

        // Hilangkan tampilan harga jika mengandung format mata uang atau nilai harga
        if (badge && (/(?:rp|idr|\$|€|¥)/i.test(badge) || /^\s*[\d.,]+\s*$/.test(badge))) {
            badge = '';
        }

        // 1. Tampilkan Gambar, Teks Judul & Badge di Preview Card
        const titleEl = document.getElementById('share-preview-title');
        const imgEl   = document.getElementById('share-preview-img');
        const imgWrap = document.getElementById('share-preview-img-wrap');
        const badgeEl = document.getElementById('share-preview-badge');
        const descEl  = document.getElementById('share-preview-desc');

        if (titleEl) titleEl.textContent = title;
        if (imgEl && imgWrap) {
            if (image) {
                imgEl.src = image;
                imgEl.alt = title;
                imgWrap.style.display = 'block';
            } else {
                imgWrap.style.display = 'none';
            }
        }
        if (badgeEl) {
            if (badge) {
                badgeEl.textContent = badge;
                badgeEl.style.display = 'inline-block';
            } else {
                badgeEl.style.display = 'none';
            }
        }
        if (descEl) {
            if (desc) {
                descEl.textContent = desc;
                descEl.style.display = '-webkit-box';
            } else {
                descEl.style.display = 'none';
            }
        }

        // 2. Tampilkan Tautan Lengkap di Kotak Input
        if (shareModalUrlInput) {
            shareModalUrlInput.value = url;
        }

        // 3. Reset Status Tombol Salin
        if (shareModalCopyBtn) {
            shareModalCopyBtn.classList.remove('copied');
            const defText = shareModalCopyBtn.querySelector('.copy-modal-default');
            const succText = shareModalCopyBtn.querySelector('.copy-modal-success');
            if (defText) defText.style.display = 'inline-flex';
            if (succText) succText.style.display = 'none';
        }

        // 4. Generate QR Code Instan
        if (shareQrCodeImg) {
            shareQrCodeImg.src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(url);
        }
        if (shareQrCodeBox) {
            shareQrCodeBox.style.display = 'none';
        }
        if (btnToggleQrCode) {
            btnToggleQrCode.setAttribute('aria-expanded', 'false');
            const toggleText = document.getElementById('btn-toggle-qrcode-text');
            if (toggleText) toggleText.textContent = 'Tampilkan QR Code untuk Scan di HP';
        }

        // 5. Update Channel Tautan Berbagi
        const encUrl   = encodeURIComponent(url);
        const encTitle = encodeURIComponent(title);
        const encImg   = encodeURIComponent(image);

        // Pesan WhatsApp Berformat (Judul dan Tautan - Tanpa Harga)
        let waMsg = '*' + title + '*';
        waMsg += '\n\nLihat selengkapnya di TokoKu:\n' + url;
        const encWaMsg = encodeURIComponent(waMsg);

        const waLink   = document.getElementById('share-modal-wa');
        const fbLink   = document.getElementById('share-modal-fb');
        const twLink   = document.getElementById('share-modal-tw');
        const tgLink   = document.getElementById('share-modal-tg');
        const pinLink  = document.getElementById('share-modal-pin');
        const inLink   = document.getElementById('share-modal-in');
        const mailLink = document.getElementById('share-modal-mail');

        if (waLink) waLink.href = 'https://api.whatsapp.com/send?text=' + encWaMsg;
        if (fbLink) fbLink.href = 'https://www.facebook.com/sharer/sharer.php?u=' + encUrl;
        if (twLink) twLink.href = 'https://twitter.com/intent/tweet?url=' + encUrl + '&text=' + encTitle;
        if (tgLink) tgLink.href = 'https://t.me/share/url?url=' + encUrl + '&text=' + encTitle;
        if (pinLink) pinLink.href = 'https://pinterest.com/pin/create/button/?url=' + encUrl + (image ? '&media=' + encImg : '') + '&description=' + encTitle;
        if (inLink) inLink.href = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encUrl;
        if (mailLink) mailLink.href = 'mailto:?subject=' + encTitle + '&body=' + encodeURIComponent('Halo,\n\nSaya ingin membagikan tautan ini: ' + title + '\n\nBuka di:\n' + url);

        shareModal.setAttribute('data-current-title', title);
        shareModal.setAttribute('data-current-url', url);
        shareModal.setAttribute('data-current-image', image);
        shareModal.setAttribute('data-current-desc', desc);

        // Update Direct Image Actions
        const dlBtn = document.getElementById('btn-download-img-direct');
        const imgActionsWrap = document.getElementById('share-preview-image-actions');
        if (dlBtn && imgActionsWrap) {
            if (image) {
                dlBtn.href = image;
                dlBtn.setAttribute('download', (title.toLowerCase().replace(/[^a-z0-9]+/g, '-') || 'produk') + '.jpg');
                imgActionsWrap.style.display = 'flex';
            } else {
                imgActionsWrap.style.display = 'none';
            }
        }

        // 6. Buka Modal dengan Animasi
        if (modalDialog) {
            modalDialog.style.transform = '';
            modalDialog.style.transition = '';
        }
        shareModal.style.display = 'flex';
        requestAnimationFrame(() => {
            shareModal.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
    }

    function closeShareModal() {
        if (!shareModal) return;
        shareModal.classList.remove('active');
        document.body.style.overflow = '';
        if (modalDialog) {
            modalDialog.style.transform = '';
            modalDialog.style.transition = '';
        }
        setTimeout(() => {
            if (!shareModal.classList.contains('active')) {
                shareModal.style.display = 'none';
            }
        }, 300);
    }

    if (shareModalCloseBtn) {
        shareModalCloseBtn.addEventListener('click', closeShareModal);
    }
    if (shareModalBackdrop) {
        shareModalBackdrop.addEventListener('click', closeShareModal);
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && shareModal && shareModal.classList.contains('active')) {
            closeShareModal();
        }
    });

    // 📱 Mobile Bottom Sheet Swipe Down to Dismiss
    let sheetTouchStartY = 0;
    let sheetTouchCurrentY = 0;

    if (modalDialog) {
        modalDialog.addEventListener('touchstart', (e) => {
            const isHandle = e.target.closest && e.target.closest('.share-sheet-handle');
            if (window.innerWidth <= 768 && (isHandle || modalDialog.scrollTop <= 2)) {
                sheetTouchStartY = e.touches[0].clientY;
                sheetTouchCurrentY = sheetTouchStartY;
            } else {
                sheetTouchStartY = 0;
                sheetTouchCurrentY = 0;
            }
        }, { passive: true });

        modalDialog.addEventListener('touchmove', (e) => {
            if (!sheetTouchStartY) return;
            sheetTouchCurrentY = e.touches[0].clientY;
            const diff = sheetTouchCurrentY - sheetTouchStartY;
            if (diff > 0 && (modalDialog.scrollTop <= 2 || (e.target.closest && e.target.closest('.share-sheet-handle')))) {
                modalDialog.style.transform = `translateY(${diff}px)`;
                modalDialog.style.transition = 'none';
            }
        }, { passive: true });

        modalDialog.addEventListener('touchend', () => {
            if (!sheetTouchStartY) return;
            const diff = sheetTouchCurrentY - sheetTouchStartY;
            modalDialog.style.transition = '';
            modalDialog.style.transform = '';
            if (diff > 80) {
                closeShareModal();
            }
            sheetTouchStartY = 0;
            sheetTouchCurrentY = 0;
        }, { passive: true });
    }

    if (shareModalCopyBtn && shareModalUrlInput) {
        shareModalCopyBtn.addEventListener('click', () => {
            if (shareModalCopyBtn.classList.contains('copied')) return;
            const url = shareModalUrlInput.value || window.location.href;
            const defText = shareModalCopyBtn.querySelector('.copy-modal-default');
            const succText = shareModalCopyBtn.querySelector('.copy-modal-success');

            const onCopySuccess = () => {
                showToast('Tautan berhasil disalin!');
                shareModalCopyBtn.classList.add('copied');
                if (defText) defText.style.display = 'none';
                if (succText) succText.style.display = 'inline-flex';
                setTimeout(() => {
                    shareModalCopyBtn.classList.remove('copied');
                    if (defText) defText.style.display = 'inline-flex';
                    if (succText) succText.style.display = 'none';
                }, 2000);
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(onCopySuccess).catch(() => {
                    fallbackCopyText(url, shareModalCopyBtn);
                });
            } else {
                fallbackCopyText(url, shareModalCopyBtn);
            }
        });
    }

    if (btnToggleQrCode && shareQrCodeBox) {
        btnToggleQrCode.addEventListener('click', () => {
            const isHidden = shareQrCodeBox.style.display === 'none';
            shareQrCodeBox.style.display = isHidden ? 'block' : 'none';
            btnToggleQrCode.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            const toggleText = document.getElementById('btn-toggle-qrcode-text');
            if (toggleText) {
                toggleText.textContent = isHidden ? 'Sembunyikan QR Code' : 'Tampilkan QR Code untuk Scan di HP';
            }
        });
    }

    // Bagikan file gambar produk langsung (via Web Share API file share)
    const btnShareImgDirect = document.getElementById('btn-share-img-direct');
    if (btnShareImgDirect && shareModal) {
        btnShareImgDirect.addEventListener('click', async () => {
            const currentImg = shareModal.getAttribute('data-current-image');
            const currentTitle = shareModal.getAttribute('data-current-title') || document.title;
            const currentUrl = shareModal.getAttribute('data-current-url') || window.location.href;

            if (!currentImg) {
                showToast('Gambar produk tidak tersedia');
                return;
            }

            if (navigator.canShare && window.isSecureContext) {
                try {
                    const res = await fetch(currentImg);
                    const blob = await res.blob();
                    const file = new File([blob], 'produk.jpg', { type: blob.type || 'image/jpeg' });

                    if (navigator.canShare({ files: [file] })) {
                        await navigator.share({
                            files: [file],
                            title: currentTitle,
                            text: currentTitle + ' - ' + currentUrl
                        });
                        return;
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        console.log('Direct image share fallback:', err);
                    } else {
                        return;
                    }
                }
            }

            // Fallback: buka gambar di tab baru
            window.open(currentImg, '_blank');
            showToast('Membuka foto produk...');
        });
    }

    const shareModalNativeBtn = document.getElementById('share-modal-native');
    if (shareModalNativeBtn && shareModal) {
        shareModalNativeBtn.addEventListener('click', () => {
            const title = shareModal.getAttribute('data-current-title') || document.title;
            const url   = shareModal.getAttribute('data-current-url') || window.location.href;
            const text  = shareModal.getAttribute('data-current-desc') || '';

            if (navigator.share) {
                navigator.share({ title, text, url }).catch(err => {
                    if (err.name !== 'AbortError') console.log('Share error:', err);
                });
            } else if (shareModalCopyBtn) {
                shareModalCopyBtn.click();
            }
        });
    }

    // Trigger Klik untuk Membuka Share Modal dari Elemen Halaman
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('.share-modal-trigger-btn');
        if (!trigger) return;
        e.preventDefault();

        const container = trigger.closest('[data-share-title]') || document.querySelector('[data-share-title]');
        const shareData = {
            title: container ? container.getAttribute('data-share-title') : document.title,
            url: container ? container.getAttribute('data-share-url') : window.location.href,
            image: container ? container.getAttribute('data-share-image') : '',
            badge: container ? container.getAttribute('data-share-badge') : '',
            desc: container ? container.getAttribute('data-share-desc') : ''
        };

        openShareModal(shareData);
    });

    // 📱 Sticky Mobile Order Bar for Single Product
    const stickyBar = document.getElementById('product-sticky-bar');
    if (stickyBar) {
        const triggerElement = document.querySelector('.single-product .main-image') || document.querySelector('.single-product .product-info');

        if (triggerElement && 'IntersectionObserver' in window) {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    // Tampilkan saat foto/header produk sudah dilewati ke atas
                    const isVisible = (!entry.isIntersecting && entry.boundingClientRect.top < 0);
                    stickyBar.classList.toggle('visible', isVisible);
                    stickyBar.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
                    document.body.classList.toggle('has-sticky-order-bar', isVisible);
                });
            }, { threshold: 0.1 });
            observer.observe(triggerElement);
        } else {
            // Fallback scroll listener untuk browser lama tanpa IntersectionObserver
            let barTicking = false;
            window.addEventListener('scroll', () => {
                if (!barTicking) {
                    window.requestAnimationFrame(() => {
                        if (window.innerWidth <= 768) {
                            const isVisible = (window.scrollY > 350);
                            stickyBar.classList.toggle('visible', isVisible);
                            stickyBar.setAttribute('aria-hidden', isVisible ? 'false' : 'true');
                            document.body.classList.toggle('has-sticky-order-bar', isVisible);
                        }
                        barTicking = false;
                    });
                    barTicking = true;
                }
            }, { passive: true });
        }
    }

    // 🛒 Product Card Full-Click Navigation
    // Memungkinkan klik di area mana pun pada kartu produk untuk langsung membuka halaman detail produk
    document.addEventListener('click', (e) => {
        const card = e.target.closest('.product-card');
        if (!card) return;
        
        // Jangan navigasi jika user mengklik tombol WhatsApp order, link tag/kategori, atau tombol lain
        if (e.target.closest('.btn-whatsapp-order') || e.target.closest('a') || e.target.closest('button')) {
            return;
        }

        const link = card.querySelector('.product-card__title a') || card.querySelector('.product-card__image-link');
        if (link && link.href) {
            window.location.href = link.href;
        }
    });

    // 🔄 Product Catalog AJAX Load More (Katalog Produk, Kategori & Tag)
    const loadMoreBtn = document.getElementById('btn-catalog-loadmore');
    const catalogGrid = document.getElementById('catalog-product-grid');
    if (loadMoreBtn && catalogGrid) {
        const ajaxUrl = (window.tokokuLoadMore && window.tokokuLoadMore.ajaxUrl)
            || (window.tokokuSearch && window.tokokuSearch.ajaxUrl)
            || '/wp-admin/admin-ajax.php';
        const actionName = (window.tokokuLoadMore && window.tokokuLoadMore.action) || 'tokoku_load_more_products';
        const shownEl = document.getElementById('catalog-shown-count');
        const progressEl = document.getElementById('catalog-progress-bar');
        const remainingEl = document.getElementById('catalog-remaining-badge');
        const statusEl = document.getElementById('catalog-loadmore-status');
        const labelEl = loadMoreBtn.querySelector('.catalog-loadmore-label');
        let isLoadingMore = false;

        loadMoreBtn.addEventListener('click', async () => {
            if (isLoadingMore) return;

            const currentPage = parseInt(loadMoreBtn.dataset.page || '1', 10);
            const maxPages = parseInt(loadMoreBtn.dataset.maxPages || '1', 10);
            const nextPage = currentPage + 1;

            if (nextPage > maxPages) return;

            isLoadingMore = true;
            loadMoreBtn.disabled = true;
            loadMoreBtn.classList.add('is-loading');
            if (labelEl) labelEl.textContent = 'Memuat produk...';
            if (statusEl) {
                statusEl.textContent = '';
                statusEl.classList.remove('is-error', 'is-done');
            }

            try {
                const formData = new FormData();
                formData.append('action', actionName);
                formData.append('page', String(nextPage));
                formData.append('per_page', loadMoreBtn.dataset.perPage || '60');
                formData.append('taxonomy', loadMoreBtn.dataset.taxonomy || '');
                formData.append('term_id', loadMoreBtn.dataset.termId || '0');
                formData.append('orderby', loadMoreBtn.dataset.orderby || 'terbaru');

                const response = await fetch(ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const result = await response.json();
                if (!result || !result.success || !result.data) {
                    throw new Error('Invalid response');
                }

                const data = result.data;
                if (data.html) {
                    const tpl = document.createElement('template');
                    tpl.innerHTML = data.html.trim();
                    const fragment = document.createDocumentFragment();
                    let idx = 0;

                    Array.from(tpl.content.children).forEach((card) => {
                        card.classList.add('catalog-card-enter');
                        card.style.animationDelay = Math.min(idx * 24, 240) + 'ms';
                        fragment.appendChild(card);
                        idx++;
                    });

                    catalogGrid.appendChild(fragment);
                }

                const total = parseInt(data.total || loadMoreBtn.dataset.total || '0', 10);
                const prevShown = parseInt(loadMoreBtn.dataset.shown || '0', 10);
                const newShown = Math.min(total || (prevShown + (data.loaded || 0)), prevShown + (data.loaded || 0));
                const remaining = Math.max(0, total - newShown);
                const pct = total > 0 ? Math.min(100, Math.round((newShown / total) * 100)) : 100;

                loadMoreBtn.dataset.page = String(data.page || nextPage);
                loadMoreBtn.dataset.maxPages = String(data.max_pages || maxPages);
                loadMoreBtn.dataset.shown = String(newShown);

                if (shownEl) shownEl.textContent = String(newShown);
                if (progressEl) progressEl.style.width = pct + '%';
                if (remainingEl) remainingEl.textContent = remaining > 0 ? '(+' + remaining + ')' : '';

                if (!data.has_more || remaining <= 0) {
                    loadMoreBtn.style.display = 'none';
                    if (statusEl) {
                        statusEl.textContent = 'Semua produk telah ditampilkan.';
                        statusEl.classList.add('is-done');
                    }
                } else {
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.classList.remove('is-loading');
                    if (labelEl) labelEl.textContent = 'Muat Lebih Banyak';
                }
            } catch (err) {
                loadMoreBtn.disabled = false;
                loadMoreBtn.classList.remove('is-loading');
                if (labelEl) labelEl.textContent = 'Muat Lebih Banyak';
                if (statusEl) {
                    statusEl.textContent = 'Gagal memuat produk. Silakan coba lagi.';
                    statusEl.classList.add('is-error');
                }
            } finally {
                isLoadingMore = false;
            }
        });
    }

    // ✨ Smooth Scroll-Reveal (Non-Blocking, GPU-Composited & Reduced-Motion Safe)
    scheduleIdleTask(() => {
        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReducedMotion || !('IntersectionObserver' in window)) return;

        const revealTargets = document.querySelectorAll(
            '.categories-section .section-header, .products-section .section-header, .logos-section, .gmap-reviews-section .section-header, .articles-section .section-header, .faq-section .section-header, .faq-item'
        );
        if (!revealTargets.length) return;

        const viewportH = window.innerHeight || document.documentElement.clientHeight;
        const revealObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });

        revealTargets.forEach(el => {
            const rect = el.getBoundingClientRect();
            if (rect.top > viewportH * 0.92) {
                el.classList.add('tokoku-reveal');
                revealObserver.observe(el);
            }
        });
    });

});
