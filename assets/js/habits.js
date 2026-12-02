/**
 * Gamified Habit Tracker — Habit Management Page Logic
 */
(() => {
    'use strict';

    if (!window.Habitum) return;
    const { escapeHtml, postJson, showToast, syncPlayerUi, announceProgression } = window.Habitum;

    const habitsList = document.getElementById('habits-list');
    const habitsCountEl = document.getElementById('habits-count');
    const addForm = document.getElementById('add-habit-form');
    const editModal = document.getElementById('edit-habit-modal');
    const editForm = document.getElementById('edit-habit-form');

    const updateHabitsCount = () => {
        if (habitsCountEl && habitsList) {
            habitsCountEl.textContent = String(habitsList.querySelectorAll('.habit-card').length);
        }
    };

    const createHabitCardHtml = (habit) => {
        const isActive = Boolean(habit.is_active);
        const isDone = Boolean(habit.completed_today || (habit.frequency === 'weekly' && habit.completed_this_week));
        const descText = habit.description ? habit.description : 'No description provided.';

        return `
            <article class="habit-card ${!isActive ? 'habit-inactive' : ''} ${isDone ? 'quest-done' : ''}"
                     data-habit-id="${habit.id}"
                     data-habit-name="${escapeHtml(habit.habit_name)}"
                     data-description="${escapeHtml(habit.description || '')}"
                     data-xp="${habit.xp_reward}"
                     data-frequency="${escapeHtml(habit.frequency)}"
                     data-active="${isActive ? '1' : '0'}">
                <div class="habit-card-top">
                    <div>
                        <div class="quest-title-row">
                            <h4>${escapeHtml(habit.habit_name)}</h4>
                            <span class="freq-tag">${escapeHtml(String(habit.frequency).toUpperCase())}</span>
                            ${!isActive ? '<span class="status-badge badge-muted">PAUSED</span>' : ''}
                        </div>
                        <p class="quest-desc">${escapeHtml(descText)}</p>
                    </div>
                    <span class="xp-chip">+${habit.xp_reward} XP</span>
                </div>

                <div class="habit-card-meta">
                    <span>Total Clears: <strong>${habit.total_clears ?? 0}</strong></span>
                    <span>${isDone ? '<span class="text-emerald">Completed today</span>' : (isActive ? '<span class="text-amber">Ready for execution</span>' : '<span class="muted-text">Inactive</span>')}</span>
                </div>

                <div class="habit-card-actions">
                    <button type="button"
                            class="btn btn-sm ${isDone ? 'btn-completed' : 'btn-primary'} js-complete-habit"
                            data-habit-id="${habit.id}"
                            ${(isDone || !isActive) ? 'disabled' : ''}>
                        ${isDone ? '✓ Completed' : 'Complete'}
                    </button>
                    <button type="button" class="btn btn-sm btn-ghost js-edit-habit">Edit</button>
                    <button type="button" class="btn btn-sm btn-outline js-toggle-habit">${isActive ? 'Deactivate' : 'Activate'}</button>
                    <button type="button" class="btn btn-sm btn-outline-danger js-delete-habit">Delete</button>
                </div>
            </article>
        `;
    };

    if (addForm) {
        addForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitBtn = addForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(addForm);
                const data = await postJson('api/add_habit.php', {
                    habit_name: formData.get('habit_name'),
                    description: formData.get('description'),
                    xp_reward: Number(formData.get('xp_reward')),
                    frequency: formData.get('frequency'),
                });

                if (habitsList && data.habit) {
                    const empty = habitsList.querySelector('.empty-state');
                    if (empty) empty.remove();
                    habitsList.insertAdjacentHTML('afterbegin', createHabitCardHtml(data.habit));
                    updateHabitsCount();
                }

                addForm.reset();
                const xpInput = document.getElementById('habit-xp');
                if (xpInput) xpInput.value = '20';
                showToast('HABIT FORGED', data.message);
            } catch (err) {
                showToast('CREATION FAILED', err.message, true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    const closeEditModal = () => {
        if (editModal) editModal.setAttribute('hidden', '');
    };

    document.querySelectorAll('[data-close-edit-modal]').forEach((el) => {
        el.addEventListener('click', closeEditModal);
    });

    if (editForm) {
        editForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitBtn = editForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(editForm);
                const habitId = Number(formData.get('habit_id'));
                const data = await postJson('api/edit_habit.php', {
                    habit_id: habitId,
                    habit_name: formData.get('habit_name'),
                    description: formData.get('description'),
                    xp_reward: Number(formData.get('xp_reward')),
                    frequency: formData.get('frequency'),
                });

                const card = habitsList?.querySelector(`.habit-card[data-habit-id="${habitId}"]`);
                if (card && data.habit) {
                    card.dataset.habitName = data.habit.habit_name;
                    card.dataset.description = data.habit.description;
                    card.dataset.xp = String(data.habit.xp_reward);
                    card.dataset.frequency = data.habit.frequency;

                    const titleEl = card.querySelector('h4');
                    const freqEl = card.querySelector('.freq-tag');
                    const descEl = card.querySelector('.quest-desc');
                    const xpEl = card.querySelector('.xp-chip');
                    if (titleEl) titleEl.textContent = data.habit.habit_name;
                    if (freqEl) freqEl.textContent = String(data.habit.frequency).toUpperCase();
                    if (descEl) descEl.textContent = data.habit.description || 'No description provided.';
                    if (xpEl) xpEl.textContent = `+${data.habit.xp_reward} XP`;
                }

                closeEditModal();
                showToast('HABIT UPDATED', data.message);
            } catch (err) {
                showToast('UPDATE FAILED', err.message, true);
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    if (habitsList) {
        habitsList.addEventListener('click', async (event) => {
            const card = event.target.closest('.habit-card');
            if (!card) return;
            const habitId = Number(card.dataset.habitId);

            // Complete Habit
            const completeBtn = event.target.closest('.js-complete-habit');
            if (completeBtn) {
                if (completeBtn.disabled) return;
                completeBtn.disabled = true;
                try {
                    const data = await postJson('api/complete_habit.php', { habit_id: habitId });
                    card.classList.add('quest-done');
                    completeBtn.classList.remove('btn-primary');
                    completeBtn.classList.add('btn-completed');
                    completeBtn.textContent = '✓ Completed';

                    const metaEl = card.querySelector('.habit-card-meta');
                    if (metaEl) {
                        const clearsStrong = metaEl.querySelector('strong');
                        if (clearsStrong) clearsStrong.textContent = String(Number(clearsStrong.textContent) + 1);
                        const statusSpan = metaEl.children[1];
                        if (statusSpan) statusSpan.innerHTML = '<span class="text-emerald">Completed today</span>';
                    }

                    syncPlayerUi(data.profile, data.daily_summary);
                    showToast('QUEST CLEARED', `${data.habit_name}: +${data.xp_earned} XP awarded!`);
                    announceProgression(data);
                } catch (err) {
                    completeBtn.disabled = false;
                    showToast('COMPLETION ERROR', err.message, true);
                }
                return;
            }

            // Open Edit Modal
            if (event.target.closest('.js-edit-habit')) {
                document.getElementById('edit-habit-id').value = String(habitId);
                document.getElementById('edit-habit-name').value = card.dataset.habitName || '';
                document.getElementById('edit-habit-desc').value = card.dataset.description || '';
                document.getElementById('edit-habit-xp').value = card.dataset.xp || '20';
                document.getElementById('edit-habit-freq').value = card.dataset.frequency || 'daily';
                editModal.removeAttribute('hidden');
                return;
            }

            // Toggle Active / Inactive
            const toggleBtn = event.target.closest('.js-toggle-habit');
            if (toggleBtn) {
                toggleBtn.disabled = true;
                try {
                    const data = await postJson('api/edit_habit.php', {
                        habit_id: habitId,
                        action: 'toggle_active',
                    });
                    const active = Boolean(data.is_active);
                    card.dataset.active = active ? '1' : '0';
                    card.classList.toggle('habit-inactive', !active);
                    toggleBtn.textContent = active ? 'Deactivate' : 'Activate';

                    const titleRow = card.querySelector('.quest-title-row');
                    const pausedBadge = titleRow?.querySelector('.badge-muted');
                    if (!active && titleRow && !pausedBadge) {
                        titleRow.insertAdjacentHTML('beforeend', '<span class="status-badge badge-muted">PAUSED</span>');
                    } else if (active && pausedBadge) {
                        pausedBadge.remove();
                    }

                    const compBtn = card.querySelector('.js-complete-habit');
                    if (compBtn && !card.classList.contains('quest-done')) {
                        compBtn.disabled = !active;
                    }

                    showToast('STATUS CHANGED', data.message);
                } catch (err) {
                    showToast('TOGGLE FAILED', err.message, true);
                } finally {
                    toggleBtn.disabled = false;
                }
                return;
            }

            // Delete Habit
            const deleteBtn = event.target.closest('.js-delete-habit');
            if (deleteBtn) {
                if (!window.confirm(`Delete habit "${card.dataset.habitName}"? This will remove its daily logs.`)) {
                    return;
                }
                deleteBtn.disabled = true;
                try {
                    const data = await postJson('api/delete_habit.php', { habit_id: habitId });
                    card.remove();
                    updateHabitsCount();
                    if (habitsList.querySelectorAll('.habit-card').length === 0) {
                        habitsList.innerHTML = '<div class="empty-state"><p>You have no habits yet. Forge your first habit on the left.</p></div>';
                    }
                    showToast('HABIT REMOVED', data.message);
                } catch (err) {
                    deleteBtn.disabled = false;
                    showToast('DELETE FAILED', err.message, true);
                }
            }
        });
    }
})();
