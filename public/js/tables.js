// Search, sorting and pages in the browser for lists that are complete on the page.
// Lists the server cuts into pages keep the server's own search and pager, so nothing is hidden from a search.
(() => {
  if (!window.jQuery?.fn?.dataTable) return;
  const words = JSON.parse(document.currentScript.dataset.words);
  const months = 'jan feb mar apr may jun jul aug sep oct nov dec'.split(' ');
  const bangla = ['জানু', 'ফেব', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগ', 'সেপ', 'অক্টো', 'নভে', 'ডিসে'];
  const plain = (html) => String(html).replace(/<[^>]*>/g, ' ').replace(/[০-৯]/g, (d) => '০১২৩৪৫৬৭৮৯'.indexOf(d)).replace(/\s+/g, ' ').trim();
  const day = (text) => {
    const m = /^(\d{1,2}) ([^\s\d,]+),?(?:.*?\b(20\d\d))?/.exec(text);
    if (!m) return null;
    let month = months.indexOf(m[2].slice(0, 3).toLowerCase());
    if (month < 0) month = bangla.findIndex((name) => m[2].startsWith(name));
    if (month < 0) return null;
    const time = /(\d{1,2}):(\d{2})/.exec(text);
    return Date.UTC(m[3] || new Date().getFullYear(), month, m[1], time?.[1] || 0, time?.[2] || 0);
  };
  const number = (text) => (/^-?৳?[\d,]+(\.\d+)?\s?%?$/.test(text) ? parseFloat(text.replace(/[৳,%\s]/g, '')) : null);
  const types = jQuery.fn.dataTable.ext.type;
  for (const [name, parse] of [['pms-day', day], ['pms-number', number]]) {
    types.detect.unshift((value) => { const t = plain(value); return t === '—' || t === '' || parse(t) !== null ? name : null; });
    types.order[`${name}-pre`] = (value) => parse(plain(value)) ?? -Infinity;
  }
  // An empty column fits every type; plain text order is right for it.
  jQuery.fn.dataTable.ext.errMode = 'none';

  document.querySelectorAll('.card > .scroll > table.table').forEach((table) => {
    const card = table.closest('.card');
    const rows = table.tBodies[0]?.rows ?? [];
    if (!table.tHead || rows.length < 2 || table.querySelector('.none, tbody [colspan], tfoot') || card.querySelector('.pager') || table.closest('form')) return;
    const heads = [...table.tHead.rows[0].cells];
    if ([...rows].some((row) => row.cells.length !== heads.length)) return;
    jQuery(table).DataTable({
      order: [],
      pageLength: 10,
      autoWidth: false,
      dom: `<"line between"l${card.querySelector('.filters') ? '' : 'f'}>t<"line between"ip>`,
      columnDefs: [{ orderable: false, targets: heads.flatMap((th, i) => (th.textContent.trim() ? [] : [i])) }],
      language: { lengthMenu: words.show, search: words.search, info: words.info, infoEmpty: '', infoFiltered: '', zeroRecords: words.none, paginate: { previous: words.previous, next: words.next } },
    });
  });
})();
