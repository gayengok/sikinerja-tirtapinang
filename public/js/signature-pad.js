document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll("[data-signature-pad]").forEach((canvas) => {
        const form = canvas.closest("form");
        const ctx = canvas.getContext("2d");
        const field = form.querySelector('[name="tanda_tangan"]');
        const clear = form.querySelector("[data-signature-clear]");
        let pointer = null;
        let drawn = false;
        ctx.strokeStyle = "#111827";
        ctx.lineWidth = 4;
        ctx.lineCap = "round";
        ctx.lineJoin = "round";
        const point = (e) => {
            const r = canvas.getBoundingClientRect();
            return [
                ((e.clientX - r.left) * canvas.width) / r.width,
                ((e.clientY - r.top) * canvas.height) / r.height,
            ];
        };
        canvas.addEventListener("pointerdown", (e) => {
            if (pointer !== null || e.button !== 0) return;
            e.preventDefault();
            pointer = e.pointerId;
            canvas.setPointerCapture(pointer);
            ctx.beginPath();
            ctx.moveTo(...point(e));
        });
        canvas.addEventListener("pointermove", (e) => {
            if (pointer !== e.pointerId) return;
            ctx.lineTo(...point(e));
            ctx.stroke();
            drawn = true;
        });
        const stop = (e) => {
            if (pointer === e.pointerId) pointer = null;
        };
        ["pointerup", "pointercancel", "lostpointercapture"].forEach((type) =>
            canvas.addEventListener(type, stop),
        );
        clear.addEventListener("click", () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            drawn = false;
            field.value = "";
            pointer = null;
        });
        form.addEventListener("submit", (e) => {
            if (!drawn || pointer !== null) {
                e.preventDefault();
                alert("Silakan buat tanda tangan terlebih dahulu.");
                return;
            }
            field.value = canvas.toDataURL("image/png");
        });
    });
});
