import { spawn, spawnSync } from 'node:child_process';
import { existsSync, readFileSync, writeFileSync, openSync, closeSync, unlinkSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import net from 'node:net';
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const runtime = join(root, 'runtime');
const mysqlBase = join(runtime, 'mysql-8.4.13.1-winx64', 'bin');
const php = 'C:/xampp/php/php.exe';
const services = {
  mysql: { port:3307, exe:join(mysqlBase,'mysqld.exe'), args:['--defaults-file='+join(runtime,'mysql.ini')], cwd:root },
  backend: { port:8080, exe:php, args:['-d','extension=gd','-d','extension=curl','-d','extension=fileinfo','-S','127.0.0.1:8080','-t',join(root,'backend/public'),join(root,'backend/vendor/codeigniter4/framework/system/rewrite.php')], cwd:join(root,'backend') },
  frontend: { port:5173, exe:process.execPath, args:[join(root,'frontend/node_modules/vite/bin/vite.js'),'--host','127.0.0.1','--port','5173','--strictPort'], cwd:join(root,'frontend') }
};
function listening(port) {
  return new Promise(resolve => {
    const s = net.connect({host:'127.0.0.1',port});
    s.setTimeout(800);
    s.once('connect',()=>{s.destroy();resolve(true)});
    s.once('error',()=>resolve(false));
    s.once('timeout',()=>{s.destroy();resolve(false)});
  });
}
function owner(pid, name) {
  if (!Number.isSafeInteger(pid) || pid < 1) return false;
  const r=spawnSync('powershell.exe',['-NoProfile','-Command',
    '(Get-CimInstance Win32_Process -Filter "ProcessId = '+pid+'").CommandLine'],{encoding:'utf8',windowsHide:true});
  const line=(r.stdout||'').toLowerCase().replaceAll(String.fromCharCode(92),'/');
  if (line.includes(root.toLowerCase().replaceAll(String.fromCharCode(92),'/')) &&
    line.includes(name==='mysql'?'mysqld':name==='backend'?'rewrite.php':'vite.js')) {
    return true;
  }
  if (name === 'mysql' && existsSync(join(runtime, 'mysql-client.ini'))) {
    const q = spawnSync(join(mysqlBase, 'mysql.exe'), ['--defaults-extra-file=' + join(runtime, 'mysql-client.ini'), '-N', '-B', '-e', 'SELECT @@datadir'], {encoding:'utf8', windowsHide:true});
    const datadir = (q.stdout || '').trim().toLowerCase().replace(/[\\/]+/g, '/');
    return q.status === 0 && datadir.includes(join(runtime, 'mysql-data').toLowerCase().replace(/[\\/]+/g, '/'));
  }
  return false;
}
async function start(name) {
  const s=services[name];
  if (await listening(s.port)) {
    const result=spawnSync('powershell.exe',['-NoProfile','-Command','(Get-NetTCPConnection -State Listen -LocalPort '+s.port+' | Select-Object -First 1).OwningProcess'],{encoding:'utf8',windowsHide:true});
    const pid=Number((result.stdout||'').trim());
    if(!owner(pid,name)) throw Error(name+': puerto ocupado por un proceso no identificado como propio; no se modifico.');
    writeFileSync(join(runtime,name+'.pid'),String(pid));
    console.log(name+': instancia propia existente en puerto '+s.port);
    return;
  }
  if (!existsSync(s.exe)) throw Error('No se encuentra '+s.exe);
  if(name==='backend' && !existsSync(join(root,'backend/vendor/autoload.php'))) throw Error('Faltan dependencias Composer.');
  if(name==='frontend' && !existsSync(s.args[0])) throw Error('Faltan dependencias npm.');
  const fd=openSync(join(runtime,name+'.log'),'a');
  const child=spawn(s.exe,s.args,{cwd:s.cwd,detached:true,windowsHide:true,stdio:['ignore',fd,fd]});
  child.on('error',e=>console.error(name+': '+e.message));
  child.unref(); closeSync(fd);
  if(!child.pid) throw Error('No se pudo iniciar '+name);
  writeFileSync(join(runtime,name+'.pid'),String(child.pid));
  for(let i=0;i<40;i++) {if(await listening(s.port)){console.log(name+': disponible en 127.0.0.1:'+s.port);return;} await new Promise(r=>setTimeout(r,500));}
  throw Error(name+' no esta listo; consultar runtime/'+name+'.log');
}
function stop(name) {
  const p=join(runtime,name+'.pid');
  if(!existsSync(p)){console.log(name+': sin proceso registrado; no se detiene ningun proceso ajeno.');return;}
  const pid=Number(readFileSync(p,'utf8').trim());
  if(!owner(pid,name)){console.log(name+': identidad no coincide; no se detiene.');return;}
  const r=name==='mysql'
    ? spawnSync(join(mysqlBase,'mysqladmin.exe'),['--defaults-extra-file='+join(runtime,'mysql-client.ini'),'shutdown'],{encoding:'utf8',windowsHide:true})
    : spawnSync('taskkill.exe',['/PID',String(pid),'/F'],{encoding:'utf8',windowsHide:true});
  if(r.status!==0) throw Error('No se pudo detener '+name);
  unlinkSync(p); console.log(name+': detenido.');
}
const action=process.argv[2]||'status';
const target=process.argv[3];
try {
  if(action==='start') {
    if(target && services[target]) { await start(target); }
    else { await start('mysql'); await start('backend'); await start('frontend'); }
  }
  else if(action==='stop'){
    if(target && services[target]) { stop(target); }
    else { stop('frontend'); stop('backend'); stop('mysql'); }
  }
  else if(action==='status'){for(const [name,s] of Object.entries(services))console.log(name+': '+(await listening(s.port)?'puerto abierto':'detenido'));}
  else throw Error('Uso: node scripts/control.mjs start|stop|status [mysql|backend|frontend]');
}catch(e){console.error(e.message);process.exitCode=1;}
