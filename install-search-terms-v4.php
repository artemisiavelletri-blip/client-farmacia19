<?php
// Update the existing privacy wording; no consent logic or routes are replaced.
$root=__DIR__;
$files=[
    'resources/views/partials/f19-cookie-policy.blade.php'=>[
        'Non associa identificativi, account o testo libero delle ricerche a questi contatori.'=>'Non associa identificativi o account a questi contatori. Conserva soltanto termini di ricerca normalizzati riconosciuti nel catalogo pubblico oppure grafie strettamente simili; le altre ricerche sono raggruppate senza conservarne il testo. Il testo libero non verificato, i codici personali e le ricerche non riconosciute non sono archiviati come termini individuali.',
    ],
    'resources/views/partials/f19-cookie-banner.blade.php'=>[
        'senza account, testo libero delle ricerche o identificativi di navigazione'=>'senza account, identificativi di navigazione o testo libero non riconosciuto',
    ],
];
$edits=[];
foreach($files as $file=>$pairs){
    $path=$root.'/'.$file;
    if(!is_file($path)){fwrite(STDERR,"File mancante: $file\n");exit(1);}
    $old=file_get_contents($path);$new=$old;
    foreach($pairs as $before=>$after){
        if(str_contains($new,$after))continue;
        if(substr_count($new,$before)!==1){fwrite(STDERR,"Testo non riconosciuto: $file. Inviare il file aggiornato.\n");exit(1);}
        $new=str_replace($before,$after,$new);
    }
    if(!is_writable($path)){fwrite(STDERR,"Non scrivibile: $file\n");exit(1);}
    if($new!==$old)$edits[$path]=[$old,$new];
}
if(in_array('--check',$argv,true)){echo "Verifica OK.\n";exit;}
$written=[];
try{foreach($edits as $path=>[$old,$new]){$written[$path]=$old;if(file_put_contents($path,$new)===false)throw new RuntimeException("Scrittura fallita $path");}}
catch(Throwable $e){foreach($written as $path=>$old)file_put_contents($path,$old);fwrite(STDERR,$e->getMessage()."\n");exit(1);}
echo "Informativa aggiornata.\n";
