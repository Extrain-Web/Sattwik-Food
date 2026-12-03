{{--
    Shrinks big photos in the browser before an admin form is sent.

    Shared hosting (cPanel) usually allows only 2 MB per file and 8 MB per form, so a phone
    photo (3–8 MB) was rejected ("failed to upload") or the whole form was lost (413). Here every
    JPEG/PNG/WebP over the limit is scaled to at most 2000 px and re-encoded (about 200–500 KB)
    just before the form submits. The server then optimises it again (ImageOptimizer).
    GIFs, SVGs and videos are left alone.
--}}
<script>
(() => {
    const MAX_BYTES = 1.5 * 1024 * 1024; // anything bigger is shrunk
    const MAX_EDGE = 2000;               // px, longest side
    const QUALITY = 0.85;
    const SHRINKABLE = ['image/jpeg', 'image/png', 'image/webp'];

    const needsShrink = (file) => SHRINKABLE.includes(file.type) && file.size > MAX_BYTES;

    const toBlob = (canvas, type) => new Promise((resolve) => canvas.toBlob(resolve, type, QUALITY));

    async function shrink(file) {
        try {
            const bitmap = await createImageBitmap(file);
            const scale = Math.min(1, MAX_EDGE / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));
            canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            bitmap.close?.();

            // WebP keeps PNG transparency; browsers that cannot write WebP fall back to JPEG.
            let blob = await toBlob(canvas, 'image/webp');
            if (!blob || blob.type !== 'image/webp') blob = await toBlob(canvas, 'image/jpeg');
            if (!blob || blob.size >= file.size) return file;

            const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
            const name = file.name.replace(/\.[^.]+$/, '') + '.' + ext;
            return new File([blob], name, { type: blob.type, lastModified: Date.now() });
        } catch (e) {
            console.warn('Image shrink skipped', file.name, e);
            return file;
        }
    }

    function overlay(show) {
        let el = document.getElementById('sf-shrink-overlay');
        if (!show) { el?.remove(); return; }
        if (el) return;
        el = document.createElement('div');
        el.id = 'sf-shrink-overlay';
        el.setAttribute('role', 'status');
        el.style.cssText = 'position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.35)';
        el.innerHTML = '<div style="background:#fff;border-radius:12px;padding:18px 24px;font:600 15px system-ui,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.2)">ছবি ছোট করা হচ্ছে… একটু অপেক্ষা করুন</div>';
        document.body.appendChild(el);
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.sfShrunk === '1') return;
        if (typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') return;

        const inputs = Array.from(form.querySelectorAll('input[type="file"]'))
            .filter((input) => !input.disabled && Array.from(input.files || []).some(needsShrink));
        if (!inputs.length) return;

        // Hold this submit, shrink, then send the form again with the smaller files.
        event.preventDefault();
        event.stopPropagation();
        const submitter = event.submitter;
        overlay(true);

        for (const input of inputs) {
            const dt = new DataTransfer();
            for (const file of Array.from(input.files)) {
                dt.items.add(needsShrink(file) ? await shrink(file) : file);
            }
            input.files = dt.files;
        }

        overlay(false);
        form.dataset.sfShrunk = '1';
        if (submitter && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
        // Allow another try if the browser kept the page (e.g. HTML5 validation stopped it).
        setTimeout(() => { delete form.dataset.sfShrunk; }, 1000);
    }, true);
})();
</script>
