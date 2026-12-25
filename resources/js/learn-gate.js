// D491: the e-mail box before a বাংলা শিখি PDF or print (the same box as on the printable pages, D480), for pages that
// do not load tools.js: the worksheets, unit and chart pages (their PDF links) and the print pages (their Print button).
// On a print page there is no app.js either, so the form's human check is wired here; elsewhere that call does nothing.
import { wire } from './tools/printables-list.js';
import { wireLazyTurnstile } from './turnstile-lazy.js';

wire();
wireLazyTurnstile();
