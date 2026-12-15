import { grouped, split, stackStep, typeOf, fieldsOf } from './equipment';
import { useText } from './i18n';

/** Sets and drawings in words, in the current language. */
export function useDescribe() {
    const { t, num } = useText();

    /** One set, as separate pieces: ["20 min", "pretestība 6", "8,4 km"] or ["8 × 60 kg"] */
    const pieces = (set, kind) => {
        if (typeOf(kind) === 'cardio') {
            return [
                `${set.minutes}\u00a0min`,
                kind === 'run' ? `${t.value.inclineWord.toLowerCase()}\u00a0${num(set.level)}\u00a0%` : `${t.value.level.toLowerCase()}\u00a0${num(set.level)}`,
                set.distance ? `${num(set.distance)}\u00a0km` : '',
            ].filter(Boolean);
        }
        if (typeOf(kind) === 'body') return [set.weight ? `${set.reps} + ${num(set.weight)}\u00a0kg` : `${set.reps}`];
        return [`${set.reps} × ${num(set.weight)} kg`];
    };
    const one = (set, kind) => pieces(set, kind).join(', ');

    /** All sets on one line: "8 × 60, 8 × 60, 7 × 60 kg" */
    const line = (sets, kind) => typeOf(kind) === 'weight'
        ? sets.map((s) => `${s.reps} × ${num(s.weight)}`).join(', ') + ' kg'
        : sets.map((s) => one(s, kind)).join(', ');

    /** What the drawing means: a label, the number and a note */
    const words = (kind, n) => {
        const w = t.value;
        if (kind === 'bar') {
            if (n < 20) return ['', `${num(n)} kg`, w.lightBar];
            const plates = split((n - 20) / 2);
            return plates.length ? [w.eachSide, grouped(plates, num), w.bar20] : ['', w.emptyBar, '20 kg'];
        }
        if (kind === 'pair') return [w.eachHand, `${num(n)} kg`, ''];
        if (kind === 'rope' || kind === 'lat' || kind === 'machine') {
            const step = stackStep(n);
            return [w.pinAt, `${num(n)} kg`, n % step ? '' : w.stackPlates(n / step, step)];
        }
        if (kind === 'press') {
            const plates = split(n / 2);
            return plates.length ? [w.eachSide, grouped(plates, num), ''] : ['', w.emptySled, ''];
        }
        if (typeOf(kind) === 'body') return [w.bodyweight, n ? `+ ${num(n)} kg` : w.noExtra, ''];
        return kind === 'run' ? [w.inclineWord, `${num(n)} %`, ''] : [w.level, `${num(n)} ${w.of} ${fieldsOf(kind)[1][3]}`, ''];
    };

    const label = (field, kind) => {
        const w = t.value;
        if (field === 'weight') return kind === 'pair' ? w.perHand : typeOf(kind) === 'body' ? w.extra : w.weight;
        if (field === 'level') return kind === 'run' ? w.incline : w.level;
        return w[field];
    };

    return { pieces, one, line, words, label };
}

/** The same order as the server: heavier first, then more reps; cardio by distance, then time. */
export function beats(a, b, kind) {
    const [first, second] = typeOf(kind) === 'cardio' ? ['distance', 'minutes'] : ['weight', 'reps'];
    const x = (a[first] ?? 0) - (b[first] ?? 0);
    return x > 0 || (x === 0 && a[second] > b[second]);
}
export const topSet = (sets, kind) => sets.reduce((m, s) => (!m || beats(s, m, kind) ? s : m), null);
