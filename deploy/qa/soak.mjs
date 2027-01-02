import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { request, Agent } from 'node:http';

const paths = ['tours', 'posts', 'tours?category=wine', 'posts?category=group1'];
const agent = new Agent({keepAlive:true,maxSockets:200});
const digest = body => createHash('sha256').update(body).digest('hex');

function get(path) {
  return new Promise((resolve, reject) => {
    const req = request('http://nginx/api/v1/'+path, {
      agent, signal:AbortSignal.timeout(30000), headers:{'Accept-Encoding':'gzip'}
    }, res => {
      const chunks = [];
      res.on('data', chunk => chunks.push(chunk));
      res.on('error', reject);
      res.on('end', () => {
        if (res.statusCode !== 200) return reject(Error('HTTP '+res.statusCode));
        resolve({bytes:Buffer.concat(chunks), gzip:res.headers['content-encoding']==='gzip'});
      });
    });
    req.on('error', reject);
    req.end();
  });
}

import { gunzipSync } from 'node:zlib';
const round = Number(process.env.ROUND);
assert.ok(round>=1 && round<=5);
const hashes = [], cold=[], reads=[], writes=[], errors={};
const start=performance.now();
let nextWrite=0, inflight=0, peak=0;

async function write(n) {
  const name='Soak '+round+'-'+n;
  const response = await fetch('http://nginx/api/v1/inquiries', {
    method:'POST', headers:{'Content-Type':'application/json',Accept:'application/json'},
    body:JSON.stringify({name,contact_info:'qa@example.test',tour_id:1,guests_count:2}),
    signal:AbortSignal.timeout(30000)
  });
  assert.equal(response.status,201,response.status===201 ? undefined : await response.clone().text());
  assert.equal((await response.json()).data.name,name);
}

async function client(id) {
  let iteration=0;
  while (performance.now()-start<60000) {
    const t=performance.now();
    const posting=nextWrite<7 && t-start>=nextWrite*8000;
    peak=Math.max(peak,++inflight);
    try {
      if (posting) {
        await write(nextWrite++);
        writes.push(performance.now()-t);
      } else {
        const k=(id+iteration)%paths.length;
        const {bytes,gzip}=await get(paths[k]);
        if (!hashes[k]) {
          const rows=JSON.parse(gzip?gunzipSync(bytes):bytes).data;
          assert.equal(rows.length,[2000,2000,500,200][k]);
          hashes[k]=digest(bytes);
        }
        assert.equal(digest(bytes),hashes[k]);
        const elapsed=performance.now()-t;
        if (iteration===0) cold.push(elapsed);
        reads.push(elapsed);
      }
    } catch (e) {
      const key=e.message.slice(0,80);
      errors[key]=(errors[key]??0)+1;
      if (Object.values(errors).reduce((a,b)=>a+b,0)>200) break;
    } finally { inflight--; }
    iteration++;
  }
}
await Promise.all(Array.from({length:200},(_,id)=>client(id)));
agent.destroy();
function stats(times) {
  times.sort((a,b)=>a-b);
  const p=q=>Math.round(times[Math.ceil(q*times.length)-1]);
  return {n:times.length,p50:p(.5),p95:p(.95),p99:p(.99),max:p(1)};
}
console.log('SOAK',JSON.stringify({round,peak,seconds:(performance.now()-start)/1000,
  cold:stats(cold),reads:stats(reads),writes:stats(writes),errors}));
assert.deepEqual(errors,{});
assert.equal(writes.length,7);
assert.equal(peak,200);
