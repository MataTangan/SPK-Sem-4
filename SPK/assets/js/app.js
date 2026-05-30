(function () {
    const root = document.documentElement;

    function applyTheme(theme) {
        root.setAttribute('data-bs-theme', theme);
        localStorage.setItem('spk-theme', theme);
        document.querySelectorAll('[data-theme-toggle] i').forEach((icon) => {
            icon.className = theme === 'dark' ? 'bi bi-moon-stars' : 'bi bi-sun';
        });
    }

    applyTheme(localStorage.getItem('spk-theme') || 'dark');

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            applyTheme(next);
        });
    });

    const sidebar = document.getElementById('sidebar');
    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            sidebar?.classList.toggle('show');
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm || 'Lanjutkan aksi ini?')) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
        new bootstrap.Tooltip(element);
    });

    const revealItems = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });

        revealItems.forEach((item, index) => {
            item.style.transitionDelay = `${Math.min(index * 60, 360)}ms`;
            revealObserver.observe(item);
        });
    } else {
        revealItems.forEach((item) => item.classList.add('is-visible'));
    }

    const palette = ['#00D1FF', '#3B82F6', '#8B5CF6', '#32F5B8', '#FFB454', '#FF6B8A'];

    function chartDefaults() {
        const muted = getComputedStyle(document.documentElement).getPropertyValue('--muted').trim() || '#8fa4bf';
        const text = getComputedStyle(document.documentElement).getPropertyValue('--text').trim() || '#dfeaff';

        Chart.defaults.color = muted;
        Chart.defaults.borderColor = 'rgba(112, 202, 255, 0.13)';
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(7, 17, 31, 0.92)';
        Chart.defaults.plugins.tooltip.borderColor = 'rgba(0, 209, 255, 0.34)';
        Chart.defaults.plugins.tooltip.borderWidth = 1;
        Chart.defaults.plugins.tooltip.padding = 12;
        Chart.defaults.plugins.tooltip.titleColor = text;
        Chart.defaults.plugins.tooltip.bodyColor = muted;

        return { text, muted };
    }

    function gradient(canvas, from, to) {
        const ctx = canvas.getContext('2d');
        const fill = ctx.createLinearGradient(0, 0, 0, canvas.height || 260);
        fill.addColorStop(0, from);
        fill.addColorStop(1, to);
        return fill;
    }

    window.SPKCharts = {
        bar(id, labels, values, label) {
            const canvas = document.getElementById(id);
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }
            chartDefaults();

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [{
                        label,
                        data: values,
                        backgroundColor: gradient(canvas, 'rgba(0, 209, 255, 0.82)', 'rgba(59, 130, 246, 0.22)'),
                        borderColor: '#00D1FF',
                        borderWidth: 1,
                        borderRadius: 8,
                        hoverBackgroundColor: gradient(canvas, 'rgba(50, 245, 184, 0.82)', 'rgba(0, 209, 255, 0.25)'),
                    }],
                },
                options: {
                    responsive: true,
                    animation: { duration: 900, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { display: false },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(112, 202, 255, 0.11)' },
                            border: { display: false },
                        },
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { maxRotation: 0, autoSkip: true },
                        },
                    },
                },
            });
        },

        compare(id, labels, sawValues, topsisValues) {
            const canvas = document.getElementById(id);
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }
            chartDefaults();

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels,
                    datasets: [
                        {
                            label: 'SAW',
                            data: sawValues,
                            backgroundColor: gradient(canvas, 'rgba(0, 209, 255, 0.76)', 'rgba(59, 130, 246, 0.18)'),
                            borderColor: '#00D1FF',
                            borderWidth: 1,
                            borderRadius: 8,
                        },
                        {
                            label: 'TOPSIS',
                            data: topsisValues,
                            backgroundColor: gradient(canvas, 'rgba(50, 245, 184, 0.72)', 'rgba(139, 92, 246, 0.20)'),
                            borderColor: '#32F5B8',
                            borderWidth: 1,
                            borderRadius: 8,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    animation: { duration: 900, easing: 'easeOutQuart' },
                    plugins: {
                        legend: {
                            labels: { usePointStyle: true, pointStyle: 'circle' },
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(112, 202, 255, 0.11)' },
                            border: { display: false },
                        },
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { maxRotation: 0, autoSkip: true },
                        },
                    },
                },
            });
        },

        doughnut(id, labels, values) {
            const canvas = document.getElementById(id);
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }
            chartDefaults();

            new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels,
                    datasets: [{
                        data: values,
                        backgroundColor: palette,
                        borderWidth: 0,
                        hoverOffset: 7,
                    }],
                },
                options: {
                    responsive: true,
                    animation: { animateRotate: true, duration: 1000, easing: 'easeOutQuart' },
                    cutout: '68%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { usePointStyle: true, pointStyle: 'circle', padding: 16 },
                        },
                    },
                },
            });
        },

        radar(id, labels, values, label) {
            const canvas = document.getElementById(id);
            if (!canvas || typeof Chart === 'undefined') {
                return;
            }
            chartDefaults();

            new Chart(canvas, {
                type: 'radar',
                data: {
                    labels,
                    datasets: [{
                        label,
                        data: values,
                        fill: true,
                        backgroundColor: 'rgba(0, 209, 255, 0.16)',
                        borderColor: '#00D1FF',
                        pointBackgroundColor: '#32F5B8',
                        pointBorderColor: '#07111F',
                        pointHoverBackgroundColor: '#FFFFFF',
                        pointHoverBorderColor: '#00D1FF',
                    }],
                },
                options: {
                    responsive: true,
                    animation: { duration: 950, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { display: false },
                    },
                    scales: {
                        r: {
                            min: 0,
                            max: 100,
                            ticks: {
                                display: false,
                                stepSize: 25,
                            },
                            angleLines: { color: 'rgba(112, 202, 255, 0.18)' },
                            grid: { color: 'rgba(112, 202, 255, 0.14)' },
                            pointLabels: {
                                color: '#8fa4bf',
                                font: { weight: 800 },
                            },
                        },
                    },
                },
            });
        },
    };
})();
