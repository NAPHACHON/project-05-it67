        </main>
    </div>
    
    <!-- Custom Scripts -->
    <script>
        // Highlight active sidebar link
        document.addEventListener('DOMContentLoaded', function() {
            const currentPath = window.location.pathname;
            const sidebarLinks = document.querySelectorAll('.sidebar-link');
            
            sidebarLinks.forEach(link => {
                if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href').split('?')[0])) {
                    link.classList.add('active');
                }
            });
        });
        
        // Confirm delete
        function confirmDelete(message = 'คุณต้องการลบข้อมูลนี้หรือไม่?') {
            return confirm(message);
        }
        
        // Format number input
        function formatNumber(input) {
            let value = input.value.replace(/[^0-9.]/g, '');
            if (value.split('.').length > 2) {
                value = value.replace(/\.+$/, '');
            }
            input.value = value;
        }
        
        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal');
                modals.forEach(modal => modal.classList.add('hidden'));
            }
        });
    </script>
</body>
</html>
