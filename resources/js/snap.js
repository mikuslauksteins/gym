import { to } from './url';

/** A phone photo is several MB: a 1280px JPEG is plenty to tell machines apart and uploads fast on gym wifi. */
async function shrink(file, side = 1280) {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, side / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();
    return new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));
}

const cookie = (name) => decodeURIComponent(document.cookie.split('; ').find((c) => c.startsWith(`${name}=`))?.slice(name.length + 1) ?? '');

/** Sends the photo and returns { status: 'match' | 'new' | 'none' | 'error' | 'busy', ... }. */
export async function identify(file) {
    try {
        const body = new FormData();
        body.append('photo', (await shrink(file).catch(() => null)) ?? file, 'machine.jpg');
        const res = await fetch(to('/exercises/identify'), {
            method: 'POST', body, credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN'), 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (res.status === 429) return { status: 'busy' };
        if (!res.ok && res.status !== 503) return { status: 'error' };
        return await res.json();
    } catch {
        return { status: 'error' };
    }
}
