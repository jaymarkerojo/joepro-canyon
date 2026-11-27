import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const confirmationDialog = document.querySelector('[data-confirm-dialog]');
    const approvedForms = new WeakSet();
    let pendingForm = null;

    document.querySelectorAll('[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (approvedForms.has(form)) {
                approvedForms.delete(form);
                return;
            }

            event.preventDefault();
            pendingForm = form;
            confirmationDialog.querySelector('[data-confirm-title]').textContent = form.dataset.confirmTitle || 'Confirm action';
            confirmationDialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm || 'Are you sure you want to continue?';
            confirmationDialog.querySelector('[data-confirm-accept]').textContent = form.dataset.confirmAction || 'Yes, continue';
            confirmationDialog.showModal();
        });
    });

    confirmationDialog?.querySelector('[data-confirm-cancel]').addEventListener('click', () => {
        pendingForm = null;
        confirmationDialog.close();
    });

    confirmationDialog?.querySelector('[data-confirm-accept]').addEventListener('click', () => {
        if (!pendingForm) return;

        const formToSubmit = pendingForm;
        pendingForm = null;
        approvedForms.add(formToSubmit);
        confirmationDialog.close();
        formToSubmit.requestSubmit();
    });

    confirmationDialog?.addEventListener('click', (event) => {
        if (event.target === confirmationDialog) {
            pendingForm = null;
            confirmationDialog.close();
        }
    });

    // Prevent accidental duplicate bookings or payments on slow connections.
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;

            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                button.classList.add('cursor-wait', 'opacity-70');
            });
        });
    });

    document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
        setTimeout(() => el.remove(), 4500);
    });

    // Reusable behavior for the notification and profile dropdown menus.
    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const toggle = dropdown.querySelector('[data-dropdown-toggle]');
        const menu = dropdown.querySelector('[data-dropdown-menu]');

        const close = () => {
            menu.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const opening = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !opening);
            toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
        });

        document.addEventListener('click', (event) => {
            if (!dropdown.contains(event.target)) close();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
                toggle.focus();
            }
        });
    });

    document.querySelectorAll('[data-image-input]').forEach((input) => {
        const preview = document.querySelector(input.dataset.imageInput);
        input.addEventListener('change', () => {
            if (!input.files?.[0]) return;
            preview.src = URL.createObjectURL(input.files[0]);
            preview.closest('[data-image-preview]').classList.remove('hidden');
        });
    });

    // Hotel rooms do not have an adventure difficulty. Keep that field only
    // for Standard and Private canyoneering packages.
    document.querySelectorAll('select[name="package_type"]').forEach((typeSelect) => {
        const form = typeSelect.closest('form');
        const difficultyField = form?.querySelector('[data-difficulty-field]');
        const difficultySelect = difficultyField?.querySelector('select[name="difficulty"]');
        if (!difficultyField || !difficultySelect) return;

        const syncDifficultyField = () => {
            const isHotel = ['hotel', 'airbnb'].includes(typeSelect.value);
            difficultyField.classList.toggle('hidden', isHotel);
            difficultySelect.disabled = isHotel;
            difficultySelect.required = !isHotel;
        };

        typeSelect.addEventListener('change', syncDifficultyField);
        syncDifficultyField();
    });

    // Poll briefly after checkout while PayMongo confirms the payment by webhook.
    document.querySelectorAll('[data-payment-monitor]').forEach((panel) => {
        const statusText = panel.querySelector('[data-payment-status]');
        const waitingText = panel.querySelector('[data-payment-waiting]');
        let attempts = 0;

        const checkStatus = async () => {
            attempts += 1;

            try {
                const response = await fetch(panel.dataset.paymentMonitor, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) return;

                const payment = await response.json();
                statusText.textContent = payment.status.replace('_', ' ');

                if (payment.status === 'paid' || payment.status === 'failed') {
                    waitingText.textContent = payment.status === 'paid'
                        ? 'Payment confirmed. Updating your booking…'
                        : 'Payment was not completed. You may try again.';
                    setTimeout(() => window.location.reload(), 900);
                    return;
                }
            } catch {
                // A temporary network error should not interrupt the booking page.
            }

            if (attempts < 40) setTimeout(checkStatus, 3000);
            else waitingText.textContent = 'Confirmation is taking longer than usual. You may refresh this page shortly.';
        };

        setTimeout(checkStatus, 1500);
    });

    document.querySelectorAll('[data-booking-calculator]').forEach((form) => {
        const guests = form.querySelector('[data-guest-count]');
        const total = document.querySelector('[data-booking-total]');
        const vehicle = form.querySelector('[data-transport-vehicle]');
        const trip = form.querySelector('[data-transport-trip]');
        const transportTotal = document.querySelector('[data-transport-total]');
        const guestLimitWarning = form.querySelector('[data-guest-limit-warning]');
        const price = Number(form.dataset.price || 0);
        const updateTotal = () => {
            const count = Math.max(1, Number(guests.value || 1));
            const tooManyGuests = count > 15;
            guests.setCustomValidity(tooManyGuests ? 'JoePro accepts a maximum of 15 guests per booking.' : '');
            guestLimitWarning?.classList.toggle('hidden', !tooManyGuests);
            let transportFee = 0;

            if (vehicle?.selectedOptions[0] && trip) {
                transportFee = Number(vehicle.selectedOptions[0].dataset[trip.value] || 0);
                transportTotal.textContent = transportFee
                    ? new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(transportFee)
                    : 'Choose an option';
            }

            total.textContent = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format((price * count) + transportFee);
        };
        guests.addEventListener('input', updateTotal);
        vehicle?.addEventListener('change', updateTotal);
        trip?.addEventListener('change', updateTotal);
        updateTotal();
    });

    // Display one month at a time so a year of dates remains compact on phones.
    document.querySelectorAll('[data-date-calendar]').forEach((calendar) => {
        const months = [...calendar.querySelectorAll('[data-calendar-month]')];
        const previous = calendar.querySelector('[data-calendar-previous]');
        const next = calendar.querySelector('[data-calendar-next]');
        const label = calendar.querySelector('[data-calendar-month-label]');
        if (!months.length) return;

        let index = Math.max(0, months.findIndex((month) => month.querySelector('input[name="booking_date"]:checked')));
        const showMonth = () => {
            months.forEach((month, monthIndex) => { month.hidden = monthIndex !== index; });
            if (label) label.textContent = months[index].getAttribute('aria-label') || '';
            if (previous) previous.disabled = index === 0;
            if (next) next.disabled = index === months.length - 1;
        };

        previous?.addEventListener('click', () => { if (index > 0) { index -= 1; showMonth(); } });
        next?.addEventListener('click', () => { if (index < months.length - 1) { index += 1; showMonth(); } });
        showMonth();
    });

    // Keep booking dates current without asking tourists to refresh. The server
    // remains the final authority, while this also protects a calendar left open
    // across midnight in Philippine time.
    document.querySelectorAll('[data-date-calendar][data-availability-url]').forEach((calendar) => {
        const url = calendar.dataset.availabilityUrl;
        if (!url) return;

        const setUnavailable = (cell) => {
            const input = cell.querySelector('input[name="booking_date"]');
            const slots = cell.querySelector('small');
            if (!input) return;

            input.disabled = true;
            input.checked = false;
            cell.classList.add('pointer-events-none', 'opacity-40');
            if (slots) slots.textContent = 'Unavailable';
        };

        const phDateKey = () => new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit',
        }).format(new Date());

        const disablePastDates = () => {
            const today = phDateKey();
            calendar.querySelectorAll('[data-date-cell]').forEach((cell) => {
                if (cell.dataset.date < today) setUnavailable(cell);
            });
        };

        const refreshSlots = async () => {
            if (document.hidden) return;

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!response.ok) return;

                const availableDates = new Map((await response.json()).map((slot) => [slot.available_date.slice(0, 10), slot]));
                calendar.querySelectorAll('[data-date-cell]').forEach((cell) => {
                    const slot = availableDates.get(cell.dataset.date);
                    if (!slot || cell.dataset.date < phDateKey()) {
                        setUnavailable(cell);
                        return;
                    }

                    const slots = cell.querySelector('small');
                    if (slots) slots.textContent = `${slot.slots_total - slot.slots_booked} slots`;
                });
            } catch {
                // Keep the current calendar usable if the connection is slow.
            }
        };

        disablePastDates();
        refreshSlots();
        setInterval(refreshSlots, 60000);
        window.addEventListener('focus', refreshSlots);
    });

    // Lightweight live updates for notifications and booking results. The page
    // checks in the background, so tourists never need to manually refresh to
    // see a completed adventure or an operator notification.
    const notificationToggle = document.querySelector('[data-notification-toggle]');
    const notificationSummary = document.querySelector('[data-notification-summary]');
    const liveBookingElements = [...document.querySelectorAll('[data-live-booking-id]')];
    let knownUnreadCount = Number(notificationSummary?.textContent?.match(/\d+/)?.[0] || 0);
    let liveReloadScheduled = false;

    const showLiveToast = (message) => {
        const toast = document.createElement('a');
        toast.href = '/notifications';
        toast.className = 'fixed bottom-5 left-4 right-4 z-50 rounded-2xl bg-slate-900 px-5 py-4 text-sm font-bold text-white shadow-2xl sm:left-auto sm:right-5 sm:w-96';
        toast.textContent = message;
        document.body.append(toast);
        setTimeout(() => toast.remove(), 5000);
    };

    const updateNotificationBadge = (count) => {
        let badge = document.querySelector('[data-notification-count]');
        if (count > 0 && !badge && notificationToggle) {
            badge = document.createElement('span');
            badge.className = 'absolute -right-1.5 -top-1.5 min-w-5 rounded-full bg-rose-600 px-1.5 py-0.5 text-center text-[10px] font-bold leading-4 text-white';
            badge.dataset.notificationCount = '';
            notificationToggle.append(badge);
        }
        if (badge) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.classList.toggle('hidden', count === 0);
        }
        if (notificationSummary) notificationSummary.textContent = `${count} unread`;
    };

    const pollLiveUpdates = async () => {
        if (document.hidden) return;
        try {
            const response = await fetch('/live/updates', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!response.ok) return;
            const update = await response.json();

            if (update.unread_count > knownUnreadCount) {
                const newest = update.latest_notifications?.find((notification) => !notification.is_read);
                showLiveToast(newest ? `${newest.title}: ${newest.message}` : 'You have a new JoePro notification.');
            }
            knownUnreadCount = update.unread_count;
            updateNotificationBadge(update.unread_count);

            const bookings = new Map((update.bookings || []).map((booking) => [String(booking.id), booking]));
            for (const element of liveBookingElements) {
                const booking = bookings.get(element.dataset.liveBookingId);
                if (!booking || booking.status === element.dataset.liveBookingStatus) continue;

                showLiveToast(`Your booking is now ${booking.status}. Updating your trip details…`);
                if (!liveReloadScheduled) {
                    liveReloadScheduled = true;
                    setTimeout(() => window.location.reload(), 1200);
                }
                break;
            }
        } catch {
            // A temporary offline connection should never interrupt the page.
        }
    };

    if (notificationToggle || liveBookingElements.length) {
        setTimeout(pollLiveUpdates, 4000);
        setInterval(pollLiveUpdates, 20000);
        window.addEventListener('focus', pollLiveUpdates);
    }

    const revealElements = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealElements.forEach((element) => {
            element.classList.add('reveal');
            const delay = Number(element.dataset.revealDelay || 0);
            element.style.transitionDelay = `${delay}ms`;
            observer.observe(element);
        });
    } else {
        revealElements.forEach((element) => element.classList.add('is-visible'));
    }
});
