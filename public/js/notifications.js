(function () {
    function notify(type, message, options) {
        const detail = { type: type || 'info', message: message || '', options: options || {} };
        window.dispatchEvent(new CustomEvent('unnicapay:notify', { detail }));
        
        // Play sound based on notification type
        if (window.Unnicapay && window.Unnicapay.playSound) {
            if (type === 'invoice_paid') {
                // Special sound for paid invoices: cash register, high volume
                window.Unnicapay.playSound('cash_register', 1.0);
            } else {
                // Default notification sound for others
                window.Unnicapay.playSound('notification', 0.6);
            }
        }

        // Show browser notification if permitted and tab is hidden
        if (Notification.permission === 'granted' && document.hidden) {
            new Notification('UnnicaPay: ' + (options.title || 'Nova Notificação'), {
                body: message,
                icon: '/images/Logo UnnicaPay com escudo e checkmark.png'
            });
        }

        if (window.console && message) {
            console.log('[Notify]', detail.type.toUpperCase(), message);
        }
    }

    window.Unnicapay = window.Unnicapay || {};
    window.Unnicapay.notify = notify;
})();
