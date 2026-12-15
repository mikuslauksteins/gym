/** "spiesana" finds "Spiešana": nobody types long marks between two sets. */
export const fold = (s) => s.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
export const matches = (query, ...texts) => fold(texts.filter(Boolean).join(' ')).includes(fold(query.trim()));
