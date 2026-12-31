<?php
/* php voice.php <n> [--dry-run]  : one voice file per scene of v<n>.json with the time of every caption (ElevenLabs, with timestamps).
   voice/<hash>.mp3 + .json; a scene that has a file is never made again. Then writes out/v<n>-time.json (when each scene and caption starts). */
$n=(int)$argv[1];$dry=in_array('--dry-run',$argv);$v=json_decode(file_get_contents(__DIR__."/v$n.json"),true)??exit("bad json: ".json_last_error_msg()."\n");
foreach(file(dirname(__DIR__,2).'/.env',FILE_IGNORE_NEW_LINES) as $l)if(preg_match('/^([A-Z_]+)=(.*)$/',$l,$m))$env[$m[1]]=trim($m[2]," \"'");
$say=fn($s)=>strtr($s,$v['say']);$sum=0;$todo=[];
foreach($v['scenes'] as $i=>$s){$parts=array_map($say,$s['s']);$text=implode(' ',$parts);$h=substr(sha1($text),0,14);$v['scenes'][$i]+=['h'=>$h,'parts'=>$parts];$sum+=mb_strlen($text);if(!is_file(__DIR__."/voice/$h.json"))$todo[$h]=$text;if(preg_match('/[০-৯0-9]/u',$text,$m,PREG_OFFSET_CAPTURE))echo "digit left in scene $i: ".substr($text,max(0,$m[0][1]-30),70)."\n";}
echo "scenes ".count($v['scenes']).", characters $sum, to make ".count($todo)." (".array_sum(array_map('mb_strlen',$todo)).")\n";if($dry)exit;
if(($argv[2]??'')==='--first')$todo=array_slice($todo,0,1,true);
foreach(array_chunk($todo,3,true) as $chunk){$mh=curl_multi_init();$hs=[];foreach($chunk as $h=>$text){$c=curl_init("https://api.elevenlabs.io/v1/text-to-speech/{$env['ELEVENLABS_VOICE_ID']}/with-timestamps?output_format=mp3_44100_128");
curl_setopt_array($c,[CURLOPT_POST=>1,CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>180,CURLOPT_HTTPHEADER=>['xi-api-key: '.$env['ELEVENLABS_API_KEY'],'Content-Type: application/json'],CURLOPT_POSTFIELDS=>json_encode(['text'=>$text,'model_id'=>$env['ELEVENLABS_MODEL']??'eleven_v3','voice_settings'=>['speed'=>1.08]],JSON_UNESCAPED_UNICODE)]);curl_multi_add_handle($mh,$c);$hs[$h]=$c;}
do{curl_multi_exec($mh,$r);curl_multi_select($mh,1);}while($r);$bad=0;
foreach($hs as $h=>$c){$code=curl_getinfo($c,CURLINFO_HTTP_CODE);$b=curl_multi_getcontent($c);$j=json_decode($b,true);if($code!==200||empty($j['audio_base64'])){echo "HTTP $code ".substr((string)$b,0,300)."\n";$bad=1;continue;}
file_put_contents(__DIR__."/voice/$h.mp3",base64_decode($j['audio_base64']));file_put_contents(__DIR__."/voice/$h.json",json_encode($j['alignment']));echo '.';}if($bad)exit("stopped\n");}
// when everything starts
$fast=!empty($v['fast']);/* fast: speech from the first moment, hook sound under it, declaration over the pictures */$t=$fast?.12:6.5;$out=['id'=>$n,'fast'=>$fast,'scenes'=>[]];
foreach($v['scenes'] as $i=>$s){$f=__DIR__."/voice/{$s['h']}";if(!is_file("$f.json"))continue;$a=json_decode(file_get_contents("$f.json"),true);$chars=$a['characters'];$st=$a['character_start_times_seconds'];$en=$a['character_end_times_seconds'];
$dur=(float)shell_exec('ffprobe -v error -show_entries format=duration -of csv=p=0 '.escapeshellarg("$f.mp3"));$total=mb_strlen(implode('',$chars));$want=mb_strlen(implode(' ',$s['parts']));if($total!==$want)echo "scene $i: alignment $total letters, text $want\n";
$pos=[];$k=0;foreach($chars as $ci=>$ch)for($z=0;$z<mb_strlen($ch);$z++)$pos[$k++]=$ci;$p=0;$caps=[];foreach($s['parts'] as $pi=>$part){$l=mb_strlen($part);$caps[]=[round($st[$pos[min($p,$k-1)]],2),round($en[$pos[min($p+$l-1,$k-1)]],2),$s['s'][$pi]];$p+=$l+1;}
$out['scenes'][]=['t'=>round($t,2),'d'=>round($dur+.55,2),'mp3'=>$s['h'],'caps'=>$caps,'v'=>$s['v'],'src'=>$s['src']];$t+=$dur+.55;}
$out['end']=round($t+7,2);file_put_contents(__DIR__."/out/v$n-time.json",json_encode($out,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));printf("\nlength %d:%02d\n",$out['end']/60,(int)$out['end']%60);
