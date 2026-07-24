// Live word counter for the submission textarea
document.addEventListener('DOMContentLoaded', function () {
    const clearLoginAutofill = () => {
        document.querySelectorAll('[data-clear-login="true"]').forEach(input => {
            input.value = '';
        });
    };
    clearLoginAutofill();
    setTimeout(clearLoginAutofill, 100);
    setTimeout(clearLoginAutofill, 500);

    const textarea = document.getElementById('submission_text');
    const counter = document.getElementById('wordCount');
    if (textarea && counter) {
        const updateCount = () => {
            const words = textarea.value.trim().split(/\s+/).filter(Boolean);
            counter.textContent = words.length + ' words';
        };
        textarea.addEventListener('input', updateCount);
        updateCount();

        const fileInput = document.getElementById('submission_file');
        if (fileInput && window.FileReader) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file || !file.name.toLowerCase().endsWith('.txt')) return;

                const reader = new FileReader();
                reader.onload = () => {
                    textarea.value = reader.result || '';
                    updateCount();
                };
                reader.readAsText(file);
            });
        }
    }

    // Evidence Log: search by student name + filter by risk level
    const searchInput = document.getElementById('studentSearch');
    const pills = document.querySelectorAll('#filterPills .pill');
    const table = document.getElementById('resultsTable');

    if (table) {
        let activeFilter = 'all';

        function applyFilters() {
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach(row => {
                const names = row.getAttribute('data-names') || '';
                const level = row.getAttribute('data-level') || '';
                const matchesSearch = query === '' || names.includes(query);
                const matchesFilter = activeFilter === 'all' || level === activeFilter;
                row.classList.toggle('hidden-row', !(matchesSearch && matchesFilter));
            });
        }

        if (searchInput) searchInput.addEventListener('input', applyFilters);

        pills.forEach(pill => {
            pill.addEventListener('click', () => {
                pills.forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                activeFilter = pill.getAttribute('data-filter');
                applyFilters();
            });
        });
    }
});
