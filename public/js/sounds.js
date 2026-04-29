(function () {
    const soundMap = {
        notification: '/sounds/notification.mp3',
        alert: '/sounds/alert.mp3',
        warning: '/sounds/warning.mp3',
        success: '/sounds/success.mp3',
        error: '/sounds/error.mp3',
        cash_register: '/sounds/cash-register.mp3',
    };

    function playSound(name, volume) {
        const src = soundMap[name];
        if (!src) {
            console.warn('[Sound] unknown sound:', name);
            return;
        }

        const audio = new Audio(src);
        // If volume is not provided, use default 0.7, but for cash_register we can force higher if needed from caller
        audio.volume = typeof volume === 'number' ? Math.max(0, Math.min(1, volume)) : 0.7;
        audio.play().catch(function (err) {
            console.warn('[Sound] playback blocked or failed:', err);
        });
    }

    window.Unnicapay = window.Unnicapay || {};
    window.Unnicapay.playSound = playSound;
    window.Unnicapay.sounds = soundMap;

    // Request notification permission on load
    if ('Notification' in window && Notification.permission === 'default') {
        document.addEventListener('click', function() {
            Notification.requestPermission();
        }, { once: true });
    }
})();
