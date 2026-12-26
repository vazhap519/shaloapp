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
const hashes = [];
for (const path of paths) {
  const start = performance.now();
  const {bytes,gzip} = await get(path);
  const body = gzip ? gunzipSync(bytes) : bytes;
  const rows = JSON.parse(body).data;
  assert.equal(rows.length,path==='tours?category=wine' ? 500 : path.includes('?') ? 200 : 2000);
  if (path.includes('?')) assert.ok(rows.every(row => row.category===new URLSearchParams(path.split('?')[1]).get('category')));
  hashes.push(digest(bytes));
  console.log('CATALOG',path,rows.length,bytes.length,Math.round(performance.now()-start),digest(body));
}

let failed = 0;
for (const users of [50,100,200]) {
  const samples = [];
  const errors = {};
  const start = performance.now();
  let active=0, peak=0;
  await Promise.all(Array.from({length:users}, async (_,user) => {
    for (let i=user;i<600;i+=users) {
      const k=i%paths.length;
      const t=performance.now();
      peak=Math.max(peak,++active);
      try {
        const {bytes}=await get(paths[k]);
        if (digest(bytes)!==hashes[k]) throw Error('Response changed');
        samples.push(performance.now()-t);
      } catch (e) {
        errors[e.message]=(errors[e.message]??0)+1;
        failed++;
      } finally { active--; }
    }
  }));
  const elapsed=(performance.now()-start)/1000;
  samples.sort((a,b)=>a-b);
  const percentile=p=>Number(samples[Math.ceil(p*samples.length)-1]?.toFixed(1));
  console.log('BENCH', JSON.stringify({users,peak,ok:samples.length,errors,seconds:elapsed,
    rps:Math.round(samples.length/elapsed),p50:percentile(.5),p95:percentile(.95),p99:percentile(.99)}));
}
agent.destroy();
assert.equal(failed,0);
