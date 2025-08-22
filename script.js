document.addEventListener('DOMContentLoaded', function() {
    // Form submission handling
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
            }
        });
    });
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
    
    // Prevent double clock-in/out
    const clockInBtn = document.querySelector('button[name="clock_in"]');
    const clockOutBtn = document.querySelector('button[name="clock_out"]');
    
    if (clockInBtn) {
        clockInBtn.addEventListener('click', function() {
            this.disabled = true;
            this.innerHTML = '<span class="spinner"></span> Clocking In...';
        });
    }
    
    if (clockOutBtn) {
        clockOutBtn.addEventListener('click', function() {
            this.disabled = true;
            this.innerHTML = '<span class="spinner"></span> Clocking Out...';
        });
    }
    
    // Initialize tab functionality if tabs exist
    if (document.querySelector('.tabs')) {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const tabId = this.getAttribute('data-tab');
                
                // Update active tab button
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Update active tab content
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                    if (content.id === tabId) {
                        content.classList.add('active');
                    }
                });
            });
        });
    }
    
    // Confirm before rejecting requests
    document.querySelectorAll('button[name="reject_leave"], button[name="reject_overtime"]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            const response = this.closest('form').querySelector('textarea[name="response"]').value;
            if (!response || !confirm('Are you sure you want to reject this request?')) {
                e.preventDefault();
                if (!response) {
                    alert('Please provide a reason for rejection');
                }
            }
        });
    });
    
    // Real-time clock for headers
    function updateClock() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        const dateString = now.toLocaleDateString('en-US', { 
            weekday: 'long', 
            month: 'long', 
            day: 'numeric' 
        });
        
        document.querySelectorAll('.current-date').forEach(el => {
            el.textContent = `${dateString} • ${timeString}`;
        });
    }
    
    updateClock();
    setInterval(updateClock, 60000);
    
    // Enhance date inputs with flatpickr if available
    if (typeof flatpickr !== 'undefined') {
        document.querySelectorAll('input[type="date"]').forEach(input => {
            flatpickr(input, {
                dateFormat: 'Y-m-d',
                minDate: 'today',
                disableMobile: true
            });
        });
    }
});