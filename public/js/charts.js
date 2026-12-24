// Charts in the theme's colours. The page gives the numbers in data-chart.
(() => {
  if (!window.ApexCharts) return;
  const css = (name) => getComputedStyle(document.body).getPropertyValue(name).trim();
  const taka = (n) => `৳${Math.round(n).toLocaleString('en-IN')}`;
  const drawn = [];
  const draw = () => {
    drawn.splice(0).forEach((chart) => chart.destroy());
    document.querySelectorAll('[data-chart]').forEach((box) => {
      const data = JSON.parse(box.dataset.chart);
      const base = {
        chart: { height: 300, fontFamily: css('--body-font'), background: 'transparent', toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches } },
        theme: { mode: document.documentElement.dataset.bsTheme === 'dark' ? 'dark' : 'light' },
        colors: [css('--primary-color'), css('--accent-color'), css('--theme-color3'), css('--theme-color2'), css('--theme-color5'), css('--theme-color6')],
        dataLabels: { enabled: false },
        legend: { position: 'bottom' },
        grid: { borderColor: css('--bs-border-color') },
      };
      let options;
      if (data.kind === 'share') {
        options = { ...base, chart: { ...base.chart, type: 'donut' }, labels: data.labels, series: data.values };
      } else {
        const series = [];
        const yaxis = [];
        if (data.bars) { series.push({ ...data.bars, type: 'column' }); yaxis.push({ title: { text: data.bars.name }, min: 0, forceNiceScale: true, labels: { formatter: (v) => String(Math.round(v)) } }); }
        if (data.line) { series.push({ ...data.line, type: 'line' }); yaxis.push({ opposite: !!data.bars, title: { text: data.line.name }, min: 0, labels: { formatter: taka } }); }
        options = { ...base, chart: { ...base.chart, type: 'line' }, series, yaxis, stroke: { width: series.map((s) => (s.type === 'line' ? 4 : 0)) }, labels: data.labels, xaxis: { type: 'category', labels: { rotate: -45, hideOverlappingLabels: true } }, plotOptions: { bar: { columnWidth: '60%' } } };
      }
      const chart = new ApexCharts(box, options);
      chart.render();
      drawn.push(chart);
    });
  };
  draw();
  document.addEventListener('look-changed', draw);
})();
