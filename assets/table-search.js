// Lightweight table search utility
// Usage: attachTableSearch('search-input-id', '#table-selector');
function attachTableSearch(inputId, tableSelector) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const table = document.querySelector(tableSelector);
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tbody tr'));

    input.addEventListener('input', function () {
        const q = input.value.trim().toLowerCase();
        if (!q) {
            rows.forEach(r => r.style.display = '');
            return;
        }

        rows.forEach(row => {
            const text = row.textContent.replace(/\s+/g, ' ').toLowerCase();
            row.style.display = text.indexOf(q) !== -1 ? '' : 'none';
        });
    });
}

// Auto-initialize any inputs with data-table-target attribute
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[data-table-target]').forEach(input => {
        const target = input.getAttribute('data-table-target');
        attachTableSearch(input.id, target);
    });
});
