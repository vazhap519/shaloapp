import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { request, Agent } from 'node:http';

const paths = ['tours', 'posts', 'tours?category=group1', 'posts?category=group1'];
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
import {setTimeout as sleep} from 'node:timers/promises';

const start=Number(process.env.START_AT)*1000;
const duration=Number(process.env.DURATION)*1000;
assert.ok(duration>=120000 && duration<=3700000);
const hashes=[], buckets=new Map();
let count=0, failures=0, peak=0, active=0;
async function client(id) {
  let i=id;
  while (Date.now()<start+duration && failures<100) {
    const k=i++%4;
    const t=performance.now();
    peak=Math.max(peak,++active);
    try {
      const {bytes,gzip}=await get(paths[k]);
      if (!hashes[k]) {
        const rows=JSON.parse(gzip?gunzipSync(bytes):bytes).data;
        assert.equal(rows.length,k<2?2000:200);
        hashes[k]=digest(bytes);
      }
      assert.equal(digest(bytes),hashes[k]);
      const ms=Math.round(performance.now()-t);
      buckets.set(ms,(buckets.get(ms)??0)+1);
      count++;
    } catch(e) {
      if (++failures===1) console.error(e.message);
    } finally { active--; }
  }
}
await sleep(Math.max(0,start-Date.now()));
const began=Date.now();
await Promise.all(Array.from({length:190},(_,id)=>client(id)));
agent.destroy();
function percentile(p) {
  let n=0;
  for(const [ms,hits] of [...buckets].sort((a,b)=>a[0]-b[0])) {
    n+=hits;
    if(n>=count*p) return ms;
  }
}
console.log(JSON.stringify({seconds:(Date.now()-began)/1000,peak,count,failures,
  p50:percentile(.5),p95:percentile(.95),p99:percentile(.99)}));
