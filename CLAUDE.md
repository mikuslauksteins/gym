# Treniņi

See README.md for how to run it and where things are.

- A day counts as trained only when it has at least one set. Opening a day or choosing a
  routine must never mark it.
- `workouts.date` is a plain `Y-m-d` string in the user's timezone (`$user->today()`), never a cast date.
- A new kind of equipment needs an entry in `resources/equipment.json`, a case in
  `app/Enums/Equipment.php`, a drawing in `resources/js/equipment.js` and a name in both
  languages in `resources/js/i18n.js`.
- Drawings are inserted as HTML, so they may contain only numbers and fixed markup, never user text.
- Every text exists in Latvian and English. Touch targets are at least 44 px.
