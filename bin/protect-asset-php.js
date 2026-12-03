const fs = require('fs');
const path = require('path');

function walk(dir, out = []) {
  if (!fs.existsSync(dir)) return out;
  for (const name of fs.readdirSync(dir)) {
    const p = path.join(dir, name);
    const st = fs.statSync(p);
    if (st.isDirectory()) walk(p, out);
    else if (name.endsWith('.asset.php')) out.push(p);
  }
  return out;
}

const guard = "if ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n";

for (const file of [...walk('src'), ...walk('build')]) {
  let t = fs.readFileSync(file, 'utf8');
  if (t.includes('ABSPATH')) continue;
  if (!t.startsWith('<?php')) continue;
  let rest = t.slice(5).replace(/^\n+/, '');
  if (rest.startsWith('/**')) {
    const end = rest.indexOf('*/');
    if (end !== -1) {
      const doc = rest.slice(0, end + 2);
      const after = rest.slice(end + 2).replace(/^\n+/, '');
      t = '<?php\n' + doc + '\n\n' + guard + after;
    } else {
      t = '<?php\n\n' + guard + rest;
    }
  } else {
    t = '<?php\n\n' + guard + rest;
  }
  fs.writeFileSync(file, t);
  console.log('guarded', file);
}
