import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const solo = (n) => n % 10 === 1 && n % 100 !== 11;

const text = {
    lv: {
        app: 'Treniņi',
        skip: 'Uz saturu',
        nav: { home: 'Kalendārs', exercises: 'Vingrinājumi', routines: 'Programmas', profile: 'Profils', label: 'Galvenā izvēlne' },
        months: ['janvāris', 'februāris', 'marts', 'aprīlis', 'maijs', 'jūnijs', 'jūlijs', 'augusts', 'septembris', 'oktobris', 'novembris', 'decembris'],
        monthsIn: ['janvārī', 'februārī', 'martā', 'aprīlī', 'maijā', 'jūnijā', 'jūlijā', 'augustā', 'septembrī', 'oktobrī', 'novembrī', 'decembrī'],
        weekdays: ['pirmdiena', 'otrdiena', 'trešdiena', 'ceturtdiena', 'piektdiena', 'sestdiena', 'svētdiena'],
        weekdayLetters: ['P', 'O', 'T', 'C', 'P', 'S', 'Sv'],
        trainedNow: (n) => n === 0 ? 'Šomēnes vēl nav treniņu' : `Šomēnes trenējies ${n} ${solo(n) ? 'dienu' : 'dienas'}`,
        trainedThen: (n) => n === 0 ? 'Nav pierakstītu treniņu' : `Trenējies ${n} ${solo(n) ? 'dienu' : 'dienas'}`,
        wholeMonth: 'Viss mēnesis', twoWeeks: 'Divas nedēļas', prevMonth: 'Iepriekšējais mēnesis', nextMonth: 'Nākamais mēnesis', thisMonth: 'Uz šo mēnesi',
        openHint: 'Gaišos skapīšus var atvērt.', nothingLogged: 'nav pierakstu',
        today: 'Šodien', todayIs: 'šodien', thatDay: 'Šajā dienā', change: 'Mainīt', add: 'Pievienot vingrinājumu', freeWorkout: 'Brīvs treniņš',
        privacy: 'Savus treniņus redzi tikai tu.', logout: 'Izrakstīties',
        last: 'Pagājušajā reizē', first: 'Pirmā reize',
        reps: 'Atkārtojumi', weight: 'Svars, kg', perHand: 'Svars rokā, kg', extra: 'Papildu svars, kg', minutes: 'Laiks, min', level: 'Pretestība', incline: 'Slīpums, %', distance: 'Distance, km',
        inclineWord: 'Slīpums', less: 'Mazāk', more: 'Vairāk',
        saveSet: 'Saglabāt piegājienu', save: 'Saglabāt', saveChanges: 'Saglabāt izmaiņas', saved: 'Saglabāts', setDeleted: 'Piegājiens izdzēsts',
        edit: 'Labot', deleteSet: 'Dzēst piegājienu', cancel: 'Atcelt', finish: 'Pabeigt vingrinājumu', takeOff: 'Izņemt no saraksta', deleteDay: 'Dzēst no šīs dienas', deleteDaySure: 'Dzēst šo vingrinājumu no šīs dienas kopā ar visiem tā piegājieniem? To nevar atsaukt.', deleteDayYes: 'Jā, dzēst', dayDeleted: 'Vingrinājums izdzēsts no šīs dienas.', progress: 'Progress un rekords',
        record: 'personīgais rekords', noSets: 'Vēl nekas nav saglabāts.',
        eachSide: 'Katrā pusē:', bar20: 'Stienis 20 kg', emptyBar: 'Tukšs stienis', lightBar: 'Vieglais stienis', eachHand: 'Katrā rokā:', pinAt: 'Tapa pie', of: 'no',
        stackPlates: (n, step) => `${n} ${solo(n) ? 'plāksne' : 'plāksnes'} pa ${step} kg`,
        bodyweight: 'Ķermeņa svars', noExtra: 'bez papildu svara', emptySled: 'Tukša platforma',
        open: 'Atvērts', done: 'Pabeigts', chooseRoutine: 'Ar ko sākt treniņu?', startEmpty: 'Sākt tukšu treniņu', chosen: 'izvēlēta',
        close: 'Aizvērt', backToday: 'Uz šodienu', nothingThatDay: 'Šajā dienā nekas nav pierakstīts.', logThatDay: 'Pierakstīt treniņu', editThatDay: 'Labot šo dienu', readyThatDay: 'Skatīt skapīti',
        emptyList: 'Te vēl nav vingrinājumu. Pievieno pirmo vai izvēlies programmu.', pickExercise: 'Izvēlies vingrinājumu',
        snap: 'Nofotografēt trenažieri', snapWorking: 'Skatos, kas tas par trenažieri…', snapLooksLike: 'Izskatās pēc:', snapNotListed: 'Tāda vingrinājuma sarakstā vēl nav.',
        snapUse: 'Izvēlēties', snapOther: 'Nē, tas ir kas cits', snapCreate: 'Izveidot un izvēlēties', snapAgain: 'Fotografēt vēlreiz', snapToList: 'Meklēt sarakstā', snapTaken: 'Tas jau ir šīs dienas sarakstā.',
        snapNone: 'Trenažieri neizdevās atpazīt. Pamēģini vēlreiz, lai būtu redzams viss trenažieris vai tā uzlīme ar nosaukumu.', snapBusy: 'Atpazīšana šobrīd ir pārslogota. Pamēģini pēc brīža vai atrodi vingrinājumu sarakstā.', snapDrop: 'Datorā vari arī ievilkt foto šeit vai ielīmēt to (Ctrl+V).', snapDropHere: 'Nomet foto šeit',
        snapError: 'Atpazīšana šobrīd nestrādā. Atrodi vingrinājumu sarakstā.', snapPrivacy: 'Foto aizsūta Google Gemini atpazīšanai. Google to var izmantot savu produktu uzlabošanai; šī lietotne to nesaglabā.',
        search: 'Meklēt vingrinājumu', noMatch: 'Tāda vingrinājuma nav. Vari izveidot savu.', createOwn: 'Izveidot savu', ownExercise: 'Savs vingrinājums', own: 'savs',
        exerciseName: 'Nosaukums', equipment: 'Inventārs', equipmentHint: 'No inventāra atkarīgs zīmējums un tas, ko pieraksti.', equipmentFixed: 'Inventāru vairs nevar mainīt, jo šim vingrinājumam jau ir pieraksti.',
        kinds: { bar: 'Stienis', pair: 'Hanteles', rope: 'Trose ar virvi', lat: 'Augšējais bloks', machine: 'Svaru trenažieris', press: 'Kāju prese', floor: 'Atspiešanās', rig: 'Pievilkšanās stienis', mat: 'Paklājiņš', bike: 'Velotrenažieris', ell: 'Eliptiskais trenažieris', run: 'Skrejceļš', erg: 'Airēšanas trenažieris' },
        doneByYou: 'Tavi vingrinājumi', allExercises: 'Visi vingrinājumi', otherExercises: 'Citi vingrinājumi', lastOn: (d) => `Pēdējo reizi ${d}`,
        best: 'Personīgais rekords', noHistory: 'Šo vingrinājumu vēl neesi pierakstījis nevienā treniņā.', history: 'Visas reizes', allExercisesBack: 'Visi vingrinājumi',
        chart: { weight: 'Smagākais piegājiens, kg', body: 'Vairāk atkārtojumu vienā piegājienā', distance: 'Distance, km', minutes: 'Laiks, min' }, chartOne: 'Līkne parādīsies, kad būs pierakstītas vismaz divas dienas.',
        remove: 'Dzēst', deleteExerciseSure: 'Vai dzēst šo vingrinājumu? Agrākie pieraksti paliks kalendārā.', deletedExercise: 'Šis vingrinājums ir izdzēsts. Pieraksti ir saglabāti.',
        newRoutine: 'Jauna programma', editRoutine: 'Labot programmu', routineName: 'Programmas nosaukums', startToday: 'Sākt šodien', routineExercises: 'Vingrinājumi', routineEmpty: 'Pievieno vismaz vienu vingrinājumu.',
        noRoutines: 'Tev vēl nav programmu. Izveido pirmo, un treniņā to varēsi izvēlēties ar gatavu sarakstu.', routinesIntro: 'Programma ir gatavs vingrinājumu saraksts. Treniņa dienā spied “Mainīt” un izvēlies to, lai pievienotu visus tās vingrinājumus.',
        moveUp: 'Pārvietot augstāk', moveDown: 'Pārvietot zemāk', takeOut: 'Izņemt', deleteRoutineSure: 'Vai dzēst šo programmu? Pierakstītie treniņi paliks.',
        name: 'Vārds', email: 'E-pasts', password: 'Parole', passwordHint: 'Vismaz 8 rakstzīmes', repeatPassword: 'Parole vēlreiz', currentPassword: 'Pašreizējā parole', newPassword: 'Jaunā parole',
        login: 'Ieiet', register: 'Izveidot kontu', noAccount: 'Vēl nav konta?', haveAccount: 'Jau ir konts?', forgot: 'Aizmirsi paroli?',
        loginLead: 'Atver savu skapīti', registerLead: 'Paņem savu skapīti', registerText: 'Pieraksti, ko dari zālē, un redzi, kurās dienās biji. Savus treniņus redzi tikai tu.',
        forgotLead: 'Jauna parole', forgotText: 'Ieraksti savu e-pastu, un mēs atsūtīsim saiti jaunas paroles izvēlei.', sendLink: 'Nosūtīt saiti', linkSent: 'Ja ar šo e-pastu ir konts, saite jau ir ceļā.',
        resetDone: 'Parole nomainīta. Tagad vari ieiet.', setPassword: 'Saglabāt jauno paroli', backLogin: 'Atpakaļ uz ieiešanu',
        account: 'Konts', language: 'Valoda', changePassword: 'Mainīt paroli', passwordChanged: 'Parole nomainīta.', passwordNote: 'Citās ierīcēs būs jāieiet no jauna.', needPassword: 'Lai mainītu e-pastu, ieraksti pašreizējo paroli.',
        trainedTotal: (n) => n === 0 ? 'Vēl nav pierakstītu treniņu.' : `Kopā esi trenējies ${n} ${solo(n) ? 'dienu' : 'dienas'}.`, deleteAccount: 'Dzēst kontu', deleteAccountText: 'Tiks dzēsts konts un visi treniņi. To nevar atsaukt.', deleteAccountDo: 'Dzēst kontu un treniņus',
        offline: 'Nav savienojuma. Izmaiņas nav saglabātas, pamēģini vēlreiz.', failed: 'Kaut kas nogāja greizi. Izmaiņas nav saglabātas, pamēģini vēlreiz.', tooMany: 'Pārāk daudz mēģinājumu. Pagaidi dažas minūtes un mēģini vēlreiz.', expired: 'Lapa bija atvērta pārāk ilgi. Pārlādē to un mēģini vēlreiz.',
    },
    en: {
        app: 'Treniņi',
        skip: 'Skip to content',
        nav: { home: 'Calendar', exercises: 'Exercises', routines: 'Routines', profile: 'Profile', label: 'Main' },
        months: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        weekdays: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        weekdayLetters: ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
        trainedNow: (n) => n === 0 ? 'No workouts yet this month' : `You trained ${n} ${n === 1 ? 'day' : 'days'} this month`,
        trainedThen: (n) => n === 0 ? 'No workouts logged' : `You trained ${n} ${n === 1 ? 'day' : 'days'}`,
        wholeMonth: 'Whole month', twoWeeks: 'Two weeks', prevMonth: 'Previous month', nextMonth: 'Next month', thisMonth: 'Back to this month',
        openHint: 'You can open the lit lockers.', nothingLogged: 'nothing logged',
        today: 'Today', todayIs: 'today', thatDay: 'That day', change: 'Change', add: 'Add an exercise', freeWorkout: 'Free workout',
        privacy: 'Only you can see your training.', logout: 'Log out',
        last: 'Last time', first: 'First time',
        reps: 'Reps', weight: 'Weight, kg', perHand: 'Weight per hand, kg', extra: 'Added weight, kg', minutes: 'Time, min', level: 'Resistance', incline: 'Incline, %', distance: 'Distance, km',
        inclineWord: 'Incline', less: 'Less', more: 'More',
        saveSet: 'Save the set', save: 'Save', saveChanges: 'Save changes', saved: 'Saved', setDeleted: 'Set deleted',
        edit: 'Edit', deleteSet: 'Delete set', cancel: 'Cancel', finish: 'Finish exercise', takeOff: 'Take off the list', deleteDay: 'Delete from this day', deleteDaySure: 'Delete this exercise from this day, with all its sets? This can’t be undone.', deleteDayYes: 'Yes, delete', dayDeleted: 'Exercise deleted from this day.', progress: 'Progress and best',
        record: 'personal best', noSets: 'Nothing saved yet.',
        eachSide: 'Each side:', bar20: 'Bar 20 kg', emptyBar: 'Empty bar', lightBar: 'Light bar', eachHand: 'Each hand:', pinAt: 'Pin at', of: 'of',
        stackPlates: (n, step) => `${n} ${n === 1 ? 'plate' : 'plates'} of ${step} kg`,
        bodyweight: 'Bodyweight', noExtra: 'no added weight', emptySled: 'Empty sled',
        open: 'Open', done: 'Done', chooseRoutine: 'What do you want to start with?', startEmpty: 'Start empty', chosen: 'chosen',
        close: 'Close', backToday: 'Back to today', nothingThatDay: 'Nothing was logged on this day.', logThatDay: 'Log a workout', editThatDay: 'Edit this day', readyThatDay: 'See the locker',
        emptyList: 'No exercises here yet. Add the first one or choose a routine.', pickExercise: 'Choose an exercise',
        snap: 'Photograph a machine', snapWorking: 'Looking at the machine…', snapLooksLike: 'Looks like:', snapNotListed: 'That exercise is not on the list yet.',
        snapUse: 'Choose it', snapOther: 'No, it is something else', snapCreate: 'Create and choose', snapAgain: 'Take another photo', snapToList: 'Search the list', snapTaken: 'It is already on this day\'s list.',
        snapNone: 'Could not recognise a machine. Try again with the whole machine or its name label in view.', snapBusy: 'Recognition is busy right now. Try again in a moment or find the exercise in the list.', snapDrop: 'On a computer you can also drag a photo here or paste it (Ctrl+V).', snapDropHere: 'Drop the photo here',
        snapError: 'Recognition is not working right now. Find the exercise in the list.', snapPrivacy: 'The photo is sent to Google Gemini to recognise it. Google may use it to improve its products; this app does not store it.',
        search: 'Search exercises', noMatch: 'No such exercise. You can create your own.', createOwn: 'Create your own', ownExercise: 'Your own exercise', own: 'yours',
        exerciseName: 'Name', equipment: 'Equipment', equipmentHint: 'The equipment decides the drawing and what you log.', equipmentFixed: 'The equipment can no longer change, because this exercise already has sets.',
        kinds: { bar: 'Barbell', pair: 'Dumbbells', rope: 'Cable with rope', lat: 'Lat pulldown', machine: 'Weight machine', press: 'Leg press', floor: 'Push-ups', rig: 'Pull-up bar', mat: 'Mat', bike: 'Stationary bike', ell: 'Elliptical', run: 'Treadmill', erg: 'Rowing machine' },
        doneByYou: 'Your exercises', allExercises: 'All exercises', otherExercises: 'Other exercises', lastOn: (d) => `Last done ${d}`,
        best: 'Personal best', noHistory: 'You have not logged this exercise yet.', history: 'History', allExercisesBack: 'All exercises',
        chart: { weight: 'Heaviest set, kg', body: 'Most reps in one set', distance: 'Distance, km', minutes: 'Time, min' }, chartOne: 'The line appears once you have logged at least two days.',
        remove: 'Delete', deleteExerciseSure: 'Delete this exercise? What you logged stays in the calendar.', deletedExercise: 'This exercise is deleted. What you logged is kept.',
        newRoutine: 'New routine', editRoutine: 'Edit routine', routineName: 'Routine name', startToday: 'Start today', routineExercises: 'Exercises', routineEmpty: 'Add at least one exercise.',
        noRoutines: 'You have no routines yet. Create one to pick a ready list for a workout.', routinesIntro: 'A routine is a ready list of exercises. On a workout day, press “Change” and choose it to add all its exercises.',
        moveUp: 'Move up', moveDown: 'Move down', takeOut: 'Take out', deleteRoutineSure: 'Delete this routine? Workouts you logged stay.',
        name: 'Name', email: 'Email', password: 'Password', passwordHint: 'At least 8 characters', repeatPassword: 'Password again', currentPassword: 'Current password', newPassword: 'New password',
        login: 'Log in', register: 'Create account', noAccount: 'No account yet?', haveAccount: 'Already have an account?', forgot: 'Forgot your password?',
        loginLead: 'Open your locker', registerLead: 'Get your locker', registerText: 'Write down what you do at the gym and see which days you went. Only you can see your training.',
        forgotLead: 'New password', forgotText: 'Enter your email and we will send a link to choose a new password.', sendLink: 'Send the link', linkSent: 'If there is an account with this email, the link is on its way.',
        resetDone: 'Your password has been changed. You can log in now.', setPassword: 'Save the new password', backLogin: 'Back to log in',
        account: 'Account', language: 'Language', changePassword: 'Change password', passwordChanged: 'Your password has been changed.', passwordNote: 'Other devices will have to log in again.', needPassword: 'To change your email, enter your current password.',
        trainedTotal: (n) => n === 0 ? 'No workouts logged yet.' : `You have trained ${n} ${n === 1 ? 'day' : 'days'} in total.`, deleteAccount: 'Delete account', deleteAccountText: 'This deletes your account and all your training. It cannot be undone.', deleteAccountDo: 'Delete account and training',
        offline: 'No connection. Your change was not saved, please try again.', failed: 'Something went wrong. Your change was not saved, please try again.', tooMany: 'Too many tries. Wait a few minutes and try again.', expired: 'This page was open for too long. Reload it and try again.',
    },
};

export const capital = (s) => s[0].toUpperCase() + s.slice(1);

/** Dates come from the server as Y-m-d and are only ever split, never turned into local time. */
export const parts = (date) => date.split('-').map(Number);
export const weekday = (date) => (new Date(`${date}T00:00:00Z`).getUTCDay() + 6) % 7;

export function useText() {
    const page = usePage();
    const locale = computed(() => page.props.locale);
    const t = computed(() => text[locale.value] ?? text.lv);

    const num = (n) => {
        const s = String(Math.round(n * 100) / 100);
        return locale.value === 'lv' ? s.replace('.', ',') : s;
    };

    /** Only named when it is not this year */
    const year = (y, today = new Date().toISOString()) => (parts(today)[0] === y ? '' : y);

    /** "8. decembris" / "8 December" */
    const day = (date) => {
        const [, m, d] = parts(date);
        return locale.value === 'lv' ? `${d}. ${t.value.months[m - 1]}` : `${d} ${t.value.months[m - 1]}`;
    };
    /** "8. decembrī" / "8 December", with the year when it isn't this one */
    const onDay = (date, today) => {
        const [y, m, d] = parts(date);
        const yy = year(y, today);
        return locale.value === 'lv'
            ? `${yy ? `${yy}. gada ` : ''}${d}. ${t.value.monthsIn[m - 1]}`
            : `${d} ${t.value.months[m - 1]}${yy ? ` ${yy}` : ''}`;
    };
    const weekdayName = (date) => capital(t.value.weekdays[weekday(date)]);

    return { t, num, day, onDay, weekdayName, locale };
}
