// The test on /tables-2-to-20/ (resources/js/tools/tables-quiz.js): every question can be answered, with one right answer
// among four different ones. Run by tests/Feature/KidsLearningTest.php; prints "ok".
import { RANGES, questions, choices } from '../../resources/js/tools/tables-quiz.js';

const bad = [];
let seed = 7;
const rnd = () => { seed = (seed * 16807) % 2147483647; return seed / 2147483647; };
for (const [range, [from, to]] of Object.entries(RANGES)) {
    const ten = questions(range, 10, rnd);
    if (new Set(ten.map(String)).size !== 10) bad.push(`${range}: ten different questions`);
    for (let t = from; t <= to; t++) for (let i = 2; i <= 10; i++) {
        const c = choices(t, i, rnd);
        if (c.length !== 4 || new Set(c).size !== 4 || c.some((n) => !Number.isInteger(n) || n < 1)) bad.push(`${t} x ${i}: four different whole numbers`);
        if (c.filter((n) => n === t * i).length !== 1) bad.push(`${t} x ${i}: one right answer`);
    }
}
console.log(bad.length ? bad.join('\n') : 'ok');
