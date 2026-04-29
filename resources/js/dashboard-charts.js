import Chart from 'chart.js/auto';

function getBrandFromCss() {
    const raw = getComputedStyle(document.body).getPropertyValue('--brand').trim();
    if (/^#[0-9A-Fa-f]{6}$/i.test(raw)) {
        return raw;
    }
    return '#1D4ED8';
}

function hexToRgbTuple(hex) {
    const h = hex.replace('#', '');
    const n = parseInt(h, 16);
    if (Number.isNaN(n) || h.length !== 6) {
        return [29, 78, 216];
    }
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function parseJsonScript(id) {
    const el = document.getElementById(id);
    if (!el?.textContent) {
        return null;
    }
    try {
        return JSON.parse(el.textContent);
    } catch {
        return null;
    }
}

/**
 * Quatro gráficos padrão (receita, inadimplência, formas de pagamento, fluxo 7d).
 * @param {string} prefix ex.: '' para ids chart-revenue-monthly ou 'pg-x' para chart-pg-x-1
 * @param {object} data payload backend (standardFourCharts)
 */
function mountStandardFourCharts(brand, r, g, b, prefix, data) {
    const mix = (a, alpha) => `rgba(${a[0]}, ${a[1]}, ${a[2]}, ${alpha})`;
    const brandRgb = [r, g, b];

    const idRevenue = prefix ? `chart-pg-${prefix}-1` : 'chart-revenue-monthly';
    const idDel = prefix ? `chart-pg-${prefix}-2` : 'chart-delinquency-monthly';
    const idPay = prefix ? `chart-pg-${prefix}-3` : 'chart-payment-methods';
    const idCash = prefix ? `chart-pg-${prefix}-4` : 'chart-cashflow-week';

    const rm = data?.revenueMonthly;
    const dm = data?.delinquencyMonthly;
    const pm = data?.paymentMethods;
    const cf = data?.cashflowWeek;

    const lineCanvas = document.getElementById(idRevenue);
    if (lineCanvas && rm?.labels?.length) {
        new Chart(lineCanvas, {
            type: 'line',
            data: {
                labels: rm.labels,
                datasets: [
                    {
                        label: 'Receita (R$)',
                        data: rm.values,
                        borderColor: brand,
                        backgroundColor: `rgba(${r}, ${g}, ${b}, 0.14)`,
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: brand,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: {
                        display: true,
                        labels: { color: '#334155', font: { size: 12 } },
                    },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.y;
                                return ` ${ctx.dataset.label}: R$ ${Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(148, 163, 184, 0.25)' },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.25)' },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                },
            },
        });
    }

    const barCanvas = document.getElementById(idDel);
    if (barCanvas && dm?.labels?.length) {
        new Chart(barCanvas, {
            type: 'bar',
            data: {
                labels: dm.labels,
                datasets: [
                    {
                        label: 'Cobranças em atraso (por vencimento)',
                        data: dm.values,
                        backgroundColor: `rgba(${r}, ${g}, ${b}, 0.72)`,
                        borderColor: brand,
                        borderWidth: 1,
                        borderRadius: 6,
                        borderSkipped: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        labels: { color: '#334155', font: { size: 12 } },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.25)' },
                        ticks: {
                            color: '#64748b',
                            font: { size: 11 },
                            stepSize: 1,
                        },
                    },
                },
            },
        });
    }

    const doughnutCanvas = document.getElementById(idPay);
    if (doughnutCanvas && pm?.labels?.length) {
        const n = pm.labels.length;
        const bg = [];
        for (let i = 0; i < n; i += 1) {
            const t = n <= 1 ? 0.88 : 0.88 - (i / Math.max(n - 1, 1)) * 0.48;
            bg.push(mix(brandRgb, Math.max(0.25, t)));
        }
        new Chart(doughnutCanvas, {
            type: 'doughnut',
            data: {
                labels: pm.labels,
                datasets: [
                    {
                        data: pm.values,
                        backgroundColor: bg,
                        borderColor: '#fff',
                        borderWidth: 2,
                        hoverOffset: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#334155', font: { size: 12 }, padding: 14 },
                    },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const total = ctx.dataset.data.reduce((s, v) => s + v, 0);
                                const v = ctx.parsed;
                                const pct = total ? ((v / total) * 100).toFixed(1) : '0';
                                const brl = Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                return ` ${ctx.label}: R$ ${brl} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }

    const weekCanvas = document.getElementById(idCash);
    if (weekCanvas && cf?.labels?.length && cf?.entradas?.length) {
        const emerald = 'rgba(16, 185, 129, 0.75)';
        const rose = 'rgba(244, 63, 94, 0.65)';
        new Chart(weekCanvas, {
            type: 'bar',
            data: {
                labels: cf.labels,
                datasets: [
                    {
                        label: 'Entradas (R$)',
                        data: cf.entradas,
                        backgroundColor: emerald,
                        borderRadius: 6,
                        borderSkipped: false,
                    },
                    {
                        label: 'Saídas (R$)',
                        data: cf.saidas,
                        backgroundColor: rose,
                        borderRadius: 6,
                        borderSkipped: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: {
                        display: true,
                        labels: { color: '#334155', font: { size: 12 } },
                    },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.y;
                                return ` ${ctx.dataset.label}: R$ ${Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(148, 163, 184, 0.25)' },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                },
            },
        });
    }
}

function mountDemoDashboardCharts(brand, r, g, b) {
    mountStandardFourCharts(brand, r, g, b, '', {
        revenueMonthly: {
            labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            values: [28.2, 30.1, 29.5, 32.8, 35.2, 36.9, 34.4, 38.1, 39.5, 41.2, 43.0, 45.3],
        },
        delinquencyMonthly: {
            labels: ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'],
            values: [14, 11, 16, 12, 10, 15, 13, 9, 17, 19, 18, 14],
        },
        paymentMethods: {
            labels: ['PIX', 'Boleto', 'Cartão', 'Outros'],
            values: [42, 28, 22, 8],
        },
        cashflowWeek: {
            labels: ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'],
            entradas: [4.2, 5.1, 3.8, 6.2, 5.9, 2.1, 1.4],
            saidas: [2.8, 3.2, 2.5, 4.1, 3.6, 1.2, 0.9],
        },
    });
}

export function initDashboardCharts() {
    const brand = getBrandFromCss();
    const [r, g, b] = hexToRgbTuple(brand);

    const payload = parseJsonScript('dashboard-charts-payload');
    if (payload?.revenueMonthly) {
        mountStandardFourCharts(brand, r, g, b, '', payload);
    } else {
        mountDemoDashboardCharts(brand, r, g, b);
    }

    const splitCanvas = document.getElementById('chart-split-evolution');
    if (splitCanvas?.dataset?.splitChart) {
        try {
            const rows = JSON.parse(splitCanvas.dataset.splitChart);
            if (Array.isArray(rows) && rows.length > 0) {
                const labels = rows.map((row) => {
                    const d = String(row.date ?? '');
                    const p = d.split('-');
                    return p.length === 3 ? `${p[2]}/${p[1]}` : d;
                });
                const vals = rows.map((row) => Number(row.total ?? 0));
                new Chart(splitCanvas, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Split (R$)',
                                data: vals,
                                borderColor: 'rgb(16, 185, 129)',
                                backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                fill: true,
                                tension: 0.35,
                                borderWidth: 2,
                                pointRadius: 3,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { intersect: false, mode: 'index' },
                        plugins: {
                            legend: {
                                display: true,
                                labels: { color: '#334155', font: { size: 12 } },
                            },
                            tooltip: {
                                callbacks: {
                                    label(ctx) {
                                        const v = ctx.parsed.y;
                                        return ` ${ctx.dataset.label}: R$ ${Number(v).toFixed(2)}`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                grid: { color: 'rgba(148, 163, 184, 0.25)' },
                                ticks: { color: '#64748b', font: { size: 11 } },
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(148, 163, 184, 0.25)' },
                                ticks: { color: '#64748b', font: { size: 11 } },
                            },
                        },
                    },
                });
            }
        } catch {
            /* ignore chart parse errors */
        }
    }
}

export function initMerchantStandardPageCharts() {
    const el = document.getElementById('merchant-standard-charts-json');
    if (!el?.textContent) {
        return;
    }
    let data;
    try {
        data = JSON.parse(el.textContent);
    } catch {
        return;
    }
    if (!data?.revenueMonthly) {
        return;
    }
    const prefix = el.getAttribute('data-page-key') || 'page';
    const brand = getBrandFromCss();
    const [r, g, b] = hexToRgbTuple(brand);
    mountStandardFourCharts(brand, r, g, b, prefix, data);
}

export function initRelatoriosPageCharts() {
    const raw = parseJsonScript('relatorios-charts-json');
    if (!raw?.reportsByMonth?.labels?.length) {
        return;
    }
    const brand = getBrandFromCss();
    const [r, g, b] = hexToRgbTuple(brand);
    const mix = (a, alpha) => `rgba(${a[0]}, ${a[1]}, ${a[2]}, ${alpha})`;
    const brandRgb = [r, g, b];

    const c1 = document.getElementById('rel-chart-1');
    if (c1) {
        new Chart(c1, {
            type: 'bar',
            data: {
                labels: raw.reportsByMonth.labels,
                datasets: [
                    {
                        label: 'Relatórios gerados',
                        data: raw.reportsByMonth.values,
                        backgroundColor: `rgba(${r}, ${g}, ${b}, 0.72)`,
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#334155' } } },
                scales: {
                    x: { ticks: { color: '#64748b', font: { size: 11 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { color: '#64748b', stepSize: 1 } },
                },
            },
        });
    }

    const c2 = document.getElementById('rel-chart-2');
    if (c2 && raw.receitaReportsByMonth?.labels?.length) {
        new Chart(c2, {
            type: 'line',
            data: {
                labels: raw.receitaReportsByMonth.labels,
                datasets: [
                    {
                        label: 'Receita consolidada (R$)',
                        data: raw.receitaReportsByMonth.values,
                        borderColor: brand,
                        backgroundColor: mix(brandRgb, 0.12),
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.y;
                                return ` ${ctx.dataset.label}: R$ ${Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 })}`;
                            },
                        },
                    },
                },
                scales: {
                    y: { beginAtZero: true },
                },
            },
        });
    }

    const c3 = document.getElementById('rel-chart-3');
    if (c3 && raw.byTipo?.labels?.length) {
        const n = raw.byTipo.labels.length;
        const bg = [];
        for (let i = 0; i < n; i += 1) {
            bg.push(mix(brandRgb, 0.85 - (i / Math.max(n, 1)) * 0.5));
        }
        new Chart(c3, {
            type: 'doughnut',
            data: {
                labels: raw.byTipo.labels,
                datasets: [{ data: raw.byTipo.values, backgroundColor: bg, borderWidth: 2, borderColor: '#fff' }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '55%',
                plugins: { legend: { position: 'bottom', labels: { color: '#334155', font: { size: 11 } } } },
            },
        });
    }

    const c4 = document.getElementById('rel-chart-4');
    if (c4 && raw.byEscopo?.labels?.length) {
        const n = raw.byEscopo.labels.length;
        const bg = [];
        for (let i = 0; i < n; i += 1) {
            bg.push(mix(brandRgb, 0.7 - (i / Math.max(n, 1)) * 0.45));
        }
        new Chart(c4, {
            type: 'doughnut',
            data: {
                labels: raw.byEscopo.labels,
                datasets: [{ data: raw.byEscopo.values, backgroundColor: bg, borderWidth: 2, borderColor: '#fff' }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '55%',
                plugins: { legend: { position: 'bottom', labels: { color: '#334155', font: { size: 11 } } } },
            },
        });
    }

    const c5 = document.getElementById('rel-chart-5');
    if (c5 && raw.cobrancasInReports?.labels?.length) {
        new Chart(c5, {
            type: 'bar',
            data: {
                labels: raw.cobrancasInReports.labels,
                datasets: [
                    {
                        label: 'Cobranças (soma nos relatórios)',
                        data: raw.cobrancasInReports.values,
                        backgroundColor: 'rgba(16, 185, 129, 0.65)',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#334155' } } },
                scales: {
                    x: { ticks: { color: '#64748b', font: { size: 11 } } },
                    y: { beginAtZero: true },
                },
            },
        });
    }

    const c6 = document.getElementById('rel-chart-6');
    if (c6 && raw.valorAbertoReports?.labels?.length) {
        new Chart(c6, {
            type: 'line',
            data: {
                labels: raw.valorAbertoReports.labels,
                datasets: [
                    {
                        label: 'Valor em aberto (R$)',
                        data: raw.valorAbertoReports.values,
                        borderColor: 'rgb(244, 63, 94)',
                        backgroundColor: 'rgba(244, 63, 94, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.y;
                                return ` ${ctx.dataset.label}: R$ ${Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 })}`;
                            },
                        },
                    },
                },
                scales: { y: { beginAtZero: true } },
            },
        });
    }
}

export function initDashboardExtraCharts() {
    const raw = parseJsonScript('dashboard-extra-charts-payload');
    if (!raw?.newClients6m?.labels?.length) {
        return;
    }
    const brand = getBrandFromCss();
    const [r, g, b] = hexToRgbTuple(brand);
    const mix = (a, alpha) => `rgba(${a[0]}, ${a[1]}, ${a[2]}, ${alpha})`;
    const brandRgb = [r, g, b];

    const e1 = document.getElementById('chart-dashboard-extra-1');
    if (e1) {
        new Chart(e1, {
            type: 'bar',
            data: {
                labels: raw.newClients6m.labels,
                datasets: [
                    {
                        label: 'Novos clientes',
                        data: raw.newClients6m.values,
                        backgroundColor: `rgba(${r}, ${g}, ${b}, 0.72)`,
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: '#334155' } } },
                scales: {
                    x: { ticks: { color: '#64748b', font: { size: 11 } }, grid: { display: false } },
                    y: { beginAtZero: true, ticks: { stepSize: 1, color: '#64748b' } },
                },
            },
        });
    }

    const e2 = document.getElementById('chart-dashboard-extra-2');
    if (e2 && raw.clientsStatus?.labels?.length) {
        new Chart(e2, {
            type: 'doughnut',
            data: {
                labels: raw.clientsStatus.labels,
                datasets: [
                    {
                        data: raw.clientsStatus.values,
                        backgroundColor: [mix(brandRgb, 0.85), 'rgba(244, 63, 94, 0.75)'],
                        borderWidth: 2,
                        borderColor: '#fff',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#334155', font: { size: 12 } } },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed;
                                const total = ctx.dataset.data.reduce((s, x) => s + x, 0);
                                const pct = total ? ((v / total) * 100).toFixed(1) : '0';
                                return ` ${ctx.label}: ${v} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }
}

export function initProfileMerchantCharts() {
    const raw = parseJsonScript('profile-merchant-charts-payload');
    if (!raw?.newClients6m?.labels?.length) {
        return;
    }
    const brand = getBrandFromCss();
    const [r, g, b] = hexToRgbTuple(brand);
    const mix = (a, alpha) => `rgba(${a[0]}, ${a[1]}, ${a[2]}, ${alpha})`;
    const brandRgb = [r, g, b];

    const p1 = document.getElementById('profile-chart-1');
    if (p1) {
        new Chart(p1, {
            type: 'line',
            data: {
                labels: raw.newClients6m.labels,
                datasets: [
                    {
                        label: 'Novos clientes',
                        data: raw.newClients6m.values,
                        borderColor: brand,
                        backgroundColor: mix(brandRgb, 0.12),
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
            },
        });
    }

    const p2 = document.getElementById('profile-chart-2');
    if (p2 && raw.clientsStatus?.labels?.length) {
        new Chart(p2, {
            type: 'doughnut',
            data: {
                labels: raw.clientsStatus.labels,
                datasets: [
                    {
                        data: raw.clientsStatus.values,
                        backgroundColor: [mix(brandRgb, 0.85), 'rgba(244, 63, 94, 0.75)'],
                        borderWidth: 2,
                        borderColor: '#fff',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '55%',
                plugins: { legend: { position: 'bottom', labels: { color: '#334155' } } },
            },
        });
    }

    const p3 = document.getElementById('profile-chart-3');
    if (p3 && raw.topClientsByRevenue?.labels?.length) {
        new Chart(p3, {
            type: 'bar',
            data: {
                labels: raw.topClientsByRevenue.labels,
                datasets: [
                    {
                        label: 'Receita paga (R$)',
                        data: raw.topClientsByRevenue.values,
                        backgroundColor: `rgba(${r}, ${g}, ${b}, 0.65)`,
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const v = ctx.parsed.x;
                                return ` ${ctx.dataset.label}: R$ ${Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 })}`;
                            },
                        },
                    },
                },
                scales: { x: { beginAtZero: true } },
            },
        });
    }

    const p4 = document.getElementById('profile-chart-4');
    if (p4 && raw.chargesIssuedByMonth6?.labels?.length) {
        new Chart(p4, {
            type: 'bar',
            data: {
                labels: raw.chargesIssuedByMonth6.labels,
                datasets: [
                    {
                        label: 'Cobranças emitidas',
                        data: raw.chargesIssuedByMonth6.values,
                        backgroundColor: 'rgba(16, 185, 129, 0.6)',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } },
                },
            },
        });
    }
}
