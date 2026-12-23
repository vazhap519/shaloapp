import assert from 'node:assert/strict';
import { setTimeout as sleep } from 'node:timers/promises';

const api = 'http://nginx/api/v1/';
async function waitFor(check) {
  for (let i=0; i<30; i++) {
    if (await check()) return;
    await sleep(1000);
  }
  throw Error('Readiness or delivery timeout');
}
await waitFor(async () => (await fetch('http://nginx/')).ok);
const response = await fetch(api+'inquiries', {
  method:'POST', headers:{'Content-Type':'application/json', Accept:'application/json'},
  body:JSON.stringify({name:'Queue Test', contact_info:'+7 999 123-45-67'})
});
assert.equal(response.status,201,await response.text());
await waitFor(async () => {
  const inbox = await (await fetch('http://mail:8025/api/v1/messages')).json();
  if (!inbox.total) return false;
  assert.equal(inbox.total,1);
  assert.equal(inbox.messages[0].To[0].Address,'desk@example.test');
  assert.match(inbox.messages[0].Subject,/Queue Test/);
  console.log('SMTP delivery verified');
  return true;
});
for (const concurrency of [1,5,10]) {
  const times = [];
  const start = performance.now();
  await Promise.all(Array.from({length:concurrency},async (_,i)=>{
    for(let n=i;n<100;n+=concurrency) {
      const t=performance.now();
      const res=await fetch(api+['tours','posts','faqs','reviews'][n%4],{signal:AbortSignal.timeout(10000)});
      assert.equal(res.status,200);
      assert.ok(await res.json());
      times.push(performance.now()-t);
    }
  }));
  times.sort((a,b)=>a-b);
  console.log(JSON.stringify({concurrency,count:times.length,rps:Math.round(100000/(performance.now()-start)),p50_ms:times[49],p95_ms:times[94],max_ms:times[99]}));
}
