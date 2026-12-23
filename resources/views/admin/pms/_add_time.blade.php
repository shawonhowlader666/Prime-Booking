<script>
    // 31 January plus one month is the last day of February, not 3 March.
    window.pmsAddTime = (from, months, days) => {
        const [y, m, d] = from.split('-').map(Number), last = new Date(Date.UTC(y, m + months, 0)).getUTCDate();
        return new Date(Date.UTC(y, m - 1 + months, Math.min(d, last) + days)).toISOString().slice(0, 10);
    };
</script>
