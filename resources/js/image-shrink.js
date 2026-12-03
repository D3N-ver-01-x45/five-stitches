/**
 * Shrinks a photo in the browser before it is uploaded.
 *
 * Phone photos are often 3–10 MB, but PHP only accepts 2 MB per file by
 * default (upload_max_filesize) and drops the whole form above 8 MB
 * (post_max_size). Resizing here keeps uploads small and fast on mobile
 * data, whatever the server settings are.
 *
 * Returns the original file when it's already small, isn't an image the
 * browser can read, or anything goes wrong — the server still validates it.
 */
export async function shrinkImage(file, { maxSide = 1600, quality = 0.85, skipBelow = 1024 * 1024, keepPng = false } = {}) {
    if (!file || !file.type.startsWith('image/') || file.type === 'image/gif') {
        return file;
    }

    try {
        const bitmap = await loadImage(file);
        const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));

        if (scale === 1 && file.size <= skipBelow) {
            return file; // already small enough
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const ctx = canvas.getContext('2d');

        const type = keepPng && file.type === 'image/png' ? 'image/png' : 'image/jpeg';
        if (type === 'image/jpeg') {
            ctx.fillStyle = '#ffffff'; // transparent PNG areas become white, not black
            ctx.fillRect(0, 0, canvas.width, canvas.height);
        }
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, quality));
        if (!blob || blob.size >= file.size) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + (type === 'image/png' ? '.png' : '.jpg');

        return new File([blob], name, { type, lastModified: Date.now() });
    } catch {
        return file;
    }
}

function loadImage(file) {
    if ('createImageBitmap' in window) {
        // imageOrientation keeps phone photos the right way up
        return createImageBitmap(file, { imageOrientation: 'from-image' });
    }

    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = URL.createObjectURL(file);
    });
}

/**
 * Alpine helper for <input type="file">: shrinks the chosen photo, puts the
 * smaller file back into the input, and gives a preview URL.
 *
 *   x-on:change="preview = await $shrinkInto($event.target)"
 */
export async function shrinkInto(input, options = {}) {
    const file = input.files?.[0];
    if (!file) {
        return null;
    }

    const small = await shrinkImage(file, options);

    if (small !== file && typeof DataTransfer !== 'undefined') {
        const dt = new DataTransfer();
        dt.items.add(small);
        input.files = dt.files;
    }

    return URL.createObjectURL(input.files[0]);
}
