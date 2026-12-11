// Niveau 3, partie 2, etape 5 : les ecrans principaux sur telephone (390 x 844) et sur
// ordinateur (1280 x 900).
//
// Ca ne remplace pas la relecture a deux devant l'ecran : on verifie seulement ce qui se
// mesure, c'est a dire qu'aucune page ne deborde en largeur, et qu'aucun element ne sort
// de l'ecran — sauf s'il est dans une zone qui defile horizontalement expres (nos
// tableaux sur telephone : table { display: block; overflow-x: auto }).
//
// Lancement : comme tests/navigateur/hors-ligne.mjs (serveur php sur 8413 + chrome en
// --remote-debugging-port=9222), puis :
//   node tests/navigateur/ecrans.mjs
const CDP_HTTP = 'http://127.0.0.1:9222';
const BASE = process.env.BASE || 'http://127.0.0.1:8413';

let id = 0;
function rpc(ws, method, params = {}) {
  return new Promise((res, rej) => {
    const myId = ++id;
    const onMsg = (ev) => {
      const m = JSON.parse(ev.data);
      if (m.id === myId) { ws.removeEventListener('message', onMsg); m.error ? rej(new Error(method + ': ' + JSON.stringify(m.error))) : res(m.result); }
    };
    ws.addEventListener('message', onMsg);
    ws.send(JSON.stringify({ id: myId, method, params }));
  });
}
const sleep = (ms) => new Promise(r => setTimeout(r, ms));
async function evaluate(ws, expr) {
  const r = await rpc(ws, 'Runtime.evaluate', { expression: expr, awaitPromise: true, returnByValue: true });
  if (r.exceptionDetails) throw new Error('JS: ' + JSON.stringify(r.exceptionDetails.exception?.description || r.exceptionDetails));
  return r.result.value;
}
async function goto(ws, url) {
  await rpc(ws, 'Page.navigate', { url });
  for (let i = 0; i < 100; i++) { await sleep(80); if (await evaluate(ws, 'document.readyState') === 'complete') return; }
}

const cible = await (await fetch(CDP_HTTP + '/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(cible.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r));
await rpc(ws, 'Page.enable'); await rpc(ws, 'Runtime.enable'); await rpc(ws, 'Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });

// connexion en administrateur pour voir toutes les pages (y compris le journal).
// On se deconnecte d'abord : le profil chrome garde le cookie de session d'un essai
// precedent, et on se retrouverait connecte avec le mauvais role.
await goto(ws, BASE + '/livres');
await evaluate(ws, `(() => { const f = document.querySelector('form[action$="/deconnexion"]'); if (f) { f.submit(); return 'deconnecte'; } return 'deja deconnecte'; })()`);
await sleep(1000);
await goto(ws, BASE + '/connexion');
await evaluate(ws, `(() => {
  const e = document.querySelector('[name=email]');
  if (!e) { throw new Error('toujours connecte : pas de formulaire de connexion'); }
  e.value = 'admin@biblio.example';
  document.querySelector('[name=mot_de_passe]').value = 'Biblio2026!';
  document.querySelector('form').submit();
})()`);
await sleep(1500);
const qui = await evaluate(ws, "(document.querySelector('.qui') || {}).textContent || ''");
if (!qui.includes('administrateur')) { console.error('ECHEC  connexion administrateur : ' + JSON.stringify(qui)); process.exit(1); }

const pages = ['/livres', '/livres/3', '/emprunts', '/emprunts/nouveau', '/adherents', '/adherents/1',
               '/tableau-de-bord', '/corbeille', '/corbeille?type=adherent', '/journal', '/parametres', '/mot-de-passe-oublie'];
const ecrans = [['telephone', 390, 844, true], ['ordinateur', 1280, 900, false]];
const resultats = [];

for (const [nom, w, h, mobile] of ecrans) {
  await rpc(ws, 'Emulation.setDeviceMetricsOverride', { width: w, height: h, deviceScaleFactor: 1, mobile });
  for (const page of pages) {
    await goto(ws, BASE + page);
    const r = await evaluate(ws, `(() => {
      const de = document.documentElement;
      const trop = [];
      // un element peut depasser l'ecran sans que ce soit un defaut : s'il est dans une
      // zone qui defile horizontalement expres (nos tableaux sur telephone,
      // table { display:block; overflow-x:auto } dans la css), c'est voulu.
      function dansUneZoneQuiDefile(el) {
        for (let p = el.parentElement; p && p !== document.body; p = p.parentElement) {
          const ox = getComputedStyle(p).overflowX;
          if (ox === 'auto' || ox === 'scroll') { return true; }
        }
        return false;
      }
      document.querySelectorAll('body *').forEach(function (el) {
        const b = el.getBoundingClientRect();
        if (b.width > 0 && b.right > de.clientWidth + 2 && !dansUneZoneQuiDefile(el)) {
          trop.push(el.tagName.toLowerCase() + (el.className ? '.' + String(el.className).split(' ')[0] : ''));
        }
      });
      return JSON.stringify({
        debordement: de.scrollWidth - de.clientWidth,
        hors: Array.from(new Set(trop)).slice(0, 4),
        titre: (document.querySelector('h1') || {}).textContent || '(pas de h1)'
      });
    })()`);
    const o = JSON.parse(r);
    const ok = o.debordement <= 2 && o.hors.length === 0;
    resultats.push((ok ? 'OK   ' : 'ECHEC') + '  ' + nom.padEnd(11) + page.padEnd(26) +
      (ok ? 'h1: ' + o.titre.trim().slice(0, 28) : 'deborde de ' + o.debordement + 'px : ' + o.hors.join(', ')));
  }
}
console.log(resultats.join('\n'));
const echecs = resultats.filter(r => r.startsWith('ECHEC')).length;
console.log(`\n${resultats.length - echecs} ecran(s) ok, ${echecs} probleme(s) de largeur`);
ws.close();
process.exit(echecs ? 1 : 0);
