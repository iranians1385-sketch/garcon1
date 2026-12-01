{{-- Prevent theme FOUC: apply saved Garcon theme before first paint --}}
<script>
(function () {
    try {
        var saved = localStorage.getItem('theme');
        var theme = (saved === 'dark' || saved === 'light') ? saved : (document.documentElement.getAttribute('data-bs-theme') || 'dark');
        document.documentElement.setAttribute('data-bs-theme', theme);
        if (document.body) {
            document.body.setAttribute('data-bs-theme', theme);
        } else {
            document.addEventListener('DOMContentLoaded', function () {
                document.body && document.body.setAttribute('data-bs-theme', theme);
            });
        }
    } catch (e) {}
})();
</script>