(function () {
  function getConfig() {
    return {
      csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
    };
  }

  function setRing(id, value, max) {
    const card = document.getElementById(id);
    if (!card) return;
    const ring = card.querySelector('[data-ring]');
    const valueEl = card.querySelector('[data-value]');
    const remainingLabel = card.querySelector('[data-remaining-label]');
    if (!ring || !valueEl) return;

    const c = Number(card.dataset.circumference || 0);
    if (!c) return;

    const v = Number(value) || 0;
    const m = Number(max) || 0;
    const pct = m > 0 ? Math.min(Math.max(v / m, 0), 1) : 0;
    ring.style.strokeDashoffset = String(c * (1 - pct));
    valueEl.textContent = v.toLocaleString(undefined, { maximumFractionDigits: 1 });
    valueEl.classList.toggle('text-red-600', v === 0);
    remainingLabel?.classList.toggle('text-red-600', v === 0);
    remainingLabel?.classList.toggle('text-gray-600', v !== 0);
  }

  function setDailyNutrition(daily) {
    const root = document.getElementById('daily-nutrition');
    if (!root || !daily) return;

    const hasData = Object.keys(daily).length > 0;
    root.querySelector('[data-nutrition-list]')?.classList.toggle('hidden', !hasData);
    root.querySelector('[data-nutrition-empty]')?.classList.toggle('hidden', hasData);

    const link = document.querySelector('[data-nutrition-link]');
    if (link) link.textContent = hasData ? 'Update Nutrition' : 'Add Nutrition';

    const units = { fiber: 'g', sugar: 'g', cholesterol: 'mg', sodium: 'mg', saturated_fat: 'g' };
    root.querySelectorAll('[data-nutrient]').forEach((el) => {
      const key = el.dataset.nutrient;
      const n = Math.round(Number(daily[key]) || 0);
      el.textContent = `${n.toLocaleString()} ${units[key] || ''}`.trim();
    });
  }

  function applyTotals(data) {
    if (!data) return;
    setDailyNutrition(data.daily);
    setRing('ring-calories', data.remainingCalories, data.goalCalories);
    setRing('ring-protein', data.remainingProtein, data.proteinGoal);
    setRing('ring-carbs', data.remainingCarbs, data.carbsGoal);
    setRing('ring-fat', data.remainingFat, data.fatGoal);
    if (window.setDailyNutrition && data.daily) {
      window.setDailyNutrition(data.daily);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    // Delegated submit handler (works even if form is replaced/re-rendered)
    document.addEventListener('submit', async (e) => {
      const form = e.target;
      
      // Only handle the add-nutrition-form
      if (!(form instanceof HTMLFormElement)) return;
      if (form.id !== 'add-nutrition-form') return;

      // Prevent the default form submission and handle it via AJAX
      e.preventDefault();
      e.stopPropagation();

      const submitBtn = form.querySelector('[type="submit"]');
      const errorMessage = form.querySelector('[data-nutrition-error]');
      
      // Disable the submit button to prevent multiple submissions
      if (submitBtn) submitBtn.disabled = true;
      errorMessage?.classList.add('hidden');

      try {
        const { csrfToken } = getConfig();

        const res = await fetch(form.action, {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new FormData(form),
          credentials: 'same-origin',
        });

        if (!res.ok) throw new Error('Add nutrition failed: ' + res.status);
        const payload = await res.json();
        applyTotals(payload.data);

        document.getElementById('food-lookup')?.classList.remove('hidden');
        document.getElementById('nutrition-data')?.close();
      } catch (err) {
        errorMessage?.classList.remove('hidden');
        console.error(err);
      } finally {
          if (submitBtn) submitBtn.disabled = false;
      }
    }, true); // capture phase to intercept early
  });
})();