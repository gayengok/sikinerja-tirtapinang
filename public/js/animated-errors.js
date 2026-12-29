(() => {
    const seconds = document.getElementById('expiredSeconds');
    const login = document.getElementById('expiredLogin');

    if (!seconds || !login) return;

    const end = Date.now() + 5000;
    let navigating = false;
    let timer;

    function redirect() {
        if (navigating) return;
        navigating = true;
        clearInterval(timer);
        window.location.replace(login.href);
    }

    function tick() {
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        seconds.textContent = left;
        if (!left) redirect();
    }

    login.addEventListener('click', event => {
        event.preventDefault();
        redirect();
    });

    timer = setInterval(tick, 100);
    tick();
})();
