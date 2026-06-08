    </div><!-- /.container.main-content -->

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <span class="footer-brand">SPK Smartphone</span> &mdash; Metode AHP & TOPSIS</p>
        </div>
    </footer>

    <script src="bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // ======== Theme Toggle ========
    (function() {
        var html = document.documentElement;
        var btn = document.getElementById('themeToggle');
        var icon = document.getElementById('themeIcon');
        var label = document.getElementById('themeLabel');

        function applyTheme(theme) {
            html.setAttribute('data-theme', theme);
            localStorage.setItem('spk-theme', theme);
            if (theme === 'dark') {
                icon.innerHTML = '&#9790;';  // moon
                label.textContent = 'Dark';
            } else {
                icon.innerHTML = '&#9788;';  // sun
                label.textContent = 'Light';
            }
        }

        // Set initial state
        applyTheme(localStorage.getItem('spk-theme') || 'dark');

        if (btn) {
            btn.addEventListener('click', function() {
                var current = html.getAttribute('data-theme');
                applyTheme(current === 'dark' ? 'light' : 'dark');
            });
        }
    })();

    // ======== Toast Notification System ========
    function showToast(message, type) {
        type = type || 'success';
        var container = document.getElementById('toastContainer');
        if (!container) return;

        var iconMap = {
            success: '&#10003;',
            error: '&#10007;',
            warning: '&#9888;',
            info: '&#8505;'
        };

        var toast = document.createElement('div');
        toast.className = 'custom-toast toast-' + type;
        toast.innerHTML =
            '<span class="custom-toast-icon">' + (iconMap[type] || iconMap.info) + '</span>' +
            '<span class="custom-toast-message">' + message + '</span>' +
            '<button class="custom-toast-close" onclick="this.parentElement.remove()">&times;</button>';

        container.appendChild(toast);

        // Auto dismiss
        setTimeout(function() {
            toast.classList.add('toast-hiding');
            setTimeout(function() { toast.remove(); }, 300);
        }, 3500);
    }

    // Check URL params for toast messages
    (function() {
        var params = new URLSearchParams(window.location.search);
        var msg = params.get('toast');
        var type = params.get('ttype') || 'success';
        if (msg) {
            showToast(decodeURIComponent(msg), type);
            // Clean URL
            var url = new URL(window.location);
            url.searchParams.delete('toast');
            url.searchParams.delete('ttype');
            window.history.replaceState({}, '', url.pathname);
        }
    })();

    // ======== Scroll Animations ========
    document.addEventListener('DOMContentLoaded', function() {
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });

        document.querySelectorAll('.animate-on-scroll').forEach(function(el) {
            observer.observe(el);
        });

        setTimeout(function() {
            document.querySelectorAll('.animate-on-scroll').forEach(function(el) {
                var rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight) {
                    el.classList.add('visible');
                }
            });
        }, 100);
    });
    </script>
</body>

</html>