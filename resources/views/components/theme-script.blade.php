<script>
    (() => {
        let stored = 'system';

        try {
            const saved = localStorage.getItem('theme');
            stored = ['light', 'dark', 'system'].includes(saved) ? saved : 'system';
        } catch (error) {
            stored = 'system';
        }

        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const dark = stored === 'dark' || (stored === 'system' && prefersDark);

        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.dataset.theme = stored;
    })();
</script>
