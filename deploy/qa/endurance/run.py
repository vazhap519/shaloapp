"""Run only inside the disposable GitHub Actions Compose project."""
import json
import os
from pathlib import Path
import statistics
import subprocess
import sys
import time

profile = '--profile' in sys.argv
root = Path(__file__).parent
duration = int(sys.argv[1])
if not (os.getenv('GITHUB_ACTIONS') == 'true' and os.getenv('COMPOSE_PROJECT_NAME') == 'qa_stack'
        and 120 <= duration <= 3700):
    raise SystemExit('QA only')
dc = ['docker', 'compose', 'exec', '-T']


def capture(*args):
    return subprocess.check_output(args, text=True, timeout=25).strip()


def sql(query):
    return capture(*dc, 'postgres', 'psql', '-U', 'shalo', '-d', 'qa_stack', '-Atc', query)


def metrics():
    stats = capture('docker', 'stats', '--no-stream', '--format', '{{.Name}} {{.CPUPerc}} {{.MemUsage}}')
    ram = {}
    cpu = {}
    for line in stats.splitlines():
        name, percent, value, *_ = line.split()
        if not name.startswith('qa_stack-'):
            continue
        name = name.removeprefix('qa_stack-').removesuffix('-1')
        cpu[name] = float(percent.rstrip('%'))
        for unit, factor in [('GiB',1024),('MiB',1),('KiB',1/1024),('B',1/1048576)]:
            if value.endswith(unit):
                ram[name] = round(float(value[:-len(unit)])*factor, 2)
                break
    database = sql("""select numbackends,deadlocks,blks_hit,blks_read,temp_bytes,xact_rollback,
        pg_database_size(current_database()),(select count(*) from jobs),
        (select count(*) from failed_jobs),(select count(*) from inquiries)
        from pg_stat_database where datname=current_database()""")
    pg = dict(zip('connections deadlocks hits disk temp rollback bytes pending failed rows'.split(),
                  map(int, database.split('|'))))
    info = capture(*dc,'redis','redis-cli','info')
    wanted = 'used_memory used_memory_peak evicted_keys rejected_connections keyspace_hits keyspace_misses'.split()
    redis = {k:int(v) for k,v in (line.split(':',1) for line in info.splitlines() if ':' in line) if k in wanted}
    return {'cpu':cpu,'ram':ram,'pg':pg,'redis':redis}


def cpu_snapshot():
    totals = {}
    for name in ('front','back','nginx','postgres','redis','worker','writers','readers'):
        cid = capture('docker','inspect','-f','{{.Id}}','qa_stack-'+name+'-1')
        paths = [Path('/sys/fs/cgroup/system.slice/docker-'+cid+'.scope/cpu.stat'),
                 Path('/sys/fs/cgroup/docker',cid,'cpu.stat')]
        for path in paths:
            if path.exists():
                totals[name]=int(path.read_text().splitlines()[0].split()[1])
                break
    return totals


def launch(script, command, client):
    with (root/script).open() as source:
        prefix = dc
        if profile:
            prefix = ['docker','exec','-i','-e','MIXED=1','-e','PACE_MS=1500']
            command[0] = 'qa_stack-writers-1' if command[0] == 'back' else 'qa_stack-readers-1'
        return subprocess.Popen(prefix + ['-e',f'START_AT={start}', '-e',f'DURATION={duration}',
                                          '-e',f'CLIENT={client}'] + command,
                                stdin=source,stdout=subprocess.PIPE,text=True)


def result(proc):
    output, _ = proc.communicate(timeout=90)
    if proc.returncode:
        raise RuntimeError(output[-500:])
    return json.loads(output.strip().splitlines()[-1])


print('HOST cores',os.cpu_count(),flush=True)
print('BEFORE',json.dumps(metrics()),flush=True)
start = int(time.time())+15
writers = [launch('write.php',['back','php'],n) for n in range(10)]
reader = launch('read.mjs',['front','node','--input-type=module'],0)
time.sleep(max(0,start-time.time()-1))
initial = cpu_snapshot() if profile else {}
samples = []
while time.time()<start+duration:
    time.sleep(max(0, min(start+duration, start+5+len(samples)*(10 if profile else 30))-time.time()))
    if any(p.poll() not in (None,0) for p in writers+[reader]):
        raise RuntimeError('Load client failed')
    sample = metrics()
    samples.append(sample)
    if len(samples)%10==1:
        print('SAMPLE',round(time.time()-start),json.dumps(sample),flush=True)

end = cpu_snapshot() if profile else {}
print('CPU_SECONDS',json.dumps({k: round((end[k]-v)/1e6,2) for k,v in initial.items()}))
reads = result(reader)
writes = [result(p) for p in writers]
print('READS',json.dumps(reads))
print('WRITES',json.dumps(writes))
for group in ['cpu','ram','pg','redis']:
    summary = {}
    for key in samples[0][group]:
        series = [s[group][key] for s in samples if key in s[group]]
        summary[key] = [series[0],round(statistics.mean(series),2),max(series),series[-1]]
    print('STATS',group,json.dumps(summary))
drain = time.monotonic()
while sql('select count(*) from jobs')!='0' and time.monotonic()-drain<300:
    time.sleep(2)
print('DRAIN',round(time.monotonic()-drain,2))
final = sql('select count(*),count(distinct name),(select count(*) from jobs),(select count(*) from failed_jobs) from inquiries')
print('FINAL',final)
expected = sum(row['writes'] for row in writes)
assert final == f'{expected}|{expected}|0|0'
assert (reads['pages']>0 if profile else reads['peak']==190) and reads['failures']==0 and reads['seconds']>=duration-1
assert min(w['writes'] for w in writes)>0 and len(samples)>=4
