import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { request, Agent } from 'node:http';

const paths = ['tours', 'posts', 'tours?category=wine', 'posts?category=group1'];
paths.push('/privacy','/terms');
const pageStats = new Map();
let pages=0, pageBytes=0;
const agent = new Agent({keepAlive:true,maxSockets:200});
const digest = body => createHash('sha256').update(body).digest('hex');

function get(path) {
  return new Promise((resolve, reject) => {
    const req = request('http://nginx'+(path.startsWith('/')?path:'/api/v1/'+path), {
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
  const pace=Number(process.env.PACE_MS || 0);
  const mixed=process.env.MIXED==='1';
  if (pace) await sleep(id*pace/190);
  while (Date.now()<start+duration && failures<100) {
    const k=i++%(mixed?paths.length:4);
    const t=performance.now();
    peak=Math.max(peak,++active);
    try {
      const {bytes,gzip}=await get(paths[k]);
      if (k>=4) {
        assert.ok(bytes.length>512);
        if (pages%100===0) {
          const html=(gzip?gunzipSync(bytes):bytes).toString('utf8');
          assert.ok(html.includes('<main') && html.includes('</html>'));
        }
        pageBytes+=bytes.length;
        pages++;
      } else if (!hashes[k]) {
        const rows=JSON.parse(gzip?gunzipSync(bytes):bytes).data;
        assert.equal(rows.length,[2000,2000,500,200][k]);
        hashes[k]=digest(bytes);
      }
      if (k<4) assert.equal(digest(bytes),hashes[k]);
      const ms=Math.round(performance.now()-t);
      const hist=k<4?buckets:pageStats;
      hist.set(ms,(hist.get(ms)??0)+1);
      count++;
    } catch(e) {
      if (++failures===1) console.error(e.message);
    } finally { active--; }
    if (pace) await sleep(Math.max(0,pace-performance.now()+t));
  }
}
await sleep(Math.max(0,start-Date.now()));
const began=Date.now();
await Promise.all(Array.from({length:190},(_,id)=>client(id)));
agent.destroy();
function percentile(p, hist=buckets,total=count-pages) {
  let n=0;
  for(const [ms,hits] of [...hist].sort((a,b)=>a[0]-b[0])) {
    n+=hits;
    if(n>=total*p) return ms;
  }
}
console.log(JSON.stringify({seconds:(Date.now()-began)/1000,peak,count,failures,
  pages,pageBytes,pageP95:percentile(.95,pageStats,pages),p50:percentile(.5),p95:percentile(.95),p99:percentile(.99)}));
