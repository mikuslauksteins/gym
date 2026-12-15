/**
 * The app can live at the root of a domain or under a folder such as /gym.
 * The server sends that folder as the shared prop `base`; every address goes through `to`.
 */
let base = '';

export const setBase = (value) => (base = (value ?? '').replace(/\/$/, ''));
export const to = (path) => base + path;
/** An address as the app sees it, without the folder: "/gym/exercises?x" → "/exercises" */
export const appPath = (url) => url.split('?')[0].slice(url.startsWith(base) ? base.length : 0) || '/';
