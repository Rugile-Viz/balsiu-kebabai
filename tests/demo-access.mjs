import {spawnSync} from 'node:child_process';
export function demoAccess(){
    const result=spawnSync(process.env.PHP_BINARY || (process.platform==='win32'?'C:/xampp/php/php.exe':'php'),
        ['tests/demo-access.php'],{input:'browser-fixture\n',encoding:'utf8',windowsHide:true});
    if(result.status!==0)throw Error('Isolated demo access failed. Check test server and demo fixtures.');
    return JSON.parse(result.stdout);
}
