/**
 * Company Dashboard Interactive Controls - SkillBridge
 */
document.addEventListener('DOMContentLoaded', function() {
    const notificationPopup = document.getElementById('notificationPopup');
    const notificationButton = document.querySelector('.notification-wrapper .notification');
    const dashboardSearch = document.getElementById('globalDashboardSearch');

    if (dashboardSearch) {
        dashboardSearch.placeholder = window.innerWidth <= 600
            ? 'Search...'
            : 'Search internships and candidates...';
    }

    if (notificationButton) {
        notificationButton.setAttribute('aria-expanded', 'false');
    }

    if (notificationPopup && notificationButton && window.MutationObserver) {
        const notificationObserver = new MutationObserver(function() {
            notificationButton.setAttribute(
                'aria-expanded',
                notificationPopup.classList.contains('show') ? 'true' : 'false'
            );
        });

        notificationObserver.observe(notificationPopup, {
            attributes: true,
            attributeFilter: ['class']
        });
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && notificationPopup) {
            notificationPopup.classList.remove('show');
            if (notificationButton) {
                notificationButton.focus();
            }
        }
    });

    // Recent Internships Slider Controls
    const prevBtn = document.querySelector('.slider-btn.prev');
    const nextBtn = document.querySelector('.slider-btn.next');
    const internshipsGrid = document.querySelector('.internships-grid');

    if (prevBtn && nextBtn && internshipsGrid) {
        const updateSliderButtons = function() {
            const maxScroll = internshipsGrid.scrollWidth - internshipsGrid.clientWidth;
            prevBtn.disabled = internshipsGrid.scrollLeft <= 1;
            nextBtn.disabled = maxScroll <= 1 || internshipsGrid.scrollLeft >= maxScroll - 1;
            prevBtn.setAttribute('aria-disabled', prevBtn.disabled ? 'true' : 'false');
            nextBtn.setAttribute('aria-disabled', nextBtn.disabled ? 'true' : 'false');
        };
        const scrollByCard = function(direction) {
            const card = internshipsGrid.querySelector('.internship-card-link');
            const gap = parseFloat(window.getComputedStyle(internshipsGrid).columnGap) || 0;
            internshipsGrid.scrollBy({
                left: direction * ((card ? card.getBoundingClientRect().width : internshipsGrid.clientWidth) + gap),
                behavior: 'smooth'
            });
        };

        prevBtn.addEventListener('click', function() { scrollByCard(-1); });
        nextBtn.addEventListener('click', function() { scrollByCard(1); });
        internshipsGrid.addEventListener('scroll', updateSliderButtons, { passive: true });
        window.addEventListener('resize', updateSliderButtons);
        window.requestAnimationFrame(updateSliderButtons);
    }
});
