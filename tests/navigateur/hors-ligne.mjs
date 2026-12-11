// Niveau 3, partie 2, etape 4 : test de la coupure de reseau.
//
// Les tests de tests/run.php ne peuvent pas couper le reseau : ils parlent au serveur en
// curl, il n'y a pas de navigateur et donc pas de js. Ce script fait la meme chose que
// « onglet Reseau > Hors ligne » dans les outils du navigateur, mais en script, en pilotant
// Chrome par le protocole DevTools. Aucune dependance a installer : WebSocket et fetch sont
// dans node depuis la version 22.
//
// Comment le lancer (3 terminaux, ou le meme avec des & ) :
//   1) php database/init.php                          (avec BIBLIO_DB=/tmp/essai.sqlite)
//   2) php -S 127.0.0.1:8413 -t public public/index.php
//   3) google-chrome --headless=new --remote-debugging-port=9222 --user-data-dir=/tmp/chrome-essai about:blank
//   4) node tests/navigateur/hors-ligne.mjs
// Il affiche une ligne OK / ECHEC par verification et sort en erreur s'il y a un ECHEC.
//
// Ce qu'il verifie : la page ne bouge pas, la saisie reste a l'ecran, le message est clair,
// le bouton Reessayer apparait et prend le focus, et le nouvel essai enregistre bien le pret
// une seule fois. Le cas « la demande est arrivee mais la reponse est perdue » n'est pas
// simulable ici : il est teste cote serveur dans tests/test_14_hors_ligne.php.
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
  for (let i = 0; i < 100; i++) {
    await sleep(100);
    if (await evaluate(ws, 'document.readyState') === 'complete') return;
  }
}

const cible = await (await fetch(CDP_HTTP + '/json/new?about:blank', { method: 'PUT' })).json();
const ws = new WebSocket(cible.webSocketDebuggerUrl);
await new Promise(r => ws.addEventListener('open', r));
await rpc(ws, 'Page.enable');
await rpc(ws, 'Runtime.enable');
await rpc(ws, 'Network.enable');

const resultats = [];
const verifier = (ok, quoi) => { resultats.push((ok ? 'OK   ' : 'ECHEC') + '  ' + quoi); };

// 1. connexion (formulaire normal, pas intercepte par le js)
await goto(ws, BASE + '/connexion');
await evaluate(ws, `(() => {
  const email = document.querySelector('[name=email]');
  if (!email) { return 'deja connecte'; }
  email.value = 'gestion@biblio.example';
  document.querySelector('[name=mot_de_passe]').value = 'Biblio2026!';
  document.querySelector('form').submit();
  return 'envoye';
})()`);
await sleep(1500);
verifier(!(await evaluate(ws, 'location.pathname')).includes('connexion'), 'connecte comme gestionnaire');

// 2. on remplit le formulaire de pret
await goto(ws, BASE + '/emprunts/nouveau');
const dateRetour = new Date(Date.now() + 10 * 864e5).toISOString().slice(0, 10);
await evaluate(ws, `(() => {
  document.querySelector('#carte').value = 'C0011';
  document.querySelector('#livre').value = '23';
  document.querySelector('#date_retour_prevue').value = '${dateRetour}';
})()`);
const cleEnvoi = await evaluate(ws, "document.querySelector('[name=_envoi]').value");
verifier(/^[a-f0-9]{32}$/.test(cleEnvoi), 'le formulaire porte une cle d envoi');

// 3. COUPURE DU RESEAU, puis on envoie
await rpc(ws, 'Network.emulateNetworkConditions', { offline: true, latency: 0, downloadThroughput: 0, uploadThroughput: 0 });
await evaluate(ws, "window.dispatchEvent(new Event('offline'))");
await sleep(200);
verifier(await evaluate(ws, "!document.getElementById('hors-ligne').hidden"), 'bandeau hors ligne affiche des que la connexion tombe');

await evaluate(ws, "document.querySelector('form[data-garde-saisie] button[type=submit]').click()");
await sleep(1500);

verifier(await evaluate(ws, "location.pathname") === '/emprunts/nouveau', 'la page n a pas bouge');
const saisie = await evaluate(ws, "JSON.stringify([document.querySelector('#carte').value, document.querySelector('#livre').value, document.querySelector('#date_retour_prevue').value])");
verifier(saisie === JSON.stringify(['C0011', '23', dateRetour]), 'la saisie est toujours a l ecran : ' + saisie);
const message = await evaluate(ws, "document.getElementById('chargement').hidden ? '' : document.getElementById('chargement-texte').textContent");
verifier(message.includes("n'est pas partie") || message.includes('hors ligne'), 'message clair : ' + JSON.stringify(message.slice(0, 90)));
verifier(await evaluate(ws, "!document.querySelector('[data-reessayer]').hidden"), 'bouton Reessayer affiche');
verifier(await evaluate(ws, "document.activeElement.hasAttribute('data-reessayer')"), 'le focus est sur le bouton Reessayer');

// 4. la connexion revient, on clique sur Reessayer
await rpc(ws, 'Network.emulateNetworkConditions', { offline: false, latency: 0, downloadThroughput: -1, uploadThroughput: -1 });
await evaluate(ws, "window.dispatchEvent(new Event('online'))");
await sleep(600);
verifier(await evaluate(ws, "document.getElementById('hors-ligne').hidden"), 'bandeau hors ligne enleve au retour de la connexion');

await evaluate(ws, "document.querySelector('[data-reessayer]').click()");
await sleep(2000);
const arrivee = await evaluate(ws, 'location.pathname');
const corps = (await evaluate(ws, 'document.body.innerText')).replace(/\s+/g, ' ').slice(0, 300);
verifier(/^\/emprunts\/\d+$/.test(arrivee), 'le nouvel essai enregistre le pret : ' + arrivee + (/^\/emprunts\/\d+$/.test(arrivee) ? '' : ' | page : ' + corps));
verifier((await evaluate(ws, 'document.body.innerText')).includes('Prêt enregistré'), 'message de succes affiche');

console.log(resultats.join('\n'));
console.log('cle_envoi=' + cleEnvoi);
ws.close();
process.exit(resultats.some(r => r.startsWith('ECHEC')) ? 1 : 0);
