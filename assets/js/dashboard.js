/**
 * Gamified Habit Tracker — Dashboard & Daily Quests Interactions
 */
(() => {
    'use strict';

    if (!window.Habitum) return;
    const { escapeHtml, postJson, showToast, syncPlayerUi, announceProgression } = window.Habitum;

    const renderWeeklyChart = (weeklyActivity) => {
        const container = document.getElementById('weekly-activity-chart');
        if (!container || !Array.isArray(weeklyActivity)) return;

        let maxXp = 30;
        weeklyActivity.forEach((d) => {
            if (Number(d.xp) > maxXp) maxXp = Number(d.xp);
        });

        container.innerHTML = weeklyActivity.map((day) => {
            const xp = Number(day.xp || 0);
            const completions = Number(day.completions || 0);
            const height = xp > 0 ? Math.max(12, Math.round((xp / maxXp) * 100)) : 4;
            return `
                <div class="weekly-bar-col ${day.is_today ? 'is-today' : ''}" title="${escapeHtml(day.short_date)}: ${completions} quests, ${xp} XP">
                    <span class="bar-xp">${xp > 0 ? '+' + xp : '0'}</span>
                    <div class="bar-track">
                        <div class="bar-fill ${completions > 0 ? 'has-data' : ''}" style="height: ${height}%;"></div>
                    </div>
                    <span class="bar-day">${escapeHtml(day.day_label)}</span>
                </div>
            `;
        }).join('');
    };

    const renderStreakHistory = (streakHistory) => {
        const container = document.getElementById('streak-history-strip');
        if (!container || !Array.isArray(streakHistory)) return;

        container.innerHTML = streakHistory.map((entry) => `
            <div class="streak-cell ${entry.active ? 'active' : ''} ${entry.is_today ? 'today' : ''}"
                 title="${escapeHtml(entry.label)}: ${Number(entry.completions || 0)} quest(s)">
                <span class="streak-day-letter">${escapeHtml((entry.day || '').slice(0, 1))}</span>
                <span class="streak-dot"></span>
            </div>
        `).join('');
    };

    const updateQuestCardToCompleted = (card) => {
        if (!card) return;
        card.classList.add('quest-done');

        const statusBadge = card.querySelector('.status-badge');
        if (statusBadge) {
            statusBadge.className = 'status-badge badge-done';
            statusBadge.textContent = 'CLEARED';
        }

        const btn = card.querySelector('.js-complete-quest');
        if (btn) {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-completed');
            btn.textContent = '✓ Completed';
            btn.disabled = true;
        }

        // If on quests.php with separate pending & completed columns, move card smoothly
        const pendingList = document.getElementById('pending-quests-list');
        const completedList = document.getElementById('completed-quests-list');
        if (pendingList && completedList && pendingList.contains(card)) {
            const emptyState = completedList.querySelector('.empty-state');
            if (emptyState) emptyState.remove();
            completedList.prepend(card);

            if (pendingList.querySelectorAll('.quest-card').length === 0) {
                pendingList.innerHTML = '<div class="empty-state"><p>All daily quests have been cleared! Outstanding discipline.</p></div>';
            }

            const pendingCountEl = document.getElementById('pending-count');
            const completedCountEl = document.getElementById('completed-count');
            if (pendingCountEl) pendingCountEl.textContent = String(pendingList.querySelectorAll('.quest-card').length);
            if (completedCountEl) completedCountEl.textContent = String(completedList.querySelectorAll('.quest-card').length);
        }
    };

    document.addEventListener('click', async (event) => {
        const completeBtn = event.target.closest('.js-complete-quest');
        if (completeBtn) {
            if (completeBtn.disabled) return;
            const habitId = Number(completeBtn.dataset.habitId);
            if (!habitId) return;

            completeBtn.disabled = true;
            const originalText = completeBtn.textContent;
            completeBtn.textContent = 'Processing...';

            try {
                const data = await postJson('api/complete_habit.php', { habit_id: habitId });
                const card = completeBtn.closest('.quest-card');
                updateQuestCardToCompleted(card);
                syncPlayerUi(data.profile, data.daily_summary);
                renderWeeklyChart(data.weekly_activity);
                renderStreakHistory(data.streak_history);

                showToast('QUEST CLEARED', `${data.habit_name}: +${data.xp_earned} XP awarded!`);
                announceProgression(data);

                if (Array.isArray(data.unlocked_badges) && data.unlocked_badges.length > 0) {
                    const recentList = document.getElementById('recent-achievements-list');
                    if (recentList) {
                        const emptyMsg = recentList.querySelector('.muted-text');
                        if (emptyMsg) emptyMsg.remove();
                        data.unlocked_badges.forEach((b) => {
                            const item = document.createElement('div');
                            item.className = 'mini-badge-item';
                            item.innerHTML = `
                                <span class="mini-badge-icon">★</span>
                                <div>
                                    <div class="mini-badge-name">${escapeHtml(b.badge_name)}</div>
                                    <div class="mini-badge-desc">${escapeHtml(b.description)}</div>
                                </div>
                            `;
                            recentList.prepend(item);
                        });
                    }
                }
            } catch (err) {
                completeBtn.disabled = false;
                completeBtn.textContent = originalText;
                showToast('QUEST ERROR', err.message, true);
            }
            return;
        }

        const presetBtn = event.target.closest('.js-add-preset');
        if (presetBtn) {
            presetBtn.disabled = true;
            try {
                const data = await postJson('api/add_habit.php', {
                    habit_name: presetBtn.dataset.name,
                    description: presetBtn.dataset.desc,
                    xp_reward: Number(presetBtn.dataset.xp || 20),
                    frequency: 'daily',
                });
                showToast('QUEST ADDED', data.message);
                setTimeout(() => window.location.reload(), 650);
            } catch (err) {
                presetBtn.disabled = false;
                showToast('ADD FAILED', err.message, true);
            }
        }
    });
})();
