/**
 * Gamified Habit Tracker — Core Client Utilities, Navigation & Profile Forms
 */
(() => {
    'use strict';

    // Persist user's local timezone offset in minutes for consistent calendar day boundaries
    const tzOffsetMinutes = -new Date().getTimezoneOffset();
    document.cookie = `habitum_tz_offset=${tzOffsetMinutes}; path=/; max-age=2592000; SameSite=Lax`;

    const escapeHtml = (value) => {
        const div = document.createElement('div');
        div.textContent = String(value ?? '');
        return div.innerHTML;
    };

    const getCsrfToken = () => {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    };

    const getLocalDateString = () => {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };

    const postJson = async (url, payload = {}) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': getCsrfToken(),
            },
            body: JSON.stringify({
                ...payload,
                client_date: getLocalDateString(),
            }),
        });

        let data;
        try {
            data = await response.json();
        } catch {
            throw new Error('Unexpected server response.');
        }

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Request failed.');
        }

        return data;
    };

    const showToast = (title, message, isError = false) => {
        const container = document.getElementById('system-toast-container');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `system-toast ${isError ? 'toast-error' : ''}`;
        toast.innerHTML = `
            <div class="system-toast-title">${escapeHtml(title)}</div>
            <div>${escapeHtml(message)}</div>
        `;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.25s ease';
            setTimeout(() => toast.remove(), 260);
        }, 4000);
    };

    const modalEl = document.getElementById('system-modal');
    const modalTitleEl = document.getElementById('system-modal-title');
    const modalBodyEl = document.getElementById('system-modal-body');

    const closeSystemModal = () => {
        if (modalEl) {
            modalEl.setAttribute('hidden', '');
        }
    };

    const showSystemModal = (title, htmlBody) => {
        if (!modalEl || !modalTitleEl || !modalBodyEl) return;
        modalTitleEl.textContent = title;
        modalBodyEl.innerHTML = htmlBody;
        modalEl.removeAttribute('hidden');
    };

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', closeSystemModal);
    });

    const formatNumber = (n) => Number(n || 0).toLocaleString();

    const syncPlayerUi = (profile, dailySummary = null) => {
        if (!profile) return;

        document.querySelectorAll('[data-sync="level"]').forEach((el) => {
            el.textContent = String(profile.level);
        });
        document.querySelectorAll('[data-sync="next-level"]').forEach((el) => {
            el.textContent = String(Number(profile.level) + 1);
        });
        document.querySelectorAll('[data-sync="total-xp"]').forEach((el) => {
            el.textContent = formatNumber(profile.total_xp);
        });
        document.querySelectorAll('[data-sync="current-level-xp"]').forEach((el) => {
            el.textContent = formatNumber(profile.current_level_xp);
        });
        document.querySelectorAll('[data-sync="xp-required"]').forEach((el) => {
            el.textContent = formatNumber(profile.xp_required_for_next);
        });
        document.querySelectorAll('[data-sync="xp-to-next"]').forEach((el) => {
            el.textContent = formatNumber(profile.xp_to_next_level);
        });
        document.querySelectorAll('[data-sync="xp-ratio"]').forEach((el) => {
            el.textContent = `${formatNumber(profile.current_level_xp)} / ${formatNumber(profile.xp_required_for_next)} XP`;
        });
        document.querySelectorAll('[data-sync="progress-percent"]').forEach((el) => {
            el.textContent = `${profile.progress_percent}%`;
        });
        document.querySelectorAll('[data-sync="xp-bar"]').forEach((el) => {
            el.style.width = `${profile.progress_percent}%`;
        });
        document.querySelectorAll('[data-sync="current-streak"]').forEach((el) => {
            el.textContent = String(profile.current_streak);
        });
        document.querySelectorAll('[data-sync="longest-streak"]').forEach((el) => {
            el.textContent = String(profile.longest_streak);
        });
        document.querySelectorAll('[data-sync="total-completions"]').forEach((el) => {
            el.textContent = String(profile.total_completions);
        });
        document.querySelectorAll('[data-sync="badges-count"]').forEach((el) => {
            el.textContent = String(profile.unlocked_badges_count);
        });
        document.querySelectorAll('[data-sync="rank-badge"]').forEach((el) => {
            el.className = `rank-pill ${profile.rank_badge_class}`;
            el.textContent = `${profile.rank}-Rank`;
        });
        document.querySelectorAll('[data-sync="rank-label"]').forEach((el) => {
            el.className = `rank-pill ${profile.rank_badge_class}`;
            el.textContent = profile.rank_label;
        });

        if (dailySummary) {
            document.querySelectorAll('[data-sync="daily-percent"]').forEach((el) => {
                el.textContent = `${dailySummary.percent}%`;
            });
            document.querySelectorAll('[data-sync="daily-bar"]').forEach((el) => {
                el.style.width = `${dailySummary.percent}%`;
            });
            document.querySelectorAll('[data-sync="completed-quests"]').forEach((el) => {
                el.textContent = String(dailySummary.completed);
            });
            document.querySelectorAll('[data-sync="remaining-quests"]').forEach((el) => {
                el.textContent = String(dailySummary.remaining);
            });
        }
    };

    const announceProgression = (data) => {
        const events = [];
        if (data.leveled_up) {
            events.push(`<p><strong>LEVEL UP!</strong> You ascended from Level ${escapeHtml(data.old_level)} to <span class="text-cyan">Level ${escapeHtml(data.new_level)}</span>.</p>`);
        }
        if (data.ranked_up) {
            events.push(`<p><strong>RANK PROMOTION!</strong> Hunter Rank upgraded from ${escapeHtml(data.old_rank)}-Rank to <span class="text-amber">${escapeHtml(data.new_rank)}-Rank</span>.</p>`);
        }
        if (Array.isArray(data.unlocked_badges) && data.unlocked_badges.length > 0) {
            const names = data.unlocked_badges.map((b) => `<span class="text-cyan">${escapeHtml(b.badge_name)}</span>`).join(', ');
            events.push(`<p><strong>BADGE UNLOCKED:</strong> ${names}</p>`);
        }
        if (Array.isArray(data.unlocked_titles) && data.unlocked_titles.length > 0) {
            const names = data.unlocked_titles.map((t) => `<span class="text-violet">${escapeHtml(t.title_name)}</span>`).join(', ');
            events.push(`<p><strong>TITLE EARNED:</strong> ${names}</p>`);
        }

        if (events.length > 0) {
            showSystemModal(data.leveled_up ? 'LEVEL UP!' : 'SYSTEM REWARD UNLOCKED', events.join(''));
        }
    };

    // Responsive Sidebar Drawer
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const toggleBtn = document.getElementById('sidebar-toggle');
    const closeBtn = document.getElementById('sidebar-close');

    const setSidebarOpen = (open) => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('open', open);
        backdrop.classList.toggle('open', open);
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    };

    if (toggleBtn) toggleBtn.addEventListener('click', () => setSidebarOpen(true));
    if (closeBtn) closeBtn.addEventListener('click', () => setSidebarOpen(false));
    if (backdrop) backdrop.addEventListener('click', () => setSidebarOpen(false));

    // Bind Profile / Settings Update Forms
    const bindProfileForm = (formId) => {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(form);
                const payload = {
                    mode: 'profile',
                    username: formData.get('username'),
                    email: formData.get('email'),
                    class_id: Number(formData.get('class_id')),
                    avatar: formData.get('avatar'),
                };

                const data = await postJson('api/update_profile.php', payload);
                showToast('SYSTEM UPDATED', data.message);

                if (data.profile) {
                    const nameEl = document.getElementById('profile-display-name');
                    const emailEl = document.getElementById('profile-display-email');
                    const avatarPreview = document.getElementById('profile-avatar-preview');
                    const sidebarAvatar = document.querySelector('.hunter-mini-avatar');
                    const sidebarName = document.querySelector('.hunter-mini-name');
                    const sidebarClass = document.querySelector('.hunter-mini-class');

                    if (nameEl) nameEl.textContent = data.profile.username;
                    if (emailEl) emailEl.textContent = data.profile.email;
                    if (avatarPreview) avatarPreview.src = data.profile.avatar;
                    if (sidebarAvatar) sidebarAvatar.src = data.profile.avatar;
                    if (sidebarName) sidebarName.textContent = data.profile.username;
                    if (sidebarClass) sidebarClass.textContent = data.profile.class_name;
                }
            } catch (err) {
                showToast('UPDATE FAILED', err.message, true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    };

    bindProfileForm('profile-update-form');
    bindProfileForm('settings-account-form');

    const passwordForm = document.getElementById('settings-password-form');
    if (passwordForm) {
        passwordForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitBtn = passwordForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(passwordForm);
                const data = await postJson('api/update_profile.php', {
                    mode: 'password',
                    current_password: formData.get('current_password'),
                    new_password: formData.get('new_password'),
                    confirm_password: formData.get('confirm_password'),
                });
                passwordForm.reset();
                showToast('SECURITY UPDATED', data.message);
            } catch (err) {
                showToast('PASSWORD ERROR', err.message, true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    window.Habitum = {
        escapeHtml,
        getCsrfToken,
        getLocalDateString,
        postJson,
        showToast,
        showSystemModal,
        syncPlayerUi,
        announceProgression,
    };
})();
