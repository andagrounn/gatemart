/**
 * Delivery Board live updates: polls the board API every 30 s and
 * re-renders counts/chips; ticks the next-cutoff countdown every minute.
 */
(function () {
    'use strict';

    const columns = document.getElementById('board-columns');
    const countdown = document.getElementById('board-countdown');
    if (!columns) return;

    const viewerPhase = columns.dataset.viewerPhase;

    function esc(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function phaseChip(p) {
        const mine = String(p.phase) === String(viewerPhase);
        return '<span class="gm-block-chip ' + (mine ? 'gm-block-mine' : '') + '">'
            + '<i class="bi bi-houses"></i> Phase ' + esc(p.phase) + ' × ' + Number(p.count)
            + (p.party ? ' <span class="gm-party">Phase Party! 🎉</span>' : '')
            + (mine ? ' <small>(your phase)</small>' : '')
            + '</span>';
    }

    async function refresh() {
        try {
            const response = await fetch('/api/delivery-board', { headers: { 'Accept': 'application/json' } });
            if (!response.ok) return;
            const data = await response.json();

            data.runs.forEach(function (run) {
                const panel = columns.querySelector('[data-slot="' + run.slot + '"]');
                if (!panel) return;

                panel.querySelector('[data-total-n]').textContent = String(run.total);

                const chip = panel.querySelector('[data-open-chip]');
                if (run.open) {
                    chip.className = 'badge text-bg-success';
                    chip.textContent = 'OPEN · closes in ' + run.closes_in_minutes + 'm';
                } else {
                    chip.className = 'badge text-bg-secondary';
                    chip.textContent = 'CLOSED';
                }

                const phases = panel.querySelector('[data-phases]');
                phases.innerHTML = run.phases.length
                    ? run.phases.map(phaseChip).join('')
                    : '<span class="text-muted">No orders yet — be the first on this run!</span>';
            });

            if (countdown) {
                countdown.dataset.minutes = String(data.next_cutoff_minutes);
                renderCountdown();
            }
        } catch (err) {
            console.error(err); // transient network issue: try again next poll
        }
    }

    function renderCountdown() {
        if (!countdown) return;
        const m = parseInt(countdown.dataset.minutes, 10);
        countdown.textContent = m >= 60 ? Math.floor(m / 60) + 'h ' + (m % 60) + 'm' : m + 'm';
    }

    renderCountdown();
    setInterval(refresh, 30000);
    setInterval(function () {
        const m = Math.max(0, parseInt(countdown ? countdown.dataset.minutes : '0', 10) - 1);
        if (countdown) countdown.dataset.minutes = String(m);
        renderCountdown();
    }, 60000);
})();
