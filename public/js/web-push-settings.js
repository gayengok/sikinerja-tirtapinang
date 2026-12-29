(() => {
    const settings = document.querySelector(".web-push-settings");
    const prompt = document.getElementById("webPushPrompt");
    const root = settings || prompt;

    if (!root || root.dataset.configured !== "1") return;

    const toggle = settings?.querySelector("#webPushPreference");
    const message = settings?.querySelector(".web-push-device-status");
    const allow = prompt?.querySelector("[data-push-allow]");
    const later = prompt?.querySelector("[data-push-later]");
    const feedback = prompt?.querySelector("[data-push-feedback]");
    const shownKey = "sikinerja.web-push-prompt-session";
    const token = prompt?.dataset.promptToken;

    let registration;
    let active = false;
    let serverRegistered = false;
    let busy = false;
    let checked = false;
    let promptMode = "activate";
    let shown = false;

    const supported =
        window.isSecureContext &&
        "serviceWorker" in navigator &&
        "PushManager" in window &&
        "Notification" in window;

    const isIos =
        /iPhone|iPad|iPod/.test(navigator.userAgent) ||
        (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);

    const standalone =
        window.matchMedia("(display-mode: standalone)").matches ||
        navigator.standalone === true;

    const deniedMessage =
        "Izin notifikasi diblokir. Aktifkan kembali melalui pengaturan browser atau perangkat Anda.";

    function alreadyShown() {
        if (!prompt) return true;
        if (shown) return true;
        try { return sessionStorage.getItem(shownKey) === token; } catch {}
        return false;
    }

    function markShown() {
        shown = true;

        if (!token) return;

        try { sessionStorage.setItem(shownKey, token); } catch {}
    }

    function display(text = "") {
        if (toggle) {
            toggle.checked = active;
            toggle.disabled = busy || !registration || !checked;
            toggle.setAttribute("aria-busy", busy ? "true" : "false");
        }

        if (message) {
            message.hidden = !text;
            message.textContent = text;
        }

        if (feedback) {
            feedback.hidden = !text;
            feedback.textContent = text;
        }

        if (allow) {
            allow.disabled = busy || (promptMode === "activate" && !checked);
        }

        if (later) {
            later.disabled = busy;
        }
    }

    function closePrompt() {
        if (!prompt) return;

        if (typeof prompt.close === "function") {
            if (prompt.open) prompt.close();
        } else {
            prompt.removeAttribute("open");
        }
    }

    function showPrompt(mode, text = "") {
        if (document.documentElement.classList.contains('sikinerja-splash-active')) {
            document.addEventListener('sikinerja:splash-ended', () => showPrompt(mode, text), { once: true });
            return;
        }
        if (alreadyShown() || active || prompt.open) return;

        if (
            document.querySelector(
                "dialog[open], #pwaInstallPrompt:not([hidden])",
            )
        ) {
            return;
        }

        promptMode = mode;
        allow.hidden = mode !== "activate";
        later.hidden = false;
        later.textContent = "Nanti Saja";

        display(text);

        if (typeof prompt.showModal === "function") {
            prompt.showModal();
        } else {
            prompt.setAttribute("open", "");
        }

        shown = true;
    }

    function showSuccessPrompt() {
        if (!prompt) return;

        promptMode = "help";

        prompt.querySelector("#webPushPromptTitle").textContent =
            "Notifikasi Berhasil!";

        prompt.querySelector("#webPushPromptDescription").textContent =
            "Notifikasi sudah aktif di perangkat Anda.";

        const icon = prompt.querySelector(".web-push-prompt-icon");

        if (icon) {
            icon.style.backgroundColor = "#dcfce7";
            icon.style.color = "#168347";

            const symbol = icon.querySelector("i");

            if (symbol) {
                symbol.className = "fa-solid fa-circle-check";
            }
        }

        allow.hidden = true;
        later.hidden = true;

        display();

        window.setTimeout(closePrompt, 1500);
    }

    async function request(path, method = "POST", body = {}) {
        const response = await fetch(root.dataset[path], {
            method,
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
                "X-CSRF-TOKEN": root.dataset.csrf,
            },
            body: JSON.stringify(body),
        });

        if (!response.ok) {
            const data = await response.json().catch(() => ({}));

            const text =
                response.status === 429
                    ? "Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi."
                    : Object.values(data.errors || {}).flat()[0] ||
                      data.message ||
                      "Permintaan belum berhasil. Coba lagi.";

            throw new Error(text);
        }

        return response.json();
    }

    function publicKey() {
        const key = root.dataset.publicKey;
        const padded = key + "=".repeat((4 - (key.length % 4)) % 4);

        return Uint8Array.from(
            atob(padded.replace(/-/g, "+").replace(/_/g, "/")),
            (c) => c.charCodeAt(0),
        );
    }

    function matchesKey(subscription, key) {
        if (!subscription) return true;

        const existing = new Uint8Array(
            subscription.options?.applicationServerKey || [],
        );

        return (
            !existing.length ||
            (existing.length === key.length &&
                existing.every((byte, i) => byte === key[i]))
        );
    }

    async function refresh() {
        if (!settings && alreadyShown()) return;

        if (!supported || (isIos && !standalone)) {
            const text =
                isIos && !standalone
                    ? "Tambahkan SIKINERJA ke Layar Utama melalui menu Bagikan, lalu buka dari ikon aplikasi untuk mengaktifkan notifikasi."
                    : "Browser atau perangkat ini belum mendukung Web Push. Gunakan browser yang mendukung HTTPS dan notifikasi.";

            display(text);
            showPrompt("help", text);

            return;
        }

        busy = true;
        display();

        try {
            await navigator.serviceWorker.register(root.dataset.worker, {
                scope: "/",
            });

            registration = await Promise.race([
                navigator.serviceWorker.ready,

                new Promise((_, reject) => {
                    setTimeout(
                        () =>
                            reject(
                                new Error(
                                    "Service worker belum siap. Muat ulang halaman.",
                                ),
                            ),
                        12000,
                    );
                }),
            ]);

            const subscription =
                await registration.pushManager.getSubscription();

            const data = await request("status", "POST", {
                endpoint: subscription?.endpoint || null,
            });

            serverRegistered = !!data.registered;

            active = !!(
                data.enabled &&
                serverRegistered &&
                Notification.permission === "granted" &&
                matchesKey(subscription, publicKey())
            );

            checked = true;
            busy = false;

            const text =
                Notification.permission === "denied" ? deniedMessage : "";

            display(text);

            if (active) {
                markShown();
            } else if (Notification.permission === "denied") {
                showPrompt("help", text);
            } else {
                showPrompt("activate");
            }
        } catch (error) {
            busy = false;

            display(
                error.message ||
                    "Pengaturan perangkat belum dapat diperiksa. Muat ulang halaman.",
            );
        }
    }

    async function updateDevice(turnOn) {
        if (busy || !registration || !checked) return;

        busy = true;
        display();

        let text = "";

        try {
            if (!turnOn) {
                await request("unsubscribe", "DELETE");

                serverRegistered = false;
                active = false;

                const subscription =
                    await registration.pushManager.getSubscription();

                if (subscription) {
                    await subscription.unsubscribe().catch(() => {});
                }

                markShown();
            } else {
                const permission =
                    Notification.permission === "granted"
                        ? "granted"
                        : await Notification.requestPermission();

                if (permission !== "granted") {
                    text =
                        permission === "denied"
                            ? deniedMessage
                            : "Izinkan notifikasi untuk mengaktifkannya pada perangkat ini.";
                } else {
                    let subscription =
                        await registration.pushManager.getSubscription();

                    const key = publicKey();

                    if (subscription && !matchesKey(subscription, key)) {
                        await subscription.unsubscribe();

                        subscription = null;
                        serverRegistered = false;
                    }

                    const created = !subscription;

                    subscription ||= await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: key,
                    });

                    try {
                        const data = await request(
                            "subscribe",
                            "POST",
                            subscription.toJSON(),
                        );

                        serverRegistered = !!data.registered;
                        active = !!(data.registered && data.enabled);

                        if (active) markShown();
                    } catch (error) {
                        if (created || !serverRegistered) {
                            await subscription.unsubscribe().catch(() => {});
                        }

                        throw error;
                    }
                }
            }
        } catch (error) {
            text = error.message || "Pengaturan notifikasi belum berhasil.";
        } finally {
            busy = false;
            display(text);
        }
    }

    toggle?.addEventListener("change", () => {
        updateDevice(toggle.checked);
    });

    allow?.addEventListener("click", async () => {
        await updateDevice(true);

        if (active) {
            showSuccessPrompt();
        } else if (supported && Notification.permission === "denied") {
            promptMode = "help";

            allow.hidden = true;
            later.hidden = false;
            later.textContent = "Nanti Saja";

            display(deniedMessage);
        }
    });

    later?.addEventListener("click", () => { markShown(); closePrompt(); });

    prompt?.addEventListener("cancel", (event) => {
        if (busy) event.preventDefault(); else markShown();
    });

    refresh();
})();

(() => {
    const input=document.getElementById('weatherPushLocation');
    if(!input)return;
    const key='sikinerja.weather-location:'+input.dataset.account;
    try{input.checked=localStorage.getItem(key)==='1'}catch{}
    input.addEventListener('change',async()=>{
        const hint=document.getElementById('weatherPushLocationHint');
        try {
            if(input.checked){
                localStorage.setItem(key,'1');
                hint.textContent='Aktif. Buka dashboard dan izinkan lokasi agar cuaca perangkat diperbarui.';
            }else{
                localStorage.removeItem(key);
                const r=await fetch(input.dataset.url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':input.dataset.csrf},body:JSON.stringify({enabled:false})});
                if(!r.ok)throw Error();
                hint.textContent='Cuaca menggunakan lokasi kantor.';
            }
        }catch{hint.textContent='Preferensi belum sepenuhnya diperbarui. Lokasi sebelumnya kedaluwarsa maksimal dua jam.'}
    });
})();
