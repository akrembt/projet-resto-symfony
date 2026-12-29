document.addEventListener('DOMContentLoaded', async () => {
    await document.fonts.load('13px Figtree').catch(() => {});
    const BLEU = '#1c62ad', ENCRE = '#4a5a70', GRILLE = '#e3e9f0';
    Chart.defaults.font.family = 'Figtree, sans-serif';
    Chart.defaults.locale = 'fr-FR';
    Chart.defaults.font.size = 13;
    Chart.defaults.color = ENCRE;
    Chart.defaults.animation = false;

    document.querySelectorAll('canvas[data-type]').forEach((toile) => {
        const { type, unite } = toile.dataset;
        const noms = JSON.parse(toile.dataset.noms);
        const bruts = Object.values(JSON.parse(toile.dataset.valeurs));
        const valeurs = unite === 'DT' ? bruts.map((v) => v / 1000) : bruts;
        const horizontal = type === 'barres';
        const texte = (v) => unite === 'DT'
            ? `${v.toLocaleString('fr-FR', { minimumFractionDigits: 3 })} DT` : `${v} ${unite}`;
        const axeValeurs = { beginAtZero: true, border: { display: false }, grid: { color: GRILLE }, ticks: { precision: 0, maxTicksLimit: 5 } };
        const axeNoms = { grid: { display: false }, border: { color: GRILLE }, ticks: { maxRotation: 0, autoSkipPadding: 16 } };

        new Chart(toile, {
            type: 'bar',
            data: { labels: noms, datasets: [{ data: valeurs, backgroundColor: BLEU, hoverBackgroundColor: '#0d2b4e', borderRadius: 4, maxBarThickness: 22 }] },
            options: {
                maintainAspectRatio: false,
                indexAxis: horizontal ? 'y' : 'x',
                interaction: { mode: 'index', axis: horizontal ? 'y' : 'x', intersect: false },
                scales: horizontal ? { x: axeValeurs, y: axeNoms } : { x: axeNoms, y: axeValeurs },
                plugins: { legend: { display: false }, tooltip: { displayColors: false, callbacks: { label: (c) => texte(c.raw) } } },
            },
        });
    });
});
