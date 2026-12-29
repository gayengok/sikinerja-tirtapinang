(function () {
    'use strict';

    var dismissalKey = 'sikinerja-pwa-install-dismissed';
    var installedKey = 'sikinerja-pwa-installed';
    var deferredPrompt = null;
    var modal;
    var installButton;
    var laterButton;
    var instructions;

    function isInstalled() {
        return window.matchMedia('(display-mode: standalone)').matches ||
            window.navigator.standalone === true;
    }

    function isMobileDevice() {
        return window.matchMedia('(pointer: coarse)').matches;
    }

    function isIosSafari() {
        var userAgent = window.navigator.userAgent;
        var isIos = /iPhone|iPad|iPod/.test(userAgent) ||
            (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
        var isOtherIosBrowser = /CriOS|FxiOS|EdgiOS|OPiOS/.test(userAgent);

        return isIos && !isOtherIosBrowser && /Safari/.test(userAgent);
    }

    function readPreference(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (error) {
            console.warn('Preferensi instalasi SIKINERJA tidak dapat dibaca.');
            return null;
        }
    }

    function savePreference(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (error) {
            console.warn('Preferensi instalasi SIKINERJA tidak dapat disimpan.');
        }
    }

    function showPrompt() {
        if (document.documentElement.classList.contains('sikinerja-splash-active')) {
            document.addEventListener('sikinerja:splash-ended', () => showPrompt(), { once: true });
            return;
        }
        if (!modal || isInstalled() || readPreference(installedKey) === 'true' ||
            readPreference(dismissalKey) === 'true') {
            return;
        }

        modal.hidden = false;
        installButton.focus();
    }

    function closePrompt() {
        modal.hidden = true;
        instructions.hidden = true;
        installButton.textContent = 'Install Sekarang';
    }

    document.addEventListener('DOMContentLoaded', function () {
        modal = document.getElementById('pwaInstallPrompt');
        installButton = document.getElementById('pwaInstallNow');
        laterButton = document.getElementById('pwaInstallLater');
        instructions = document.getElementById('pwaInstallInstructions');

        if (!modal || !isMobileDevice() || isInstalled() ||
            readPreference(installedKey) === 'true' ||
            readPreference(dismissalKey) === 'true') {
            return;
        }

        if (isIosSafari()) {
            showPrompt();
        }

        installButton.addEventListener('click', async function () {
            if (isIosSafari()) {
                if (instructions.hidden) {
                    instructions.hidden = false;
                    installButton.textContent = 'Mengerti';
                } else {
                    closePrompt();
                }
                return;
            }

            if (!deferredPrompt) {
                return;
            }

            var promptEvent = deferredPrompt;
            deferredPrompt = null;
            installButton.disabled = true;

            try {
                await promptEvent.prompt();
                var choice = await promptEvent.userChoice;

                if (!choice || choice.outcome !== 'accepted') {
                    savePreference(dismissalKey, 'true');
                }

                closePrompt();
            } catch (error) {
                console.error('Prompt instalasi SIKINERJA gagal ditampilkan.', error);
            } finally {
                installButton.disabled = false;
            }
        });

        laterButton.addEventListener('click', function () {
            savePreference(dismissalKey, 'true');
            closePrompt();
        });
    });

    window.addEventListener('beforeinstallprompt', function (event) {
        if (!isMobileDevice() || isInstalled()) {
            return;
        }

        event.preventDefault();
        deferredPrompt = event;
        showPrompt();
    });

    window.addEventListener('appinstalled', function () {
        savePreference(installedKey, 'true');
        closePrompt();
    });
})();
