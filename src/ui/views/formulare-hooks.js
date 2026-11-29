// Formulare → Aufgaben: aus den Mängeln eines abgeschlossenen Formulars eine interne Aufgabe (core/aufgaben.js) mit fester
// Kennung je Formular (nicht doppelt).

import { createTask } from '../../core/aufgaben.js'
import { defects } from '../../core/formulare.js'
import { app } from '../context.js'

export function aufgabenTask(entry, objectName = '') {
  const d = defects(entry)
  const due = new Date(Date.now() + 3 * 864e5).toISOString().slice(0, 10)
  return createTask(
    { title: `Mängel beheben: ${entry.name}${objectName ? ` (${objectName})` : ''}`.slice(0, 200), note: `${d.join(', ')}\nAus dem Formular vom ${entry.date.split('-').reverse().join('.')}.`, objectId: entry.objectId || '', due, priority: 'hoch' },
    { by: app.user?.name || 'Browser', newId: () => `frmt-${entry.id}` },
  )
}
